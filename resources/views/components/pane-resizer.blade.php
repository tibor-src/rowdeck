@props([
    'pane',
    'current',
    'min',
    'max',
    'direction' => 'horizontal',
    'invert' => false,
    'target' => 'previous',
])

@php
    $vertical = $direction === 'vertical';
    $axis = $vertical ? 'clientY' : 'clientX';
    $styleProp = $vertical ? 'height' : 'width';
    $paneEl = $target === 'parent' ? '$el.parentElement' : '$el.previousElementSibling';
@endphp

<div
    role="separator"
    aria-orientation="{{ $vertical ? 'horizontal' : 'vertical' }}"
    aria-label="Resize {{ $pane }} pane"
    data-pane-resize="{{ $pane }}"
    title="Drag to resize"
    {{ $attributes->class([
        'pane-resizer z-10 shrink-0 bg-transparent hover:bg-sky-500',
        'pane-resizer-x w-1.5 cursor-col-resize' => ! $vertical,
        'pane-resizer-y h-1.5 cursor-row-resize' => $vertical,
    ]) }}
    x-data
    x-on:mousedown.prevent="
        const start = $event.{{ $axis }}
        const startSize = {{ (int) $current }}
        const min = {{ (int) $min }}
        const max = {{ (int) $max }}
        const invert = {{ $invert ? 'true' : 'false' }}
        const pane = {{ $paneEl }}
        const move = (event) => {
            const size = Math.min(max, Math.max(min, startSize + (invert ? start - event.{{ $axis }} : event.{{ $axis }} - start)))
            pane.style.{{ $styleProp }} = size + 'px'
            $el._size = size
        }
        const up = () => {
            window.removeEventListener('mousemove', move)
            window.removeEventListener('mouseup', up)
            document.body.classList.remove('pane-resizing', '{{ $vertical ? 'pane-resizing-y' : 'pane-resizing-x' }}')
            $wire.resizePane({{ \Illuminate\Support\Js::from($pane) }}, $el._size ?? startSize)
        }
        document.body.classList.add('pane-resizing', '{{ $vertical ? 'pane-resizing-y' : 'pane-resizing-x' }}')
        window.addEventListener('mousemove', move)
        window.addEventListener('mouseup', up)
    "
></div>
