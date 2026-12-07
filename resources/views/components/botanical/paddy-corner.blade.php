@props(['class' => 'w-32 h-32'])

<svg {{ $attributes->merge(['class' => 'hidden md:block pointer-events-none select-none '.$class]) }}
     viewBox="0 0 140 140"
     fill="none"
     xmlns="http://www.w3.org/2000/svg"
     aria-hidden="true">
    <path d="M18 128C28 96 48 68 82 40" stroke="#185480" stroke-width="1.25" stroke-opacity="0.14" stroke-linecap="round"/>
    <path d="M36 98C26 90 22 80 26 72C34 76 38 86 36 98Z" stroke="#185480" stroke-width="1.25" stroke-opacity="0.14"/>
    <path d="M52 76C42 68 40 58 44 50C52 54 56 64 52 76Z" stroke="#185480" stroke-width="1.25" stroke-opacity="0.14"/>
    <path d="M70 54C62 46 60 36 64 28C72 34 74 44 70 54Z" stroke="#185480" stroke-width="1.25" stroke-opacity="0.14"/>
    <path d="M58 68C70 68 78 62 84 54C74 52 64 58 58 68Z" stroke="#185480" stroke-width="1.25" stroke-opacity="0.14"/>
    <path d="M78 46C90 46 98 40 104 32C94 30 84 36 78 46Z" stroke="#185480" stroke-width="1.25" stroke-opacity="0.14"/>
    <path d="M88 34C96 26 106 24 114 28C108 36 98 38 88 34Z" stroke="#185480" stroke-width="1.25" stroke-opacity="0.14"/>
</svg>
