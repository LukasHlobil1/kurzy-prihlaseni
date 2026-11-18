@extends('layouts.app')
@section('title', 'Upravit kurz')

@section('content')
<div class="page-head"><h1>Upravit kurz <span class="muted">{{ $course->code }}</span></h1></div>
<form method="POST" action="{{ route('courses.update', $course) }}" class="card" novalidate>
    @method('PUT')
    @include('courses._form')
    <div class="actions">
        <button type="submit" class="btn btn-primary">Uložit změny</button>
        <a href="{{ route('courses.show', $course) }}" class="btn">Zpět</a>
    </div>
</form>
@endsection
