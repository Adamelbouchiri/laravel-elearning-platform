<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Lesson extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'course_id',
        'position',
        'content',
    ];

    protected static function booted(): void
    {
        // A new lesson goes to the end of its course.
        static::creating(function (Lesson $lesson) {
            $lesson->position ??= 1 + (int) static::where('course_id', $lesson->course_id)->max('position');
        });
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_lessons');
    }

    /** Where the file is on the private disk. */
    public function filePath(): string
    {
        return 'lessons/'.$this->content;
    }

    /** The file type, for example "mp4" or "pdf". */
    public function extension(): string
    {
        return strtolower(pathinfo($this->content, PATHINFO_EXTENSION));
    }
}
