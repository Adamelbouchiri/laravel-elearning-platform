<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * role and isApproved are left out on purpose: only an admin may change
     * them, and always explicitly.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'course_completed',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'isApproved' => 'boolean',
        ];
    }

    public function hasRole($role)
    {
        return $this->role == $role;
    }

    /** The classes this user teaches. */
    public function taughtClasses()
    {
        return $this->hasMany(Classe::class, 'coach_id');
    }

    public function classes()
    {
        return $this->belongsToMany(Classe::class, 'user_classes');
    }

    public function courses()
    {
        return $this->belongsToMany(Course::class, 'user_courses')->withPivot('completed');
    }

    /** The ids of the lessons of this course that the user has finished. */
    public function finishedLessonIds(Course $course): array
    {
        return $this->lessons()
            ->where('course_id', $course->id)
            ->wherePivot('isDone', true)
            ->pluck('lessons.id')
            ->all();
    }

    /** True when the course has lessons and the user finished all of them. */
    public function hasFinishedLessonsOf(Course $course): bool
    {
        $lessonIds = $course->lessons->modelKeys();

        return $lessonIds !== [] && array_diff($lessonIds, $this->finishedLessonIds($course)) === [];
    }

    public function lessons()
    {
        return $this->belongsToMany(Lesson::class, 'user_lessons')->withPivot('isDone')->withPivot('current');
    }
}
