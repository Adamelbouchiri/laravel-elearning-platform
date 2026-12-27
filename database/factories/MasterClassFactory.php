<?php

namespace Database\Factories;

use App\Models\MasterClass;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MasterClass>
 */
class MasterClassFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'start' => now()->addDays(3)->setTime(10, 0),
            'end' => now()->addDays(3)->setTime(12, 0),
        ];
    }
}
