<?php

namespace App\Services;

use App\Exceptions\EnrollmentException;
use App\Models\Classe;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * The only place that puts students in classes and counts seats.
 */
class EnrollmentService
{
    /** Puts a student in a free class. Paid classes only open after a payment. */
    public function joinFree(User $student, Classe $class): void
    {
        DB::transaction(function () use ($student, $class) {
            $class = $this->lock($class);

            if ($class->isPremium) {
                throw EnrollmentException::needsPayment();
            }

            $this->takeSeat($student, $class);

            $student->classes()->attach($class);
        });
    }

    /** Makes everyone else wait until this transaction is done with the class. */
    public function lock(Classe $class): Classe
    {
        return Classe::lockForUpdate()->findOrFail($class->id);
    }

    /** Call inside a transaction, with the class locked. */
    public function takeSeat(User $student, Classe $class): void
    {
        if ($class->hasEnded()) {
            throw EnrollmentException::ended();
        }

        if ($student->classes()->whereKey($class->id)->exists()) {
            throw EnrollmentException::alreadyEnrolled();
        }

        // The condition is part of the update itself, so the number can never go
        // below zero, even on a database without row locks (SQLite).
        $taken = Classe::whereKey($class->id)->where('seats', '>', 0)->decrement('seats');

        if ($taken === 0) {
            throw EnrollmentException::full();
        }
    }

    public function releaseSeat(Classe $class): void
    {
        Classe::whereKey($class->id)->increment('seats');
    }
}
