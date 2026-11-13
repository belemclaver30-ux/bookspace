@props(['title' => null, 'fond' => 'bg-slate-50', 'vitrine' => false, 'etroit' => false])
{{--
    Écran plein (sans navigation).
    - Mobile : colonne centrée.
    - Bureau (≥ 1024 px) : carte large sur fond gris (étroite avec `etroit` : paiement,
      confirmation, texte à lire) ; avec `vitrine` (connexion,
      inscription…), écran coupé en deux : visuel de marque à gauche, formulaire à droite
      (sur mobile, ce visuel devient un bandeau au-dessus du formulaire).
      overflow-clip (et non hidden) : les en-têtes et barres « sticky » restent collants.
--}}
<x-layouts.base :title="$title">
    @if ($vitrine)
        <div class="flex min-h-dvh {{ $fond }}">
            <div aria-hidden="true" class="sticky top-0 hidden h-dvh w-[46%] max-w-[720px] shrink-0 overflow-hidden bg-[#5A1500] lg:block">
                <div class="absolute inset-0 bg-cover bg-center"
                     style="background-image: url('https://images.unsplash.com/photo-1598488035139-bdbb2231ce04?w=1400&q=80&auto=format&fit=crop')"></div>
                <div class="absolute inset-0 bg-gradient-to-t from-[#3A0E00] via-[#3A0E00]/45 to-[#3A0E00]/20"></div>
                <a href="/" class="absolute left-10 top-9 flex items-center gap-3">
                    <x-logo-marque />
                    <div class="font-display text-xl font-extrabold text-white">BookSpace</div>
                </a>
                <div class="absolute inset-x-10 bottom-12">
                    <p class="text-balance font-display text-[clamp(26px,4.4vh,38px)] font-extrabold leading-[1.15] tracking-[-0.6px] text-white">
                        Studios et terrains de Ouagadougou, réservés en quelques secondes.
                    </p>
                    <p class="mt-4 max-w-md text-[15px] leading-relaxed text-white/75">
                        Disponibilités en temps réel, acompte par Mobile Money, zéro double réservation.
                    </p>
                </div>
            </div>
            <div class="flex min-h-dvh flex-1 justify-center lg:items-center">
                <div class="relative flex min-h-dvh w-full max-w-[440px] flex-col lg:min-h-0 lg:py-10">
                    {{-- Mobile : le même visuel de marque, en bandeau au-dessus du formulaire. --}}
                    <div aria-hidden="true" class="relative h-[150px] shrink-0 overflow-hidden bg-[#5A1500] lg:hidden">
                        <div class="absolute inset-0 bg-cover bg-center"
                             style="background-image: url('https://images.unsplash.com/photo-1598488035139-bdbb2231ce04?w=900&q=80&auto=format&fit=crop')"></div>
                        <div class="absolute inset-0 bg-gradient-to-t from-[#3A0E00] via-[#3A0E00]/50 to-[#3A0E00]/20"></div>
                        <div class="absolute left-5 top-[max(16px,env(safe-area-inset-top))] flex items-center gap-2.5">
                            <x-logo-marque :taille="34" />
                            <span class="font-display text-[17px] font-extrabold text-white">BookSpace</span>
                        </div>
                        <p class="absolute inset-x-5 bottom-4 font-display text-[17px] font-bold leading-snug text-white">
                            Studios et terrains de Ouagadougou, réservés en quelques secondes.
                        </p>
                    </div>
                    {{ $slot }}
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
