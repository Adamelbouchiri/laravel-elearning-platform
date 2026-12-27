<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Classe;
use App\Models\Course;
use App\Models\FinalProject;
use App\Models\Lesson;
use App\Models\MasterClass;
use App\Models\Payment;
use App\Models\User;
use App\Services\EnrollmentService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Invented people and classes to look around with. Every account uses the
 * password "password", so this never runs in production.
 *
 * php artisan db:seed --class=DemoSeeder
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('The demo accounts have a public password and are not for production.');
        }

        if (User::where('email', 'like', '%@demo.test')->exists()) {
            throw new RuntimeException('The demo data is already there.');
        }

        DB::transaction(function () {
            // Keep the admin made by DatabaseSeeder when there is one.
            if (User::where('role', UserRole::Admin)->doesntExist()) {
                $this->person('Nora Lindqvist', 'admin', UserRole::Admin);
            }

            $web = $this->person('Tomas Varga', 'tomas', UserRole::Coach);
            $design = $this->person('Imani Okoro', 'imani', UserRole::Coach);

            $students = collect([
                'lea' => 'Lea Hartmann',
                'mateo' => 'Mateo Rivas',
                'aiko' => 'Aiko Tanabe',
                'samir' => 'Samir Haddad',
                'freya' => 'Freya Nilsen',
            ])->map(fn (string $name, string $email) => $this->person($name, $email, UserRole::Student));

            User::factory()->waiting()->create(['name' => 'Pavel Novak', 'email' => 'pavel@demo.test']);
            User::factory()->waiting()->create(['name' => 'Chloe Martin', 'email' => 'chloe@demo.test']);

            $basics = Classe::factory()->for($web, 'coach')->create([
                'name' => 'Web Basics', 'seats' => 10, 'start' => now()->subWeek()->setTime(18, 0), 'end' => now()->addWeeks(4)->setTime(20, 0),
            ]);
            $laravel = Classe::factory()->for($web, 'coach')->paid(4500)->create(['name' => 'Laravel From Zero', 'seats' => 8]);
            $drawing = Classe::factory()->for($design, 'coach')->create(['name' => 'Interface Drawing', 'seats' => 6]);
            Classe::factory()->for($design, 'coach')->paid(2900)->create(['name' => 'Design Systems', 'seats' => 1]);

            $html = $this->course($basics, 'HTML', 'Which HTML tag creates a link', 'a', [
                'Your first page' => 'The parts every page has.',
                'Text and headings' => 'Give a text a clear structure.',
                'Links and images' => 'Connect pages and show pictures.',
            ]);
            $this->course($basics, 'CSS', 'Which CSS property changes the text colour', 'color', [
                'Selectors' => 'Choose what you want to style.',
                'The box model' => 'Margin, border and padding.',
            ]);
            $this->course($laravel, 'Routing', 'Which file holds the web routes', 'routes/web.php', [
                'Routes and controllers' => 'From a URL to your code.',
                'Forms' => 'Send and check data.',
            ]);
            $this->course($drawing, 'Sketching', 'What do you draw before a screen', 'wireframe', [
                'Boxes and arrows' => 'Plan a page in two minutes.',
            ]);

            $enrollment = app(EnrollmentService::class);
            foreach (['lea', 'mateo', 'aiko', 'samir'] as $key) {
                $enrollment->joinFree($students[$key], $basics);
            }
            $enrollment->joinFree($students['lea'], $drawing);
            $this->payFor($students['mateo'], $laravel, $enrollment);

            // Lea finished HTML, Mateo is in the middle of it, the others just joined.
            $students['lea']->lessons()->attach($html->lessons, ['isDone' => true]);
            $students['lea']->courses()->attach($html, ['completed' => true, 'completed_at' => now()->subDay()]);
            $html->project->submissions()->createMany([
                ['user_id' => $students['lea']->id, 'answer' => 'link', 'is_correct' => false],
                ['user_id' => $students['lea']->id, 'answer' => 'a', 'is_correct' => true],
            ]);
            $students['mateo']->lessons()->attach($html->lessons->first(), ['isDone' => true]);

            MasterClass::factory()->create(['name' => $web->name]);
            MasterClass::factory()->create(['name' => $design->name, 'start' => now()->addDays(5)->setTime(14, 0), 'end' => now()->addDays(5)->setTime(16, 0)]);
        });
    }

    private function person(string $name, string $email, UserRole $role): User
    {
        return User::factory()->create([
            'name' => $name, 'email' => "{$email}@demo.test", 'role' => $role,
            'created_at' => now()->subDays(max(1, 50 - 6 * User::count())), // spread over some weeks
        ]);
    }

    /** @param  array<string, string>  $lessons  name => description */
    private function course(Classe $class, string $name, string $question, string $answer, array $lessons): Course
    {
        $course = Course::factory()->for($class)->create(['name' => $name]);
        FinalProject::factory()->for($course)->create(['question' => $question, 'answer' => $answer]);

        foreach ($lessons as $title => $description) {
            $lesson = Lesson::factory()->for($course)->create(['name' => $title, 'description' => $description, 'content' => 'pending.pdf']);
            $lesson->update(['content' => "demo-{$lesson->id}.pdf"]);
            Storage::disk('local')->put($lesson->filePath(), $this->pdf($title));
        }

        return $course->load('lessons');
    }

    /** A payment as it looks after Stripe confirmed it. */
    private function payFor(User $student, Classe $class, EnrollmentService $enrollment): void
    {
        $enrollment->takeSeat($student, $class);
        $student->classes()->attach($class, ['isPaid' => true]);
        Payment::factory()->paid()->for($student)->for($class)->create(['amount' => $class->price]);
    }

    /** A real PDF with one line of text, so lessons have something to open. */
    private function pdf(string $text): string
    {
        $stream = "BT /F1 32 Tf 60 740 Td ({$text}) Tj ET";
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = '';
        foreach ($objects as $i => $object) {
            $offsets .= sprintf("%010d 00000 n \n", strlen($pdf));
            $pdf .= ($i + 1)." 0 obj\n{$object}\nendobj\n";
        }
        $start = strlen($pdf);

        return $pdf."xref\n0 6\n0000000000 65535 f \n{$offsets}trailer << /Size 6 /Root 1 0 R >>\nstartxref\n{$start}\n%%EOF";
    }
}
