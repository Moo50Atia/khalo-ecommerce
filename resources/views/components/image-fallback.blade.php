@props([
    'src' => null,
    'alt' => '',
    'kind' => 'product',
])

@php
    $fallback = $kind === 'avatar'
        ? asset('images/khalo-avatar-placeholder.svg')
        : asset('images/khalo-product-placeholder.svg');
    $candidate = filled($src) ? (string) $src : null;
    $path = $candidate ? (parse_url($candidate, PHP_URL_PATH) ?: $candidate) : null;
    $path = $path ? ltrim($path, '/') : null;
    if ($path && str_starts_with($path, 'storage/')) {
        $path = substr($path, strlen('storage/'));
    }
    $decodedPath = $path ? rawurldecode($path) : '';
    $safePath = $decodedPath !== ''
        && ! str_contains($decodedPath, '\\')
        && ! preg_match('/[\x00-\x1F\x7F]/', $decodedPath)
        && ! array_intersect(explode('/', $decodedPath), ['.', '..']);
    $storedImageExists = $safePath && \Illuminate\Support\Facades\Storage::disk('public')->exists($path);
    $imageSrc = $storedImageExists ? asset('storage/' . $path) : $fallback;
@endphp

<img
    src="{{ $imageSrc }}"
    alt="{{ $alt }}"
    {{ $attributes->class('object-cover') }}
    @if(!$storedImageExists) data-fallback="{{ $kind }}" @endif
    @if($storedImageExists) onerror="this.onerror=null;this.dataset.fallback='{{ $kind }}';this.src='{{ $fallback }}'" @endif
>
