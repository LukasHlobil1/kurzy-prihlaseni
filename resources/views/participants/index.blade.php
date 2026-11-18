@extends('layouts.app')
@section('title', 'Účastníci')

@section('content')
<div class="page-head">
    <h1>Účastníci</h1>
    <a href="{{ route('participants.create') }}" class="btn btn-primary">+ Nový účastník</a>
</div>

<form method="GET" class="card filters">
    <div class="field" style="flex:1">
        <label for="q">Hledat</label>
        <input type="text" id="q" name="q" value="{{ $term }}" placeholder="jméno nebo e-mail">
    </div>
    <div class="actions" style="padding-bottom:2px">
        <button class="btn btn-primary">Hledat</button>
        <a href="{{ route('participants.index') }}" class="btn">Zrušit</a>
    </div>
</form>

<div class="card" style="padding:0">
    <table>
        <thead><tr><th>Jméno</th><th>E-mail</th><th>Aktivní přihlášky</th><th></th></tr></thead>
        <tbody>
        @forelse ($participants as $p)
            <tr>
                <td><a href="{{ route('participants.show', $p) }}">{{ $p->name }}</a></td>
                <td class="muted">{{ $p->email }}</td>
                <td>{{ $p->active_enrollments_count }}</td>
                <td class="actions">
                    <a class="btn btn-sm" href="{{ route('participants.show', $p) }}">Detail</a>
                    <a class="btn btn-sm" href="{{ route('participants.edit', $p) }}">Upravit</a>
                </td>
            </tr>
        @empty
            <tr><td colspan="4" class="empty">Žádní účastníci.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="pagination">{{ $participants->links('partials.pagination') }}</div>
@endsection
