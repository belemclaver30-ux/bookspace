@props(['title' => null, 'fond' => 'bg-slate-50', 'vitrine' => false, 'etroit' => false, 'retour' => null])
{{--
    Écran plein (sans navigation).
    - Mobile : colonne centrée.
    - Bureau (≥ 1024 px) : carte large sur fond gris (étroite avec `etroit` : paiement,
      confirmation, texte à lire) ; avec `vitrine` (connexion,
      inscription…), carte blanche sur fond orange : disque de bienvenue et sphères à gauche,
      formulaire à droite. Sur mobile : titre de la page centré sur fond orange, puis le
      formulaire dans une feuille blanche arrondie (`.feuille` : champs et boutons en pilule).
      `retour` : destination de secours du bouton retour affiché sur l'en-tête mobile.
      overflow-clip (et non hidden) : les en-têtes et barres « sticky » restent collants.
--}}
<x-layouts.base :title="$title">
    @if ($vitrine)
        <div class="flex min-h-dvh bg-brand lg:items-center lg:justify-center lg:bg-linear-to-br lg:from-brand-dark lg:to-[#5A1500] lg:p-8">
            <div class="relative flex w-full flex-col overflow-clip lg:min-h-[640px] lg:bg-white lg:max-w-[1180px] lg:flex-row lg:rounded-[28px] lg:shadow-[0_30px_80px_rgba(40,10,0,0.45)]">
                {{-- Mobile : titre de la page sur fond orange. --}}
                <div class="relative shrink-0 px-6 pb-[100px] pt-[max(16px,env(safe-area-inset-top))] text-center text-white lg:hidden">
                    <div aria-hidden="true" class="absolute -left-[136px] top-[76px] h-[190px] w-[190px] rounded-full bg-gold"></div>
                    <div aria-hidden="true" class="absolute -right-[130px] top-[128px] h-[200px] w-[200px] rounded-full bg-[#3A0E00]"></div>
                    <div class="relative flex h-10 items-center justify-center">
                        @if ($retour)
                            <div class="absolute left-0"><x-retour :href="$retour" /></div>
                        @endif
                        <a href="/" class="font-display text-[17px] font-extrabold">BookSpace</a>
                    </div>
                    <h1 class="relative mx-auto mt-6 max-w-[7em] text-balance font-display text-[32px] font-bold leading-[1.12] tracking-[-0.6px]">{{ $title }}</h1>
                </div>

                {{-- Ordinateur : grand disque et sphères. --}}
                <div class="relative hidden w-[50%] shrink-0 lg:block">
                    <div aria-hidden="true" class="sphere absolute -left-[20%] -top-[130px] aspect-square w-[116%]"></div>
                    <div aria-hidden="true" class="sphere absolute right-[6%] top-[54%] h-[200px] w-[200px]"></div>
                    <div aria-hidden="true" class="sphere absolute -bottom-[110px] -left-[110px] h-[290px] w-[290px]"></div>

                    <div class="relative px-14 pt-12 text-white">
                        <a href="/" class="inline-flex items-center gap-2.5" aria-label="BookSpace, accueil">
                            <span class="flex rounded-xl ring-2 ring-white/70"><x-logo-marque :taille="36" class="shadow-none!" /></span>
                            <span class="font-display text-[18px] font-extrabold">BookSpace</span>
                        </a>
                        <p class="mt-20 font-display text-[52px] font-extrabold leading-none tracking-[-1.2px]">Bienvenue</p>
                        <p class="mt-4 max-w-[15em] font-display text-[20px] font-semibold leading-snug">
                            Studios et terrains de Ouagadougou
                        </p>
                        <p class="mt-3 max-w-[330px] text-[16px] leading-relaxed">
                            Choisissez un créneau libre et bloquez-le avec un acompte par Mobile Money.
                        </p>
                    </div>
                </div>

                <div aria-hidden="true" class="sphere absolute -bottom-[80px] -right-[80px] hidden h-[160px] w-[160px] lg:block"></div>
                <div class="feuille relative -mt-11 flex flex-1 flex-col rounded-t-[40px] bg-white pt-5 lg:mt-0 lg:justify-center lg:rounded-none lg:bg-transparent lg:py-8">
                    <div class="mx-auto w-full max-w-[460px]">{{ $slot }}</div>
                </div>
            </div>
        </div>
    @else
        <div class="flex min-h-dvh justify-center {{ $fond }} lg:items-start lg:bg-slate-100 lg:px-8 lg:py-10">
            <div class="relative flex min-h-dvh w-full max-w-[440px] flex-col {{ $fond }} lg:min-h-[calc(100dvh-5rem)] {{ $etroit ? 'lg:max-w-2xl' : 'lg:max-w-6xl' }} lg:overflow-clip lg:rounded-3xl lg:shadow-[0_10px_40px_rgba(120,40,15,0.10)]">
                {{ $slot }}
            </div>
        </div>
    @endif
</x-layouts.base>
