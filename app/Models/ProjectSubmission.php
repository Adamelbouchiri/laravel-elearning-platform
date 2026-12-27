<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One try of a student at the final project, right or wrong. */
class ProjectSubmission extends Model
{
    protected $fillable = [
        'final_project_id',
        'user_id',
        'answer',
        'is_correct',
    ];

    protected function casts(): array
    {
        return ['is_correct' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
