<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\FinalProject;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FinalProject>
 */
class FinalProjectFactory extends Factory
{
    public function definition(): array
    {
        return [
            'question' => fake()->sentence(),
            'answer' => fake()->word(),
            'course_id' => Course::factory(),
        ];
    }
}
