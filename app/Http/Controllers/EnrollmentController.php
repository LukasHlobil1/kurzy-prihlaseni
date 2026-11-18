<?php

namespace App\Http\Controllers;

use App\Enums\EnrollmentStatus;
use App\Exceptions\EnrollmentException;
use App\Http\Requests\EnrollmentRequest;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Participant;
use App\Services\EnrollmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EnrollmentController extends Controller
{
    public function __construct(private readonly EnrollmentService $service)
    {
    }

    /** Přihlášení účastníka do kurzu. */
    public function store(EnrollmentRequest $request, Course $course): RedirectResponse
    {
        $participant = Participant::findOrFail($request->validated('participant_id'));

        try {
            $this->service->enroll($course, $participant);
        } catch (EnrollmentException $e) {
            return back()->withInput()->withErrors(['participant_id' => $e->getMessage()]);
        }

        return back()->with('success', "{$participant->name} byl(a) přihlášen(a) do kurzu.");
    }

    /** Změna stavu přihlášky (enrolled / cancelled / completed). */
    public function update(Request $request, Enrollment $enrollment): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(EnrollmentStatus::class)],
        ], [
            'status.required' => 'Vyberte stav přihlášky.',
            'status.enum' => 'Neplatný stav přihlášky.',
        ]);

        try {
            $this->service->changeStatus($enrollment, EnrollmentStatus::from($data['status']));
        } catch (EnrollmentException $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return back()->with('success', 'Stav přihlášky změněn na „'.$enrollment->status->label().'“.');
    }

    /** Úplné odstranění přihlášky (na rozdíl od zrušení nezůstane v historii). */
    public function destroy(Enrollment $enrollment): RedirectResponse
    {
        $enrollment->delete();

        return back()->with('success', 'Přihláška byla odstraněna.');
    }
}
