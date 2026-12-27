<?php

namespace Database\Factories;

use App\Enums\PaymentStatus;
use App\Models\Classe;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'classe_id' => Classe::factory()->paid(),
            'status' => PaymentStatus::Pending,
            'amount' => 4500,
            'currency' => 'usd',
            'expires_at' => now()->addMinutes(30),
        ];
    }

    public function paid(): static
    {
        return $this->state(['status' => PaymentStatus::Paid, 'paid_at' => now()]);
    }
}
