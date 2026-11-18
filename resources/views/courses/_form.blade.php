@csrf
<div class="grid-2">
    <div class="field">
        <label for="name">Název kurzu</label>
        <input type="text" id="name" name="name" value="{{ old('name', $course->name) }}" required maxlength="255"
               class="@error('name') is-invalid @enderror">
        @error('name') <div class="error">{{ $message }}</div> @enderror
    </div>
    <div class="field">
        <label for="code">Kód kurzu</label>
        <input type="text" id="code" name="code" value="{{ old('code', $course->code) }}" required maxlength="50"
               placeholder="např. PHP-101" class="@error('code') is-invalid @enderror">
        @error('code') <div class="error">{{ $message }}</div> @enderror
    </div>
    <div class="field">
        <label for="capacity">Kapacita</label>
        <input type="number" id="capacity" name="capacity" value="{{ old('capacity', $course->capacity) }}" required min="1" step="1"
               class="@error('capacity') is-invalid @enderror">
        @error('capacity') <div class="error">{{ $message }}</div> @enderror
    </div>
    <div class="field">
        <label for="starts_at">Začátek kurzu</label>
        <input type="datetime-local" id="starts_at" name="starts_at" required
               value="{{ old('starts_at', $course->starts_at?->format('Y-m-d\TH:i')) }}"
               class="@error('starts_at') is-invalid @enderror">
        @error('starts_at') <div class="error">{{ $message }}</div> @enderror
    </div>
</div>
