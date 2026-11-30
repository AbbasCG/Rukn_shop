{{-- Brand logo. Size it with a class (e.g. "h-9 w-auto"); without one it is h-12. --}}
<img src="{{ asset('images/dark-logo.svg') }}"
     alt="{{ config('app.name', 'Rukn') }}"
     width="317" height="124"
     {{ $attributes->has('class') ? $attributes : $attributes->merge(['class' => 'h-12 w-auto']) }} />
