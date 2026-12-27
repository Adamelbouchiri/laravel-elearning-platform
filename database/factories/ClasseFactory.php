<?php

namespace Database\Factories;

use App\Models\Classe;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Classe>
 */
class ClasseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->words(3, true),
            'seats' => 10,
            'coach_id' => User::factory()->coach(),
            'isPremium' => false,
            'start' => now()->addWeek()->setTime(18, 0),
            'end' => now()->addWeeks(5)->setTime(20, 0),
        ];
    }

    /** A paid class. The price is in cents. */
    public function paid(int $price = 4500): static
    {
        return $this->state(['isPremium' => true, 'price' => $price, 'currency' => 'usd']);
    }
}
