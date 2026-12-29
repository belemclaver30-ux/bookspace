@props(['photos'])
{{--
    Photos de l'accueil sur téléphone et tablette : trois bandes inclinées sur
    l'aplat orange ; celles des côtés sortent de l'écran sur téléphone.
    `photos` : trois adresses d'images, de gauche à droite.
--}}
@php
    // Décalage horizontal et vertical de chaque bande, puis cadrage de la photo.
    $bandes = [[-46, 34, 'xMidYMid'], [112, 4, 'xMaxYMid'], [270, 34, 'xMidYMid']];
@endphp
<div {{ $attributes->merge(['class' => 'relative']) }}>
    <svg viewBox="0 0 400 274" class="block w-full overflow-visible" aria-hidden="true">
        <defs>
            <mask id="bande" maskUnits="userSpaceOnUse" x="0" y="0" width="182" height="236">
                <polygon points="50,14 164,14 130,222 16,222" fill="#fff" stroke="#fff" stroke-width="28" stroke-linejoin="round" />
            </mask>
        </defs>
        @foreach ($bandes as $n => [$x, $y, $cadrage])
            <g transform="translate({{ $x }} {{ $y }})" mask="url(#bande)">
                <rect width="182" height="236" fill="#D9CFC8" />
                <image href="{{ $photos[$n] }}" width="182" height="236" preserveAspectRatio="{{ $cadrage }} slice" class="grayscale" />
            </g>
        @endforeach
    </svg>
    <x-badge-tournant class="bottom-[-4%] left-[16%] w-[23%]" />
</div>
