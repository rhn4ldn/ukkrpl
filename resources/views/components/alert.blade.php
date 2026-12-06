@props([
    'type' => 'success',
])

@php
    // Alert sukses menutup sendiri; error/validasi tetap menunggu ditutup manual.
    $autoDismissDelay = $type === 'success' ? 6000 : 0;
@endphp

<div class="alert alert-{{ $type }} alert-dismissible fade show" role="alert"
    x-data="autoDismissAlert({ delay: {{ $autoDismissDelay }} })"
    x-on:mouseenter="pause()" x-on:mouseleave="resume()">
    {{ $slot }}

    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
