@props(['photos'])
{{--
    Mosaïque de l'accueil : quatre photos en noir et blanc découpées en formes
    inclinées aux coins arrondis et badge tournant (lien vers les espaces).
    `photos` : quatre adresses d'images, dans l'ordre haut, milieu, bas, gauche.
    Les coins sont arrondis par un contour épais (stroke-linejoin) dans le masque.
--}}
@php
    $formes = [
        // points du masque, puis cadre de la photo (x, y, largeur, hauteur)
        ['194,16 412,16 446,136 229,136', [178, 0, 288, 152]],
        ['229,180 450,180 450,298 229,298', [213, 164, 253, 150]],
        ['229,342 446,342 412,460 194,460', [178, 326, 288, 150]],
        ['16,120 176,120 185,152 185,324 174,356 16,356', [0, 104, 201, 268]],
    ];
@endphp
<div {{ $attributes->merge(['class' => 'relative aspect-square']) }}>
    <svg viewBox="0 0 476 476" class="h-full w-full" aria-hidden="true">
        <defs>
            @foreach ($formes as $n => [$points])
                <mask id="mosaique-{{ $n }}">
                    <polygon points="{{ $points }}" fill="#fff" stroke="#fff" stroke-width="32" stroke-linejoin="round" />
                </mask>
            @endforeach
        </defs>
        @foreach ($formes as $n => [$points, [$x, $y, $l, $h]])
            <g mask="url(#mosaique-{{ $n }})">
                <rect x="{{ $x }}" y="{{ $y }}" width="{{ $l }}" height="{{ $h }}" fill="#D9CFC8" />
                <image href="{{ $photos[$n] }}" x="{{ $x }}" y="{{ $y }}" width="{{ $l }}" height="{{ $h }}"
                       preserveAspectRatio="{{ $n === 3 ? 'xMaxYMid' : 'xMidYMid' }} slice" class="grayscale" />
            </g>
        @endforeach
    </svg>

    <x-badge-tournant class="left-[-3%] top-[65%] w-[25%]" />
</div>
