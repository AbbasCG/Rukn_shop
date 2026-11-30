<button {{ $attributes->merge(['type' => 'submit', 'class' => 'btn bg-red-700 text-white shadow-soft hover:-translate-y-0.5 hover:bg-red-800 focus-visible:ring-red-600/50']) }}>
    {{ $slot }}
</button>
