@php
    $photo = fn (string $id, int $largeur) => "https://images.unsplash.com/{$id}?w={$largeur}&q=80&auto=format&fit=crop";
    $studio = 'photo-1598488035139-bdbb2231ce04';
    $terrain = 'photo-1459865264687-595d652de67e';
    $piano = 'photo-1520523839897-bd0b52f945a0';
    $match = 'photo-1574629810360-7efbbe195018';

    // Ordinateur : aperçu des espaces publiés (les fiches demandent une connexion).
    $espaces = \App\Models\Espace::query()->publies()->with('photos')->latest()->take(8)->get();
    $totalEspaces = \App\Models\Espace::query()->publies()->count();
    $tarifMin = \App\Models\Espace::query()->publies()->min('tarif_horaire');
@endphp
<x-layouts.base>
    {{-- Une seule page pour téléphone et ordinateur : les colonnes s'empilent sous 1024 px. --}}
    <div class="min-h-dvh bg-[#FFF8F3]"
         x-data="{ menu: false }">
        {{-- En-tête --}}
        <header class="sticky top-0 z-20 border-b border-brand-100/70 bg-white/95 backdrop-blur-md" @keydown.escape.window="menu = false">
            <div class="mx-auto flex max-w-[2560px] items-center justify-between gap-3 px-4 pb-3 pt-[max(12px,env(safe-area-inset-top))] sm:px-8 lg:px-[5vw] lg:py-4">
                <a href="/" class="flex min-w-0 items-center gap-2.5 sm:gap-3">
                    <x-logo-marque :taille="38" />
                    <div>
                        <div class="font-display text-lg font-extrabold leading-none tracking-[-0.3px] text-brand-dark">BookSpace</div>
                        <div class="mt-0.5 text-[11px] tracking-[0.5px] text-slate-500">Ouagadougou</div>
                    </div>
                </a>
                <div class="flex shrink-0 items-center gap-1.5 sm:gap-3">
                    <a href="/connexion" class="hidden rounded-full px-4 py-2.5 text-[14.5px] font-semibold text-brand-dark hover:bg-brand-50 lg:block">Se connecter</a>
                    {{-- Petits écrans : libellé court, puis bouton masqué sous 360 px (il reste dans le menu ☰ et sous le titre). --}}
                    <a href="/inscription" class="hidden whitespace-nowrap rounded-full bg-brand px-4 py-2.5 text-[13.5px] font-semibold text-white hover:bg-[#E54600] min-[360px]:block sm:px-5 sm:text-[14.5px]">
                        <span class="min-[420px]:hidden">S'inscrire</span><span class="hidden min-[420px]:inline">Créer un compte</span>
                    </a>
                    {{-- Mobile : liens vers les sections et connexion, dans un menu déroulant. --}}
                    <button type="button" @click="menu = !menu" :aria-expanded="menu" aria-label="Menu"
                            class="-mr-1.5 rounded-xl p-1.5 text-brand-dark hover:bg-brand-50 lg:hidden">
                        <span x-show="!menu"><x-icone nom="menu" taille="24" /></span>
                        <span x-show="menu" x-cloak><x-icone nom="fermer" taille="24" /></span>
                    </button>
                </div>
            </div>
            <div x-show="menu" x-cloak x-transition.opacity @click.outside="menu = false"
                 class="border-t border-brand-100/70 bg-white px-4 pb-5 pt-2 lg:hidden">
                <nav class="flex flex-col text-[16px] font-semibold text-ink">
                    <a href="#espaces" @click="menu = false" class="border-b border-brand-100/70 py-3.5">Espaces disponibles</a>
                    <a href="#gerants" @click="menu = false" class="border-b border-brand-100/70 py-3.5">Pour les gérants</a>
                </nav>
                <div class="mt-4 flex flex-col gap-2.5">
                    <a href="/connexion" class="rounded-full border-[1.5px] border-brand-dark/20 bg-white px-4 py-3.5 text-center text-[15.5px] font-bold text-brand-dark">Se connecter</a>
                    <a href="/inscription" class="rounded-full bg-brand px-4 py-3.5 text-center text-[15.5px] font-bold text-white">Créer un compte</a>
                </div>
            </div>
        </header>

        {{-- Présentation --}}
        {{-- Ordinateur : tient dans le premier écran (hauteur de fenêtre moins l'en-tête) ; tailles indexées sur la fenêtre. --}}
        <section class="relative flex min-h-[calc(100svh-65px)] flex-col overflow-hidden lg:min-h-[max(560px,calc(100dvh-73px))]">
            {{-- Aplat incliné derrière les photos, jusqu'au bord de l'écran. --}}
            <div aria-hidden="true" class="pointer-events-none absolute inset-y-0 right-0 hidden w-[36%] bg-brand [clip-path:polygon(22%_0,100%_0,100%_100%,0_100%)] lg:block"></div>
            <div aria-hidden="true" class="pointer-events-none absolute right-0 top-0 hidden h-[88px] w-[176px] bg-[radial-gradient(circle,rgba(255,255,255,0.35)_4px,transparent_4.5px)] bg-size-[22px_22px] lg:block"></div>
            <div aria-hidden="true" class="pointer-events-none absolute left-[40%] top-0 hidden h-[66px] w-44 bg-[radial-gradient(circle,#F6DCCB_4px,transparent_4.5px)] bg-size-[22px_22px] lg:block"></div>

            <div class="relative mx-auto grid w-full max-w-[2560px] items-center px-4 pb-4 pt-5 sm:px-8 sm:pt-10 lg:flex-1 lg:grid-cols-[1.2fr_0.8fr] lg:gap-[3vw] lg:px-[5vw] lg:py-[3vh]">
                <div>
                    <p class="flex items-center gap-3 text-[14px] font-semibold text-ink sm:text-[16px]">
                        <span aria-hidden="true" class="flex shrink-0">
                            <span class="h-4 w-4 rounded-full bg-brand"></span>
                            <span class="-ml-1 h-4 w-4 rounded-full bg-gold"></span>
                            <span class="-ml-1 h-4 w-4 rounded-full bg-[#3A0E00]"></span>
                        </span>
                        Studios et terrains à Ouagadougou
                    </p>
                    <h1 class="mt-4 text-balance font-display text-[clamp(32px,9.6vw,60px)] font-bold leading-[1.12] tracking-[-1.2px] text-ink lg:text-[clamp(36px,min(4.9vw,9.5vh),136px)]">
                        Réservez votre espace en quelques secondes
                    </h1>
                    <p class="mt-3 max-w-[34em] text-balance text-[16px] leading-[1.55] text-slate-600 lg:mt-[3vh] lg:text-[clamp(16px,1.25vw,28px)]">
                        Choisissez un créneau libre et <span class="whitespace-nowrap">bloquez-le</span> avec un acompte par Mobile Money.
                    </p>
                    <div class="mt-5 flex flex-wrap items-center gap-x-8 gap-y-5 lg:mt-[4.5vh]">
                        {{-- Réserver ne demande pas de compte : on mène directement aux espaces. --}}
                        <a href="#espaces" class="group inline-flex w-full items-center justify-center gap-3 rounded-full bg-brand px-7 py-4 sm:w-auto text-[16px] font-semibold text-white hover:bg-[#E54600]">
                            Réserver un espace
                            <svg width="20" height="20" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="transition-transform group-hover:translate-x-1"><path d="M3 10h14m-5-5 5 5-5 5" /></svg>
                        </a>
                        {{-- Téléphone : une seule action ici ; les gérants ont le menu et leur section plus bas. --}}
                        <a href="/inscription?role=gerant" class="hidden py-2 text-[16px] font-semibold text-ink underline sm:block decoration-[1.5px] underline-offset-[6px] hover:text-brand">
                            Publier mon espace
                        </a>
                    </div>
                </div>

                <x-mosaique-accueil class="mx-auto hidden w-full lg:mr-0 lg:block lg:max-w-[max(340px,calc(100dvh-73px-96px-8vh))]"
                    :photos="[$photo($piano, 700), $photo($studio, 700), $photo($terrain, 700), $photo($match, 700)]" />
            </div>
            {{-- Téléphone et tablette : photos sur l'aplat orange, qui occupe le reste de l'écran. --}}
            <div class="relative flex flex-1 items-center -mb-px bg-brand pb-5 pt-6 [clip-path:polygon(0_44px,100%_0,100%_100%,0_100%)] lg:hidden">
                <x-mosaique-mobile class="mx-auto w-full max-w-[520px]" :photos="[$photo($studio, 500), $photo($match, 700), $photo($piano, 500)]" />
            </div>

            {{-- Repères (chiffres réels des espaces publiés). --}}
            <div class="relative bg-[#3A0E00] text-white">
                <ul class="mx-auto grid max-w-[2560px] grid-cols-2 gap-x-4 gap-y-3 px-4 py-4 sm:px-8 lg:min-h-24 lg:grid-cols-4 lg:items-center lg:px-[5vw] lg:py-4">
                    @foreach (array_filter([
                        $totalEspaces ? ['batiment', $totalEspaces . ($totalEspaces > 1 ? ' espaces' : ' espace'), 'studios et terrains'] : null,
                        $tarifMin ? ['revenus', 'Dès ' . fcfa($tarifMin), "l'heure"] : null,
                        ['calendrier', 'En temps réel', 'créneaux à jour'],
                        ['telephone', 'Mobile Money', 'Orange, Moov'],
                    ]) as [$icone, $fort, $detail])
                        <li class="flex items-center gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white/10 text-gold lg:h-12 lg:w-12"><x-icone :nom="$icone" :taille="20" /></span>
                            <span class="min-w-0 leading-tight">
                                <span class="block font-display text-[15px] font-bold lg:text-[18px]">{{ $fort }}</span>
                                <span class="mt-0.5 block text-[12.5px] text-white/75 lg:text-[14px]">{{ $detail }}</span>
                            </span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>

        {{-- Espaces disponibles --}}
        <section id="espaces" class="scroll-mt-16 overflow-hidden bg-white py-14 lg:py-24">
            <div class="mx-auto max-w-[2560px] px-4 sm:px-8 lg:px-[5vw]">
                <div class="text-center">
                    <p class="flex items-center justify-center gap-2 text-[14px] font-semibold text-slate-600">
                        <span class="text-brand"><x-icone nom="calendrier" :taille="18" /></span>Espaces disponibles
                    </p>
                    <h2 class="mx-auto mt-3 max-w-[18em] text-balance font-display text-[clamp(28px,7.5vw,38px)] font-extrabold leading-[1.12] tracking-[-0.8px] text-ink lg:text-[clamp(38px,3.4vw,68px)]">
                        Trouvez <span class="text-brand">le studio ou le terrain</span> qu'il vous faut
                    </h2>
                </div>

                @if ($espaces->isEmpty())
                    <x-vide titre="Aucun espace pour le moment" sous-titre="Les premiers studios et terrains arrivent bientôt." class="mt-10 rounded-3xl bg-[#FFF8F3]" />
                @else
                    {{-- Téléphone : cartes à faire glisser ; à partir de 640 px : grille, une carte sur deux décalée. --}}
                    <div class="-mx-4 mt-9 flex snap-x snap-mandatory scroll-px-4 gap-4 overflow-x-auto px-4 pb-3 [scrollbar-width:none] sm:mx-0 sm:grid sm:grid-cols-2 sm:gap-x-6 sm:gap-y-8 sm:overflow-visible sm:px-0 sm:pb-10 lg:mt-14 xl:grid-cols-4 xl:gap-x-[2vw]">
                        @foreach ($espaces as $espace)
                            @php $musique = $espace->type === 'salle_repetition'; @endphp
                            {{-- Page publique de l'espace : infos, créneaux, réservation et paiement. --}}
                            <x-cadre-encoche href="/espaces/{{ $espace->id }}" :image="$espace->photos->first()?->url ?? \App\Models\Espace::PHOTO_PAR_DEFAUT"
                                class="aspect-[4/5] w-[78%] shrink-0 snap-start sm:w-auto sm:even:translate-y-10">
                                <x-slot:haut>
                                    <span class="flex items-center gap-1.5 rounded-full bg-white px-3 py-1.5 text-[12.5px] font-semibold text-brand-dark">
                                        <x-icone :nom="$musique ? 'musique' : 'football'" :taille="16" />{{ $musique ? 'Studio' : 'Terrain' }}
                                    </span>
                                </x-slot:haut>
                                <h3 class="font-display text-[20px] font-bold leading-tight lg:text-[22px]">{{ $espace->nom }}</h3>
                                <span class="mt-1 block truncate text-[14px] text-white/85">{{ $espace->ville }}</span>
                                <span class="mt-2.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-[14px]">
                                    <span><strong class="text-[16px]">{{ fcfa($espace->tarif_horaire) }}</strong> /h</span>
                                    @if ($espace->nb_avis > 0)
                                        <span class="flex items-center gap-1"><span class="text-gold"><x-icone nom="etoile" :taille="14" :plein="true" /></span>{{ number_format((float) $espace->note_moyenne, 1, ',') }}</span>
                                    @endif
                                </span>
                            </x-cadre-encoche>
                        @endforeach
                    </div>
                    @if ($totalEspaces > $espaces->count())
                        <p class="mt-8 text-center sm:mt-12"><a href="/connexion" class="text-[16px] font-semibold text-brand underline underline-offset-[6px]">Voir les {{ $totalEspaces }} espaces</a></p>
                    @endif
                @endif
            </div>
        </section>

        {{-- Types d'espaces --}}
        <section class="py-14 [--fond:#FFF8F3] lg:py-24">
            <div class="mx-auto max-w-[2560px] px-4 sm:px-8 lg:px-[5vw]">
                <h2 class="text-balance text-center font-display text-[clamp(28px,7.5vw,38px)] font-extrabold leading-[1.12] tracking-[-0.8px] text-ink lg:text-[clamp(38px,3.4vw,68px)]">
                    Deux univers, <span class="text-brand">une seule application</span>
                </h2>
                <div class="mt-9 grid gap-4 sm:grid-cols-2 sm:gap-6 lg:mt-14 lg:gap-[2vw]">
                    @foreach ([
                        ['Studios de répétition', 'Salles équipées pour répéter, enregistrer ou préparer un concert.', $photo($studio, 1200)],
                        ['Terrains de football', 'Terrains à réserver pour vos matchs entre amis ou vos entraînements.', $photo($terrain, 1200)],
                    ] as [$titre, $texte, $img])
                        <x-cadre-encoche href="/inscription" :image="$img" class="aspect-[16/11] lg:aspect-[2/1]">
                            <h3 class="font-display text-[21px] font-bold leading-tight lg:text-[28px]">{{ $titre }}</h3>
                            <span class="mt-1.5 block max-w-sm text-[14.5px] text-white/85 lg:text-[16px]">{{ $texte }}</span>
                        </x-cadre-encoche>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Gérants --}}
        <section id="gerants" class="scroll-mt-20 px-4 pb-14 sm:px-8 lg:px-[5vw] lg:pb-24">
            <div class="relative mx-auto flex max-w-[2304px] flex-col gap-7 overflow-hidden rounded-[28px] bg-brand-dark px-6 py-10 lg:flex-row lg:items-center lg:justify-between lg:gap-10 lg:rounded-[32px] lg:px-14 lg:py-14">
                <div aria-hidden="true" class="absolute -right-24 -top-24 h-80 w-80 rounded-full bg-brand/40 blur-3xl"></div>
                <div class="relative max-w-xl">
                    <h2 class="font-display text-[26px] font-extrabold leading-tight lg:text-[34px] tracking-[-0.5px] text-white">Vous gérez un studio ou un terrain ?</h2>
                    <p class="mt-4 text-[16.5px] leading-[1.6] text-white/80">
                        Publiez-le, recevez des réservations payées d'avance et suivez votre planning et vos revenus depuis un tableau de bord.
                    </p>
                </div>
                <a href="/inscription?role=gerant" class="relative shrink-0 rounded-full bg-gold px-8 py-4 text-center text-[16px] font-bold text-[#3A0E00] hover:bg-[#FFC81A]">
                    Publier mon espace
                </a>
            </div>
        </section>

        {{-- Pied de page --}}
        <footer class="border-t border-brand-100/70">
            <div class="mx-auto flex max-w-[2560px] flex-col gap-3 px-4 pb-[calc(24px+env(safe-area-inset-bottom))] pt-6 text-[13.5px] text-slate-500 sm:flex-row sm:items-center sm:justify-between sm:px-8 sm:py-8 lg:px-[5vw]">
                <span>© {{ date('Y') }} BookSpace · Ouagadougou</span>
                <div class="flex gap-6">
                    <a href="/conditions" class="hover:text-brand">Conditions d'utilisation</a>
                    <a href="/confidentialite" class="hover:text-brand">Confidentialité</a>
                </div>
            </div>
        </footer>
    </div>
</x-layouts.base>
