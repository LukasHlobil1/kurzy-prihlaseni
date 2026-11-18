@extends('layouts.app')
@section('title', 'Kurzy')

@section('content')
<div class="page-head">
    <h1>Nabídka kurzů</h1>
    <a href="{{ route('courses.create') }}" class="btn btn-primary">+ Nový kurz</a>
</div>

<form method="GET" action="{{ route('courses.index') }}" class="card filters">
    <div class="field">
        <label for="q">Hledat</label>
        <input type="text" id="q" name="q" value="{{ request('q') }}" placeholder="název nebo kód">
    </div>
    <div class="field">
        <label for="from">Termín od</label>
        <input type="date" id="from" name="from" value="{{ request('from') }}" class="@error('from') is-invalid @enderror">
    </div>
    <div class="field">
        <label for="to">Termín do</label>
        <input type="date" id="to" name="to" value="{{ request('to') }}" class="@error('to') is-invalid @enderror">
    </div>
    <label class="check">
        <input type="checkbox" name="available" value="1" @checked(request()->boolean('available'))>
        Jen s volnými místy
    </label>
    <div class="actions" style="padding-bottom:2px">
        <button class="btn btn-primary" type="submit">Filtrovat</button>
        <a class="btn" href="{{ route('courses.index') }}">Zrušit filtr</a>
    </div>
    @if ($errors->any())
        <div class="field" style="flex-basis:100%"><div class="error">{{ $errors->first() }}</div></div>
    @endif
</form>

<div class="card" style="padding:0">
    <table>
        <thead>
        <tr>
            <th>Kód</th>
            <th>Název</th>
            <th>Termín</th>
            <th style="width:220px">Obsazenost</th>
            <th>Volná místa</th>
            <th></th>
        </tr>
        </thead>
        <tbody>
        @forelse ($courses as $course)
            <tr>
                <td><code>{{ $course->code }}</code></td>
                <td><a href="{{ route('courses.show', $course) }}">{{ $course->name }}</a></td>
                <td>{{ $course->starts_at->format('j. n. Y H:i') }}</td>
                <td><x-occupancy :course="$course" /></td>
                <td>
                    @if ($course->isFull())
                        <span class="badge badge-full">Obsazeno</span>
                    @else
                        <span class="badge badge-free">{{ $course->freeSeats() }} volných</span>
                    @endif
                </td>
                <td class="actions">
                    <a class="btn btn-sm" href="{{ route('courses.show', $course) }}">Detail</a>
                    <a class="btn btn-sm" href="{{ route('courses.edit', $course) }}">Upravit</a>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="empty">Žádné kurzy neodpovídají filtru.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="pagination">{{ $courses->links('partials.pagination') }}</div>
@endsection
