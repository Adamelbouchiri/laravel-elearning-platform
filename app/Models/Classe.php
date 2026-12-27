<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Classe extends Model
{
    protected $fillable = [
        'name',
        'seats',
        'coach_id',
        'isPremium',
        'price',
        'currency',
        'start',
        'end',
    ];

    protected function casts(): array
    {
        return [
            'seats' => 'integer',
            'isPremium' => 'boolean',
            'price' => 'integer',
        ];
    }

    public function coach()
    {
        return $this->belongsTo(User::class);
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'user_classes');
    }

    public function courses()
    {
        return $this->hasMany(Course::class);
    }
}
