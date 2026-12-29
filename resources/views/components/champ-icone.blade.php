@props(['icone', 'libelle', 'type' => 'text'])
{{--
    Champ des écrans de connexion et d'inscription. Ordinateur : libellé au-dessus,
    icône à gauche. Mobile : pilule grise avec le libellé à l'intérieur. Un champ
    `password` reçoit un bouton Afficher / Masquer (un œil sur mobile). Les autres
    attributs (wire:model, autocomplete…) vont sur l'<input>.
--}}
@php
    $id = 'champ-' . $icone;
    $motDePasse = $type === 'password';
@endphp
<div class="relative mb-2 lg:mb-4" @if ($motDePasse) x-data="{ voir: false }" @endif>
    <label for="{{ $id }}" class="etiquette max-lg:pointer-events-none max-lg:absolute max-lg:left-6 max-lg:top-2.5 max-lg:z-10 max-lg:mb-0">{{ $libelle }}</label>
    <div class="relative">
        <span class="pointer-events-none absolute inset-y-0 left-4 hidden items-center text-brand-dark lg:flex"><x-icone :nom="$icone" :taille="20" /></span>
        <input id="{{ $id }}" type="{{ $type }}" @if ($motDePasse) :type="voir ? 'text' : 'password'" @endif
               {{ $attributes->class(['champ max-lg:px-6 max-lg:pb-2 max-lg:pt-7 lg:pl-12', 'max-lg:pr-20 lg:pr-24' => $motDePasse]) }}>
        @if ($motDePasse)
            <button type="button" @click="voir = ! voir" :aria-label="voir ? 'Masquer le mot de passe' : 'Afficher le mot de passe'" aria-label="Afficher le mot de passe"
                    class="absolute text-brand-dark max-lg:inset-y-0 max-lg:right-0 max-lg:flex max-lg:w-[68px] max-lg:items-center max-lg:justify-center max-lg:rounded-r-full max-lg:border-l-4 max-lg:border-white max-lg:bg-[#F4F1EF] lg:inset-y-0 lg:right-1 lg:my-auto lg:h-10 lg:rounded-lg lg:px-3 lg:text-[13px] lg:font-bold">
                <span class="lg:hidden" x-show="! voir"><x-icone nom="oeil" :taille="22" /></span>
                <span class="lg:hidden" x-show="voir" x-cloak><x-icone nom="oeil-barre" :taille="22" /></span>
                <span class="hidden lg:inline" x-text="voir ? 'Masquer' : 'Afficher'">Afficher</span>
            </button>
        @endif
    </div>
</div>
