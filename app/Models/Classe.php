<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Number;

/** "Class" is a reserved word in PHP, that is why this model is called Classe. */
class Classe extends Model
{
    use HasFactory;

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
            'start' => 'datetime',
            'end' => 'datetime',
        ];
    }

    /** "Free" or the price with its currency. */
    public function priceLabel(): string
    {
        return $this->isPremium ? Number::currency($this->price / 100, $this->currency) : 'Free';
    }

    public function hasEnded(): bool
    {
        return $this->end->isPast();
    }

    public function coach(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_classes');
    }

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }
}
