<?php

namespace Database\Factories;

use App\Models\Classe;
use App\Models\Course;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Course>
 */
class CourseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->words(2, true),
            'classe_id' => Classe::factory(),
        ];
    }
}
