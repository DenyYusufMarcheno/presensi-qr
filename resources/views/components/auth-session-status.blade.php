@props(['status'])

@if ($status)
    <div role="status" {{ $attributes->merge(['class' => 'mb-5 flex items-start gap-3 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-700']) }}>
        <span class="mt-0.5 font-bold" aria-hidden="true">✓</span>
        {{ $status }}
    </div>
@endif
