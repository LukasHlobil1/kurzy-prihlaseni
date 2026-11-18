@extends('layouts.app')
@section('title', 'Nový účastník')

@section('content')
<div class="page-head"><h1>Nový účastník</h1></div>
<form method="POST" action="{{ route('participants.store') }}" class="card" novalidate>
    @include('participants._form')
    <div class="actions">
        <button type="submit" class="btn btn-primary">Uložit účastníka</button>
        <a href="{{ route('participants.index') }}" class="btn">Zpět</a>
    </div>
</form>
@endsection
