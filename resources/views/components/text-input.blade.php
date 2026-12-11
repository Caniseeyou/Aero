@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'border-gray-300 dark:border-slate-700 dark:bg-slate-950 dark:text-gray-100 focus:border-emerald-500 focus:ring-emerald-500 rounded-md shadow-sm']) }}>
