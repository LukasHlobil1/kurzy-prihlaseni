<?php

namespace Database\Factories;

use App\Enums\EnrollmentStatus;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Participant;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Enrollment> */
class EnrollmentFactory extends Factory
{
    protected $model = Enrollment::class;

    public function definition(): array
    {
        return [
            'course_id' => Course::factory(),
            'participant_id' => Participant::factory(),
            'enrolled_at' => now(),
            'status' => EnrollmentStatus::Enrolled,
        ];
    }

    public function cancelled(): static
    {
        return $this->state(['status' => EnrollmentStatus::Cancelled]);
    }

    public function completed(): static
    {
        return $this->state(['status' => EnrollmentStatus::Completed]);
    }
}
