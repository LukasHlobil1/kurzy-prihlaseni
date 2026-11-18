<?php

namespace App\Http\Controllers;

use App\Http\Requests\ParticipantRequest;
use App\Models\Participant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ParticipantController extends Controller
{
    public function index(Request $request): View
    {
        $term = $request->string('q')->trim()->toString();

        $participants = Participant::query()
            ->withCount(['enrollments as active_enrollments_count' => fn ($q) => $q->where('status', 'enrolled')])
            ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%$term%")
                ->orWhere('email', 'like', "%$term%")))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('participants.index', compact('participants', 'term'));
    }

    public function create(): View
    {
        return view('participants.create', ['participant' => new Participant()]);
    }

    public function store(ParticipantRequest $request): RedirectResponse
    {
        $participant = Participant::create($request->validated());

        return redirect()->route('participants.show', $participant)
            ->with('success', "Účastník {$participant->name} byl vytvořen.");
    }

    public function show(Participant $participant): View
    {
        $enrollments = $participant->enrollments()
            ->with('course')
            ->latest('enrolled_at')
            ->get();

        return view('participants.show', compact('participant', 'enrollments'));
    }

    public function edit(Participant $participant): View
    {
        return view('participants.edit', compact('participant'));
    }

    public function update(ParticipantRequest $request, Participant $participant): RedirectResponse
    {
        $participant->update($request->validated());

        return redirect()->route('participants.show', $participant)
            ->with('success', 'Údaje účastníka byly upraveny.');
    }

    public function destroy(Participant $participant): RedirectResponse
    {
        $participant->delete();

        return redirect()->route('participants.index')
            ->with('success', "Účastník {$participant->name} byl smazán.");
    }
}
