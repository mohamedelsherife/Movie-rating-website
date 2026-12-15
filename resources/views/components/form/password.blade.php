{{-- Password input with a show/hide button. <x-form.password name="password" autocomplete="new-password" /> --}}
@props(['name'])

<div class="password-field" data-password-field>
    <input type="password" name="{{ $name }}" id="{{ $name }}" required
           {{ $attributes->class(['input', 'is-invalid' => $errors->has($name)]) }}>
    <button type="button" class="password-toggle" data-password-toggle aria-label="Show password" aria-pressed="false">
        <i class="fa-solid fa-eye" aria-hidden="true"></i>
    </button>
</div>
