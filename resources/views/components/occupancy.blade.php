@props(['course'])
@php
    $pct = $course->occupancyPercent();
    $cls = $course->isFull() ? 'full' : ($pct >= 80 ? 'warn' : '');
@endphp
<div class="occ">
    <div class="bar {{ $cls }}" style="flex:1"><span style="width: {{ $pct }}%"></span></div>
    <small>{{ $course->occupiedSeats() }} / {{ $course->capacity }}</small>
</div>
