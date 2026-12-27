<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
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

    public function classes() {
        return $this->belongsToMany(Classe::class, 'user_classes');
    }

    public function courses() {
        return $this->belongsToMany(Course::class, 'user_courses')->withPivot('completed');
    }

    public function lessons() {
        return $this->belongsToMany(Lesson::class, 'user_lessons')->withPivot('isDone')->withPivot('current');
    }
}
