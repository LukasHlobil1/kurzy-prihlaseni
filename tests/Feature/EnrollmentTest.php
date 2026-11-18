<?php

namespace Tests\Feature;

use App\Enums\EnrollmentStatus;
use App\Exceptions\EnrollmentException;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Participant;
use App\Services\EnrollmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnrollmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_participant_can_enroll(): void
    {
        $course = Course::factory()->create(['capacity' => 2]);
        $p = Participant::factory()->create();

        $this->post(route('courses.enrollments.store', $course), ['participant_id' => $p->id])
            ->assertSessionHasNoErrors();

        $e = Enrollment::first();
        $this->assertSame(EnrollmentStatus::Enrolled, $e->status);
        $this->assertNotNull($e->enrolled_at);
        $this->assertSame(1, $course->occupiedSeats());
        $this->get(route('courses.show', $course))->assertSee($p->name)->assertSee('Přihlášen');
    }

    public function test_participant_cannot_enroll_twice(): void
    {
        $course = Course::factory()->create(['capacity' => 5]);
        $p = Participant::factory()->create();

        $this->post(route('courses.enrollments.store', $course), ['participant_id' => $p->id]);
        $this->post(route('courses.enrollments.store', $course), ['participant_id' => $p->id])
            ->assertSessionHasErrors(['participant_id' => 'Účastník je do tohoto kurzu již přihlášen.']);

        $this->assertDatabaseCount('enrollments', 1);
    }

    public function test_capacity_cannot_be_exceeded(): void
    {
        $course = Course::factory()->create(['capacity' => 2]);
        [$a, $b, $c] = Participant::factory()->count(3)->create();

        foreach ([$a, $b] as $p) {
            $this->post(route('courses.enrollments.store', $course), ['participant_id' => $p->id])->assertSessionHasNoErrors();
        }

        $this->post(route('courses.enrollments.store', $course), ['participant_id' => $c->id])
            ->assertSessionHasErrors(['participant_id' => 'Kurz je plně obsazen, není volné místo.']);

        $this->assertSame(2, $course->activeEnrollments()->count());
        $this->assertTrue($course->isFull());
    }

    public function test_cancelling_frees_a_seat(): void
    {
        $course = Course::factory()->create(['capacity' => 1]);
        [$a, $b] = Participant::factory()->count(2)->create();
        $service = app(EnrollmentService::class);

        $enrollment = $service->enroll($course, $a);

        $this->patch(route('enrollments.update', $enrollment), ['status' => 'cancelled'])->assertSessionHasNoErrors();
        $this->assertSame(EnrollmentStatus::Cancelled, $enrollment->fresh()->status);

        // Místo se uvolnilo → může se přihlásit někdo jiný.
        $service->enroll($course, $b);
        $this->assertSame(1, $course->activeEnrollments()->count());
    }

    public function test_cancelled_enrollment_can_be_reactivated_only_with_free_seat(): void
    {
        $course = Course::factory()->create(['capacity' => 1]);
        [$a, $b] = Participant::factory()->count(2)->create();
        $service = app(EnrollmentService::class);

        $first = $service->cancel($service->enroll($course, $a));
        $service->enroll($course, $b);

        // Kurz je plný → obnovení zrušené přihlášky musí selhat.
        $this->patch(route('enrollments.update', $first), ['status' => 'enrolled'])->assertSessionHasErrors('status');
        $this->assertSame(EnrollmentStatus::Cancelled, $first->fresh()->status);

        // Opětovné přihlášení přes formulář také selže.
        $this->post(route('courses.enrollments.store', $course), ['participant_id' => $a->id])
            ->assertSessionHasErrors('participant_id');
    }

    public function test_re_enrolling_after_cancel_reuses_the_record(): void
    {
        $course = Course::factory()->create(['capacity' => 3]);
        $p = Participant::factory()->create();
        $service = app(EnrollmentService::class);

        $service->cancel($service->enroll($course, $p));
        $this->post(route('courses.enrollments.store', $course), ['participant_id' => $p->id])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('enrollments', 1);
        $this->assertSame(EnrollmentStatus::Enrolled, Enrollment::first()->status);
    }

    public function test_completed_status_and_still_occupies_seat(): void
    {
        $course = Course::factory()->create(['capacity' => 1]);
        [$a, $b] = Participant::factory()->count(2)->create();
        $service = app(EnrollmentService::class);

        $e = $service->enroll($course, $a);
        $this->patch(route('enrollments.update', $e), ['status' => 'completed'])->assertSessionHasNoErrors();
        $this->assertSame(EnrollmentStatus::Completed, $e->fresh()->status);

        $this->expectException(EnrollmentException::class);
        $service->enroll($course, $b);
    }

    public function test_completed_participant_cannot_enroll_again(): void
    {
        $course = Course::factory()->create(['capacity' => 5]);
        $p = Participant::factory()->create();
        $service = app(EnrollmentService::class);

        $service->complete($service->enroll($course, $p));

        $this->expectExceptionMessage('již přihlášen');
        $service->enroll($course, $p);
    }

    public function test_cancelled_cannot_be_completed_directly(): void
    {
        $e = Enrollment::factory()->cancelled()->create();

        $this->patch(route('enrollments.update', $e), ['status' => 'completed'])->assertSessionHasErrors('status');
        $this->assertSame(EnrollmentStatus::Cancelled, $e->fresh()->status);
    }

    public function test_invalid_status_is_rejected(): void
    {
        $e = Enrollment::factory()->create();

        $this->patch(route('enrollments.update', $e), ['status' => 'unknown'])->assertSessionHasErrors('status');
    }

    public function test_enrollment_can_be_removed(): void
    {
        $e = Enrollment::factory()->create();

        $this->delete(route('enrollments.destroy', $e))->assertRedirect();
        $this->assertModelMissing($e);
    }

    public function test_database_rejects_duplicate_pair(): void
    {
        $e = Enrollment::factory()->create();

        $this->expectException(\Illuminate\Database\UniqueConstraintViolationException::class);
        Enrollment::create([
            'course_id' => $e->course_id,
            'participant_id' => $e->participant_id,
            'enrolled_at' => now(),
        ]);
    }
}
