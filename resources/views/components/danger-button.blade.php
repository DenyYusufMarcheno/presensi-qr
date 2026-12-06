<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center rounded-lg border border-transparent bg-red-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-red-800 focus-visible:ring-red-600 disabled:cursor-not-allowed disabled:opacity-50']) }}>
    {{ $slot }}
</button>
