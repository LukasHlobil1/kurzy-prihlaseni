@extends('layouts.app')
@section('title', $participant->name)

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $participant->name }}</h1>
        <div class="muted">{{ $participant->email }}</div>
    </div>
    <div class="actions">
        <a href="{{ route('participants.edit', $participant) }}" class="btn">Upravit</a>
        <form method="POST" action="{{ route('participants.destroy', $participant) }}" class="inline"
              onsubmit="return confirm('Opravdu smazat účastníka včetně jeho přihlášek?')">
            @csrf @method('DELETE')
            <button class="btn btn-danger">Smazat</button>
        </form>
    </div>
</div>

<div class="card" style="padding:0">
    <div style="padding:20px 20px 6px"><h2>Přihlášky do kurzů</h2></div>
    <table>
        <thead><tr><th>Kurz</th><th>Termín</th><th>Přihlášen</th><th>Stav</th><th></th></tr></thead>
        <tbody>
        @forelse ($enrollments as $e)
            <tr>
                <td><a href="{{ route('courses.show', $e->course) }}">{{ $e->course->name }}</a> <code class="muted">{{ $e->course->code }}</code></td>
                <td>{{ $e->course->starts_at->format('j. n. Y H:i') }}</td>
                <td>{{ $e->enrolled_at->format('j. n. Y H:i') }}</td>
                <td><span class="badge badge-{{ $e->status->value }}">{{ $e->status->label() }}</span></td>
                <td>
                    @if ($e->status === \App\Enums\EnrollmentStatus::Enrolled)
                        <form method="POST" action="{{ route('enrollments.update', $e) }}" class="inline">
                            @csrf @method('PATCH')
                            <input type="hidden" name="status" value="cancelled">
                            <button class="btn btn-sm">Zrušit přihlášku</button>
                        </form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="empty">Účastník zatím není přihlášen do žádného kurzu.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
