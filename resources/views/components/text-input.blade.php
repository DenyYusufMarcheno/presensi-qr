@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'block rounded-lg border-slate-300 text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-indigo-700 focus:ring-indigo-700 disabled:cursor-not-allowed disabled:bg-slate-100']) }}>
