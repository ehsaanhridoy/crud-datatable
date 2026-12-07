@props([
    'action',
    'method' => 'POST',
    'id' => null,
    'multipart' => false,
])

@php
    $upperMethod = strtoupper($method);
@endphp

<form
    action="{{ $action }}"
    method="POST"
    @if($id) id="{{ $id }}" @endif
    @if($multipart) enctype="multipart/form-data" @endif
    data-cdt-ajax-form="true"
    {{ $attributes }}
>
    @csrf
    @if(!in_array($upperMethod, ['GET', 'POST'], true))
        @method($upperMethod)
    @endif

    {{ $slot }}
</form>
