<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Lesson extends Model
{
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

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'user_lessons');
    }

    /** Where the file is on the private disk. */
    public function filePath(): string
    {
        return 'lessons/'.$this->content;
    }

    /** The lesson just before this one in the course, or null for the first. */
    public function previous(): ?Lesson
    {
        return static::where('course_id', $this->course_id)
            ->where(fn ($query) => $query
                ->where('position', '<', $this->position)
                ->orWhere(fn ($same) => $same->where('position', $this->position)->where('id', '<', $this->id)))
            ->orderByDesc('position')
            ->orderByDesc('id')
            ->first();
    }
}
