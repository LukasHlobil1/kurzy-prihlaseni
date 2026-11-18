<?php

namespace App\Services;

use App\Enums\EnrollmentStatus;
use App\Exceptions\EnrollmentException;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Participant;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Veškerá logika přihlašování a hlídání kapacity je na jednom místě.
 * Každá operace běží v transakci a zamyká řádek kurzu, takže ani dvě
 * souběžné přihlášky nemohou kapacitu překročit.
 */
class EnrollmentService
{
    /**
     * Přihlásí účastníka do kurzu.
     *
     * - Pokud už účastník má aktivní přihlášku (enrolled/completed) → chyba.
     * - Pokud má zrušenou přihlášku → přihláška se obnoví (pokud je volné místo).
     * - Pokud je kurz plný → chyba.
     *
     * @throws EnrollmentException
     */
    public function enroll(Course $course, Participant $participant): Enrollment
    {
        try {
            return DB::transaction(function () use ($course, $participant) {
                $course = $this->lockCourse($course);

                $existing = Enrollment::query()
                    ->where('course_id', $course->id)
                    ->where('participant_id', $participant->id)
                    ->lockForUpdate()
                    ->first();

                if ($existing && $existing->status->occupiesSeat()) {
                    throw EnrollmentException::alreadyEnrolled();
                }

                $this->ensureFreeSeat($course);

                if ($existing) {
                    // Obnovení dříve zrušené přihlášky.
                    $existing->update([
                        'status' => EnrollmentStatus::Enrolled,
                        'enrolled_at' => now(),
                    ]);

                    return $existing;
                }

                return Enrollment::create([
                    'course_id' => $course->id,
                    'participant_id' => $participant->id,
                    'enrolled_at' => now(),
                    'status' => EnrollmentStatus::Enrolled,
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            // Souběžný požadavek stihl přihlášku vytvořit dřív – DB unikátní index to zachytil.
            throw EnrollmentException::alreadyEnrolled();
        }
    }

    /**
     * Změní stav přihlášky a přitom hlídá kapacitu.
     *
     * @throws EnrollmentException
     */
    public function changeStatus(Enrollment $enrollment, EnrollmentStatus $newStatus): Enrollment
    {
        return DB::transaction(function () use ($enrollment, $newStatus) {
            $course = $this->lockCourse($enrollment->course);
            $enrollment->refresh();
            $current = $enrollment->status;

            if ($current === $newStatus) {
                return $enrollment;
            }

            if ($current === EnrollmentStatus::Cancelled && $newStatus === EnrollmentStatus::Completed) {
                throw EnrollmentException::cancelledCannotComplete();
            }

            // Přechod ze stavu, který místo neobsazuje, do stavu, který ho obsazuje → kontrola kapacity.
            if (! $current->occupiesSeat() && $newStatus->occupiesSeat()) {
                $this->ensureFreeSeat($course);
            }

            $attributes = ['status' => $newStatus];
            if ($current === EnrollmentStatus::Cancelled && $newStatus === EnrollmentStatus::Enrolled) {
                $attributes['enrolled_at'] = now();
            }

            $enrollment->update($attributes);

            return $enrollment;
        });
    }

    public function cancel(Enrollment $enrollment): Enrollment
    {
        return $this->changeStatus($enrollment, EnrollmentStatus::Cancelled);
    }

    public function complete(Enrollment $enrollment): Enrollment
    {
        return $this->changeStatus($enrollment, EnrollmentStatus::Completed);
    }

    private function lockCourse(Course $course): Course
    {
        return Course::query()->whereKey($course->id)->lockForUpdate()->firstOrFail();
    }

    /** @throws EnrollmentException */
    private function ensureFreeSeat(Course $course): void
    {
        $occupied = $course->activeEnrollments()->count();

        if ($occupied >= $course->capacity) {
            throw EnrollmentException::courseFull();
        }
    }
}
