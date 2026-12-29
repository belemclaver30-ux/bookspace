@php $id = 'cercle-' . Str::random(6); @endphp
{{-- Pastille « Réservez • Jouez • Répétez » de l'accueil, lien vers les espaces. Position et taille par classes. --}}
<a href="#espaces" aria-label="Voir les espaces disponibles"
   {{ $attributes->merge(['class' => 'group absolute rounded-full outline-offset-4 focus-visible:outline-2 focus-visible:outline-brand']) }}>
    <svg viewBox="0 0 120 120" class="block w-full" aria-hidden="true">
        {{-- Pastille dentelée : contour en pointillés autour du disque. --}}
        <circle cx="60" cy="60" r="54" fill="#3A0E00" stroke="#3A0E00" stroke-width="11" stroke-dasharray="0 14.137" stroke-linecap="round" />
        <g class="origin-center motion-safe:animate-[spin_18s_linear_infinite]">
            <path id="{{ $id }}" d="M60 60m-39 0a39 39 0 1 1 78 0a39 39 0 1 1 -78 0" fill="none" />
            <text fill="#fff" font-size="11.5" font-weight="700">
                <textPath href="#{{ $id }}" textLength="240" lengthAdjust="spacing">RÉSERVEZ • JOUEZ • RÉPÉTEZ • </textPath>
            </text>
        </g>
        <circle cx="60" cy="60" r="22" fill="var(--color-brand)" />
        <path d="M51 60h18m-7-7 7 7-7 7" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"
              class="origin-center transition-transform group-hover:rotate-90" />
    </svg>
</a>
