@props(['x', 'y', 'width' => null, 'size' => 7.05, 'align' => 'left', 'bold' => false, 'italic' => false, 'cover' => false])
{{-- Text of the PDF invoice. "y" is the baseline of the first line; "x" is the left edge, or the right one when aligned right. All in points. "cover" hides the lines behind a long text. --}}
@php
    $width ??= $align === 'right' ? 100 : 400;
    $left = $align === 'right' ? $x - $width : $x;
@endphp
<div style="left: {{ $left }}pt; top: {{ $y - 1.2 * $size }}pt; width: {{ $width }}pt; font-size: {{ $size }}pt; text-align: {{ $align }};{{ $bold ? ' font-weight: bold;' : '' }}{{ $italic ? ' font-style: italic;' : '' }}{{ $cover ? ' background: #fff;' : '' }}">{{ $slot }}</div>
