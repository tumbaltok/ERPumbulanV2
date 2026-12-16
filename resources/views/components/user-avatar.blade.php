@props([
    'user',
    'size' => 'sm',
    'id' => null,
    'fallbackId' => null,
])

@php
    $sizeClasses = match ($size) {
        'xs' => 'w-7 h-7 text-[10px]',
        'md' => 'w-10 h-10 text-xs',
        'lg' => 'w-20 h-20 text-xl',
        'xl' => 'w-24 h-24 text-2xl',
        default => 'w-8 h-8 text-xs',
    };
    $avatarUrl = $user?->avatar_url;
    $initials = $user?->initials ?? 'U';
    $alt = $user?->name ?? 'Avatar';
@endphp

@if ($avatarUrl)
    <img src="{{ $avatarUrl }}"
         alt="{{ $alt }}"
         @if ($id) id="{{ $id }}" @endif
         class="{{ $sizeClasses }} rounded-full object-cover shrink-0 border border-sky-200 dark:border-slate-700 shadow-xs">
@else
    <img src=""
         alt="{{ $alt }}"
         @if ($id) id="{{ $id }}" @endif
         class="{{ $sizeClasses }} rounded-full object-cover shrink-0 border border-sky-200 dark:border-slate-700 shadow-xs hidden">
    <div @if ($fallbackId) id="{{ $fallbackId }}" @endif
         class="{{ $sizeClasses }} rounded-full shrink-0 bg-gradient-to-tr from-sky-600 to-cyan-500 text-white font-black flex items-center justify-center shadow-xs select-none">
        {{ $initials }}
    </div>
@endif
