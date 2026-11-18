@extends('layouts.app')
@section('title', 'Upravit účastníka')

@section('content')
<div class="page-head"><h1>Upravit účastníka</h1></div>
<form method="POST" action="{{ route('participants.update', $participant) }}" class="card" novalidate>
    @method('PUT')
    @include('participants._form')
    <div class="actions">
        <button type="submit" class="btn btn-primary">Uložit změny</button>
        <a href="{{ route('participants.show', $participant) }}" class="btn">Zpět</a>
    </div>
</form>
@endsection
