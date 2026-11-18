@csrf
<div class="grid-2">
    <div class="field">
        <label for="name">Jméno a příjmení</label>
        <input type="text" id="name" name="name" value="{{ old('name', $participant->name) }}" required maxlength="255"
               class="@error('name') is-invalid @enderror">
        @error('name') <div class="error">{{ $message }}</div> @enderror
    </div>
    <div class="field">
        <label for="email">E-mail</label>
        <input type="email" id="email" name="email" value="{{ old('email', $participant->email) }}" required maxlength="255"
               class="@error('email') is-invalid @enderror">
        @error('email') <div class="error">{{ $message }}</div> @enderror
    </div>
</div>
