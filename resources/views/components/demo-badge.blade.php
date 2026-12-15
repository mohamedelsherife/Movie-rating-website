{{-- Marks the fictional accounts made by DemoSeeder. <x-demo-badge :user="$user" /> --}}
@props(['user'])

@if ($user->is_demo)
    <span {{ $attributes->class('demo-badge') }} title="Fictional account with sample activity">Demo</span>
@endif
