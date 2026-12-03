@props(['name'])
<svg {{ $attributes->class('icon') }} width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><use href="{{ asset('assets/images/ui-icons.svg') }}#{{ $name }}"></use></svg>
