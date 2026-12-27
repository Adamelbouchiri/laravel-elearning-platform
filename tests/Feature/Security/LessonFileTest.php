<?php

use App\Models\Lesson;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/*
| Attack: files in the public folder open for anyone who has or guesses the
| link, without an account and without paying.
*/

beforeEach(function () {
    Storage::fake('local');
    $this->coach = makeUser('coach');
    $this->class = makePaidClass(['coach_id' => $this->coach->id]);
    $this->course = makeCourse($this->class);
});

function upload(UploadedFile $file)
{
    return test()->actingAs(test()->coach)->post(route('lesson.store'), [
        'name' => 'Intro',
        'description' => 'About the intro',
        'course_id' => test()->course->id,
        'content' => $file,
    ]);
}

test('uploaded files are stored privately', function () {
    $before = glob(public_path('lessons-files/*')) ?: [];

    upload(UploadedFile::fake()->image('intro.png'))->assertSessionHasNoErrors();

    $added = array_diff(glob(public_path('lessons-files/*')) ?: [], $before);
    array_map('unlink', $added);

    expect($added)->toBe([]);
    Storage::disk('local')->assertExists('lessons/'.Lesson::sole()->content);
});

test('the extension comes from the real file type', function () {
    // A real PNG image that claims to be a web page.
    $image = UploadedFile::fake()->image('intro.png');
    $disguised = new UploadedFile($image->getPathname(), 'page.html', 'image/png', null, true);

    upload($disguised);

    expect(Lesson::sole()->content)->toEndWith('.png');
});

test('other file types and files that are too large are refused', function () {
    config(['lessons.max_upload_kb' => 100]);

    // A script that claims to be an image. Not a fake file: those report the type of their name.
    $script = tempnam(sys_get_temp_dir(), 'lesson');
    file_put_contents($script, '<?php echo 1;');
    upload(new UploadedFile($script, 'page.png', 'image/png', null, true))->assertSessionHasErrors('content');
    unlink($script);

    upload(UploadedFile::fake()->image('big.png')->size(101))->assertSessionHasErrors('content');

    expect(Lesson::count())->toBe(0);
});

test('only the coach and students with access get the file', function () {
    upload(UploadedFile::fake()->image('intro.png'));
    $url = route('lesson.file', Lesson::sole());
    $paid = makeUser();
    enroll($paid, $this->class, paid: true);

    $this->actingAs($this->coach)->get($url)->assertOk()->assertHeader('Content-Type', 'image/png');
    $this->actingAs($paid)->get($url)->assertOk();
    $this->actingAs(makeUser('coach'))->get($url)->assertForbidden();
    $this->actingAs(makeUser())->get($url)->assertForbidden();

    auth()->logout();
    $this->get($url)->assertRedirect(route('login'));
});

test('videos can be seeked', function () {
    Storage::disk('local')->put('lessons/clip.mp4', '0123456789');
    $lesson = makeLesson($this->course, ['content' => 'clip.mp4']);

    $response = $this->actingAs($this->coach)
        ->get(route('lesson.file', $lesson), ['Range' => 'bytes=2-5'])
        ->assertStatus(206)
        ->assertHeader('Content-Range', 'bytes 2-5/10');

    expect($response->streamedContent())->toBe('2345');
});

test('a missing file is a 404', function () {
    $lesson = makeLesson($this->course, ['content' => 'gone.mp4']);

    $this->actingAs($this->coach)->get(route('lesson.file', $lesson))->assertNotFound();
});
