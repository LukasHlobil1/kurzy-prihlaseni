@extends('layouts.app')
@section('title', $course->name)

@section('content')
<div class="page-head">
    <div>
        <div class="muted"><code>{{ $course->code }}</code></div>
        <h1>{{ $course->name }}</h1>
    </div>
    <div class="actions">
        <a href="{{ route('courses.edit', $course) }}" class="btn">Upravit</a>
        <form method="POST" action="{{ route('courses.destroy', $course) }}" class="inline"
              onsubmit="return confirm('Opravdu smazat kurz včetně všech přihlášek?')">
            @csrf @method('DELETE')
            <button class="btn btn-danger">Smazat</button>
        </form>
    </div>
</div>

<div class="stats">
    <div class="stat"><b>{{ $course->starts_at->format('j. n. Y') }}</b><span>začátek v {{ $course->starts_at->format('H:i') }}</span></div>
    <div class="stat"><b>{{ $course->capacity }}</b><span>kapacita</span></div>
    <div class="stat"><b>{{ $course->occupiedSeats() }}</b><span>obsazená místa</span></div>
    <div class="stat"><b>{{ $course->freeSeats() }}</b><span>volná místa</span></div>
</div>

<div class="card">
    <h2>Obsazenost</h2>
    <x-occupancy :course="$course" />
</div>

<div class="card">
    <h2>Přihlásit účastníka</h2>
    @if ($course->isFull())
        <p class="flash flash-error" style="margin:0">Kurz je plně obsazen – další přihlášení není možné.</p>
    @elseif ($availableParticipants->isEmpty())
        <p class="muted" style="margin:0">Všichni účastníci už jsou přihlášeni. <a href="{{ route('participants.create') }}">Přidat nového účastníka</a></p>
    @else
        <form method="POST" action="{{ route('courses.enrollments.store', $course) }}" class="filters">
            @csrf
            <div class="field" style="flex:1">
                <label for="participant_id">Účastník</label>
                <select id="participant_id" name="participant_id" required class="@error('participant_id') is-invalid @enderror">
                    <option value="">— vyberte —</option>
                    @foreach ($availableParticipants as $p)
                        <option value="{{ $p->id }}" @selected(old('participant_id') == $p->id)>{{ $p->name }} ({{ $p->email }})</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn btn-primary" style="margin-bottom:1px">Přihlásit</button>
        </form>
    @endif
    @error('participant_id') <div class="flash flash-error" style="margin:12px 0 0">{{ $message }}</div> @enderror
</div>

<div class="card" style="padding:0">
    <div style="padding:20px 20px 6px"><h2>Seznam přihlášených ({{ $enrollments->count() }})</h2></div>
    <table>
        <thead>
        <tr><th>Účastník</th><th>E-mail</th><th>Přihlášen</th><th>Stav</th><th>Změnit stav</th><th></th></tr>
        </thead>
        <tbody>
        @forelse ($enrollments as $e)
            <tr>
                <td><a href="{{ route('participants.show', $e->participant) }}">{{ $e->participant->name }}</a></td>
                <td class="muted">{{ $e->participant->email }}</td>
                <td>{{ $e->enrolled_at->format('j. n. Y H:i') }}</td>
                <td><span class="badge badge-{{ $e->status->value }}">{{ $e->status->label() }}</span></td>
                <td>
                    <div class="actions">
                        @foreach (\App\Enums\EnrollmentStatus::cases() as $status)
                            @continue($status === $e->status)
                            @continue($e->status === \App\Enums\EnrollmentStatus::Cancelled && $status === \App\Enums\EnrollmentStatus::Completed)
                            <form method="POST" action="{{ route('enrollments.update', $e) }}" class="inline">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="{{ $status->value }}">
                                <button class="btn btn-sm">{{ match($status) {
                                    \App\Enums\EnrollmentStatus::Enrolled => 'Obnovit',
                                    \App\Enums\EnrollmentStatus::Cancelled => 'Zrušit',
                                    \App\Enums\EnrollmentStatus::Completed => 'Dokončeno',
                                } }}</button>
                            </form>
                        @endforeach
                    </div>
                </td>
                <td>
                    <form method="POST" action="{{ route('enrollments.destroy', $e) }}" class="inline"
                          onsubmit="return confirm('Odstranit přihlášku úplně?')">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-danger" title="Odstranit přihlášku">✕</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="empty">Zatím nikdo není přihlášen.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
