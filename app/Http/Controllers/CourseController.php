<?php

namespace App\Http\Controllers;

use App\Http\Requests\CourseRequest;
use App\Models\Course;
use App\Models\Participant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CourseController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'available' => ['nullable', 'boolean'],
            'q' => ['nullable', 'string', 'max:100'],
        ], [
            'from.date' => 'Datum „od“ není platné.',
            'to.date' => 'Datum „do“ není platné.',
            'to.after_or_equal' => 'Datum „do“ musí být stejné nebo pozdější než „od“.',
        ]);

        $courses = Course::query()
            ->withOccupancy()
            ->startingBetween($filters['from'] ?? null, $filters['to'] ?? null)
            ->when($request->boolean('available'), fn ($q) => $q->withFreeSeats())
            ->when($filters['q'] ?? null, function ($q, $term) {
                $q->where(fn ($q) => $q->where('name', 'like', "%$term%")->orWhere('code', 'like', "%$term%"));
            })
            ->orderBy('starts_at')
            ->paginate(15)
            ->withQueryString();

        return view('courses.index', compact('courses', 'filters'));
    }

    public function create(): View
    {
        return view('courses.create', ['course' => new Course()]);
    }

    public function store(CourseRequest $request): RedirectResponse
    {
        $course = Course::create($request->validated());

        return redirect()->route('courses.show', $course)
            ->with('success', "Kurz „{$course->name}“ byl vytvořen.");
    }

    public function show(Course $course): View
    {
        $course->loadCount('activeEnrollments');

        $enrollments = $course->enrollments()
            ->with('participant')
            ->orderByRaw("case status when 'enrolled' then 0 when 'completed' then 1 else 2 end")
            ->orderBy('enrolled_at')
            ->get();

        $availableParticipants = Participant::query()
            ->whereDoesntHave('enrollments', fn ($q) => $q
                ->where('course_id', $course->id)
                ->where('status', '!=', 'cancelled'))
            ->orderBy('name')
            ->get();

        return view('courses.show', compact('course', 'enrollments', 'availableParticipants'));
    }

    public function edit(Course $course): View
    {
        return view('courses.edit', compact('course'));
    }

    public function update(CourseRequest $request, Course $course): RedirectResponse
    {
        $course->update($request->validated());

        return redirect()->route('courses.show', $course)
            ->with('success', 'Kurz byl upraven.');
    }

    public function destroy(Course $course): RedirectResponse
    {
        $course->delete();

        return redirect()->route('courses.index')
            ->with('success', "Kurz „{$course->name}“ byl smazán.");
    }
}
