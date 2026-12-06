<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center rounded-lg border border-transparent bg-indigo-900 px-5 py-3 text-sm font-semibold text-white shadow-sm hover:bg-indigo-800 focus-visible:ring-indigo-700 active:bg-indigo-950 disabled:cursor-not-allowed disabled:opacity-50']) }}>
    {{ $slot }}
</button>
