@props([
    'photo' => null,
    'userId' => null,
    'size' => 'md',
    'className' => ''
])

@php
    $sizeClasses = [
        'xs' => 'w-6 h-6',
        'sm' => 'w-8 h-8',
        'md' => 'w-10 h-10',
        'lg' => 'w-12 h-12',
        'xl' => 'w-16 h-16',
    ];
    
    $sizeClass = $sizeClasses[$size] ?? $sizeClasses['md'];
    $photoUrl = $photo ? asset('storage/' . $photo) : null;
@endphp

<div class="relative rounded-full overflow-hidden bg-[#D7D0C4] flex items-center justify-center shrink-0 {{ $sizeClass }} {{ $className }}">
    @if($photoUrl)
        <img src="{{ $photoUrl }}" 
             alt="Avatar" 
             class="w-full h-full object-cover"
             loading="lazy">
    @else
        <svg class="w-1/2 h-1/2 text-[#8E8E8E]" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <path d="M20 21a8 8 0 1 0-16 0"></path>
            <circle cx="12" cy="8" r="4"></circle>
        </svg>
    @endif
</div>
