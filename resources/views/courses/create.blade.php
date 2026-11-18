@extends('layouts.app')
@section('title', 'Nový kurz')

@section('content')
<div class="page-head"><h1>Nový kurz</h1></div>
<form method="POST" action="{{ route('courses.store') }}" class="card" novalidate>
    @include('courses._form')
    <div class="actions">
        <button type="submit" class="btn btn-primary">Uložit kurz</button>
        <a href="{{ route('courses.index') }}" class="btn">Zpět</a>
    </div>
</form>
@endsection
