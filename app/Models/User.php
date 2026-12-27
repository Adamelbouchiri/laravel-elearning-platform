<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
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
            'role' => UserRole::class,
            'isApproved' => 'boolean',
        ];
    }

    public function hasRole(UserRole $role): bool
    {
        return $this->role === $role;
    }

    /** The classes this user teaches. */
    public function taughtClasses(): HasMany
    {
        return $this->hasMany(Classe::class, 'coach_id');
    }

    public function classes(): BelongsToMany
    {
        return $this->belongsToMany(Classe::class, 'user_classes');
    }

    /** The classes the student may open: free ones, and paid ones that are paid. */
    public function openClasses(): BelongsToMany
    {
        return $this->classes()->where(fn ($query) => $query
            ->where('classes.isPremium', false)
            ->orWhere('user_classes.isPaid', true));
    }

    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'user_courses')->withPivot('completed', 'completed_at');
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

    /** Lessons open in order: the first one, and every lesson after a finished one. */
    public function openLessonIds(Course $course, ?array $finishedIds = null): array
    {
        $finishedIds ??= $this->finishedLessonIds($course);
        $openIds = [];
        $previousFinished = true;

        foreach ($course->lessons as $lesson) {
            if ($previousFinished) {
                $openIds[] = $lesson->id;
            }

            $previousFinished = in_array($lesson->id, $finishedIds, true);
        }

        return $openIds;
    }

    /** True when the course has lessons and the user finished all of them. */
    public function hasFinishedLessonsOf(Course $course): bool
    {
        $lessonIds = $course->lessons->modelKeys();

        return $lessonIds !== [] && array_diff($lessonIds, $this->finishedLessonIds($course)) === [];
    }

    public function hasCompleted(Course $course): bool
    {
        return $this->courses()->whereKey($course->id)->wherePivot('completed', true)->exists();
    }

    /** Marks the course as completed, and keeps the first date when it already was. */
    public function completeCourse(Course $course): void
    {
        if (! $this->hasCompleted($course)) {
            $this->courses()->syncWithoutDetaching([$course->id => ['completed' => true, 'completed_at' => now()]]);
        }
    }

    public function lessons(): BelongsToMany
    {
        return $this->belongsToMany(Lesson::class, 'user_lessons')->withPivot('isDone')->withTimestamps();
    }
}
