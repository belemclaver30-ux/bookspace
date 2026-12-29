@props(['href', 'image', 'alt' => ''])
{{--
    Cadre photo de l'accueil : coins arrondis, texte posé sur la photo et bouton
    rond logé dans une encoche en bas à droite. L'encoche reprend la couleur de
    fond de la section : la préciser avec la variable --fond (blanc par défaut).
    `$haut` (facultatif) : étiquette en haut à gauche.
--}}
<a href="{{ $href }}" {{ $attributes->merge(['class' => 'group relative block outline-offset-4 focus-visible:outline-2 focus-visible:outline-brand']) }}>
    <span class="absolute inset-0 overflow-hidden rounded-[26px] bg-[#3A0E00]">
        <img src="{{ $image }}" alt="{{ $alt }}" loading="lazy" class="h-full w-full object-cover transition-transform duration-700 motion-safe:group-hover:scale-105">
        <span class="absolute inset-0 bg-linear-to-t from-[#3A0E00]/95 via-[#3A0E00]/35 via-40% to-transparent to-70%"></span>
    </span>
    @isset($haut)
        <span class="absolute left-4 top-4">{{ $haut }}</span>
    @endisset
    <div class="absolute bottom-0 left-0 right-[76px] block p-5 text-white lg:p-6 lg:pr-0">{{ $slot }}</div>
    <span class="encoche" aria-hidden="true">
        <span class="flex h-[54px] w-[54px] items-center justify-center rounded-full bg-brand text-white transition-colors group-hover:bg-brand-dark">
            <svg width="20" height="20" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10h14m-5-5 5 5-5 5" /></svg>
        </span>
    </span>
</a>
