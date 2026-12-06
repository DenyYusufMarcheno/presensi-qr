@props(['active'])

@php
$classes = ($active ?? false)
            ? 'block w-full rounded-lg bg-indigo-50 px-4 py-3 text-start text-sm font-semibold text-indigo-900 focus-visible:ring-indigo-700'
            : 'block w-full rounded-lg px-4 py-3 text-start text-sm font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 focus-visible:ring-indigo-700';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
