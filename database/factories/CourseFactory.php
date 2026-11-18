<?php

namespace Database\Factories;

use App\Models\Course;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Course> */
class CourseFactory extends Factory
{
    protected $model = Course::class;

    public function definition(): array
    {
        return [
            'name' => ucfirst(fake()->words(3, true)),
            'code' => strtoupper(fake()->unique()->bothify('???-###')),
            'capacity' => fake()->numberBetween(5, 30),
            'starts_at' => fake()->dateTimeBetween('+1 week', '+6 months'),
        ];
    }
}
