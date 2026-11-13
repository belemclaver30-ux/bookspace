@php
    $vues = [
        [
            'img' => 'https://images.unsplash.com/photo-1598488035139-bdbb2231ce04?w=1200&q=80&auto=format&fit=crop',
            'titre' => 'Réservez votre espace en quelques secondes',
            'sous' => 'Studios de répétition et terrains de foot, à portée de clic.',
        ],
        [
            'img' => 'https://images.unsplash.com/photo-1459865264687-595d652de67e?w=1200&q=80&auto=format&fit=crop',
            'titre' => "Payez l'acompte par Mobile Money",
            'sous' => 'Orange Money, Moov Money : votre créneau bloqué à l’instant.',
        ],
        [
            'img' => 'https://images.unsplash.com/photo-1520523839897-bd0b52f945a0?w=1200&q=80&auto=format&fit=crop',
            'titre' => 'Des disponibilités en temps réel',
            'sous' => 'Zéro double réservation, zéro allers-retours pour rien.',
        ],
    ];

    // Ordinateur : aperçu des espaces publiés (les fiches demandent une connexion).
    $espaces = \App\Models\Espace::query()->publies()->with('photos')->latest()->take(6)->get();
    $totalEspaces = \App\Models\Espace::query()->publies()->count();
@endphp
<x-layouts.base>
    {{-- Une seule page pour téléphone et ordinateur : les colonnes s'empilent sous 1024 px. --}}
    <div class="min-h-dvh bg-[#FFF8F3]"
         x-data="{
            i: 0,
            menu: false,
            total: {{ count($vues) }},
            init() {
                if (window.matchMedia?.('(prefers-reduced-motion: reduce)').matches) return;
                setInterval(() => this.i = (this.i + 1) % this.total, 5000);
            },
         }">
        {{-- En-tête --}}
        <header class="sticky top-0 z-20 border-b border-brand-100/70 bg-[#FFF8F3]/90 backdrop-blur-md" @keydown.escape.window="menu = false">
            <div class="mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 pb-3 pt-[max(12px,env(safe-area-inset-top))] sm:px-8 lg:py-4">
                <a href="/" class="flex min-w-0 items-center gap-2.5 sm:gap-3">
                    <x-logo-marque :taille="38" />
                    <div>
                        <div class="font-display text-lg font-extrabold leading-none tracking-[-0.3px] text-brand-dark">BookSpace</div>
                        <div class="mt-0.5 text-[11px] tracking-[0.5px] text-slate-500">Ouagadougou</div>
                    </div>
                </a>
                <nav class="hidden items-center gap-8 text-[14.5px] font-medium text-slate-600 lg:flex">
                    <a href="#espaces" class="hover:text-brand">Espaces disponibles</a>
                    <a href="#gerants" class="hover:text-brand">Pour les gérants</a>
                </nav>
                <div class="flex shrink-0 items-center gap-1.5 sm:gap-3">
                    <a href="/connexion" class="hidden rounded-xl px-4 py-2.5 text-[14.5px] font-semibold text-brand-dark hover:bg-brand-50 lg:block">Se connecter</a>
                    {{-- Petits écrans : libellé court, puis bouton masqué sous 360 px (il reste dans le menu ☰ et sous le titre). --}}
                    <a href="/inscription" class="hidden whitespace-nowrap rounded-xl bg-brand px-3.5 py-2.5 text-[13.5px] font-semibold text-white shadow-[0_8px_22px_rgba(252,78,0,0.3)] hover:bg-[#E54600] min-[360px]:block sm:px-5 sm:text-[14.5px]">
                        <span class="min-[420px]:hidden">S'inscrire</span><span class="hidden min-[420px]:inline">Créer un compte</span>
                    </a>
                    {{-- Mobile : mêmes entrées que l'en-tête ordinateur, dans un menu déroulant. --}}
                    <button type="button" @click="menu = !menu" :aria-expanded="menu" aria-label="Menu"
                            class="-mr-1.5 rounded-xl p-1.5 text-brand-dark hover:bg-brand-50 lg:hidden">
                        <span x-show="!menu"><x-icone nom="menu" taille="24" /></span>
                        <span x-show="menu" x-cloak><x-icone nom="fermer" taille="24" /></span>
                    </button>
                </div>
            </div>
            <div x-show="menu" x-cloak x-transition.opacity @click.outside="menu = false"
                 class="border-t border-brand-100/70 bg-[#FFF8F3] px-4 pb-5 pt-2 lg:hidden">
                <nav class="flex flex-col text-[16px] font-semibold text-ink">
                    <a href="#espaces" @click="menu = false" class="border-b border-brand-100/70 py-3.5">Espaces disponibles</a>
                    <a href="#gerants" @click="menu = false" class="border-b border-brand-100/70 py-3.5">Pour les gérants</a>
                </nav>
                <div class="mt-4 flex flex-col gap-2.5">
                    <a href="/connexion" class="rounded-2xl border-[1.5px] border-brand-dark/20 bg-white px-4 py-3.5 text-center text-[15.5px] font-bold text-brand-dark">Se connecter</a>
                    <a href="/inscription" class="rounded-2xl bg-brand px-4 py-3.5 text-center text-[15.5px] font-bold text-white">Créer un compte</a>
                </div>
            </div>
        </header>

        {{-- Présentation --}}
        {{-- Ordinateur : tient dans le premier écran (hauteur de fenêtre moins l'en-tête, tailles indexées sur la hauteur). --}}
        <section class="relative flex items-center overflow-hidden lg:h-[calc(100dvh-73px)] lg:min-h-[520px]">
            <div aria-hidden="true" class="pointer-events-none absolute -right-40 -top-40 h-[560px] w-[560px] rounded-full bg-brand/10 blur-3xl"></div>
            <div class="mx-auto grid w-full max-w-6xl items-center gap-9 px-4 pb-12 pt-6 sm:px-8 lg:grid-cols-[1.2fr_0.8fr] lg:gap-14 lg:py-[3vh]">
                <div>
                    <span class="inline-flex items-center gap-2 rounded-full bg-brand-50 px-3.5 py-1.5 text-[12.5px] sm:text-[13px] font-semibold text-brand-dark">
                        <span class="h-2 w-2 rounded-full bg-brand"></span>
                        Studios de répétition · Terrains de foot
                    </span>
                    <h1 class="mt-4 text-balance font-display text-[clamp(32px,8.5vw,44px)] lg:mt-[2.5vh] lg:text-[clamp(32px,min(4vw,7vh),58px)] font-extrabold leading-[1.08] tracking-[-1.2px] text-ink">
                        Réservez votre espace <span class="text-brand">en quelques secondes</span>
                    </h1>
                    <p class="mt-4 max-w-[540px] text-[15.5px] lg:mt-[2.5vh] lg:text-[clamp(15px,2.2vh,18px)] leading-[1.6] text-slate-600">
                        Trouvez un studio ou un terrain à Ouagadougou, choisissez votre créneau
                        et bloquez-le en payant l'acompte par Mobile Money.
                    </p>
                    <div class="mt-7 flex flex-col gap-3 sm:flex-row sm:items-center sm:gap-4 lg:mt-[4vh]">
                        <a href="/inscription" class="rounded-2xl bg-brand px-7 py-4 text-center text-[16px] font-bold text-white shadow-[0_14px_34px_rgba(252,78,0,0.35)] hover:bg-[#E54600]">
                            Réserver un espace
                        </a>
                        <a href="/inscription?role=gerant" class="rounded-2xl border-[1.5px] border-brand-dark/20 bg-white px-7 py-4 text-center text-[16px] font-bold text-brand-dark hover:border-brand-dark/40">
                            Publier mon espace
                        </a>
                    </div>
                    <ul class="mt-6 flex flex-col gap-2 text-[14px] sm:flex-row sm:flex-wrap sm:gap-x-7 lg:mt-[4vh] text-slate-600">
                        <li class="flex items-center gap-2"><span class="text-brand"><x-icone nom="coche" :taille="18" /></span>Orange Money, Moov Money</li>
                        <li class="flex items-center gap-2"><span class="text-brand"><x-icone nom="coche" :taille="18" /></span>Disponibilités en temps réel</li>
                        <li class="flex items-center gap-2"><span class="text-brand"><x-icone nom="coche" :taille="18" /></span>Zéro double réservation</li>
                    </ul>
                </div>

                {{-- Visuel : photos qui défilent + carte de confirmation --}}
                <div class="relative">
                    <div class="relative h-[360px] overflow-hidden rounded-[28px] sm:h-[440px] lg:h-[min(600px,calc(100dvh-73px-8vh))] lg:min-h-[440px] lg:rounded-[32px] bg-[#5A1500] shadow-[0_30px_80px_rgba(120,40,15,0.25)]">
                        @foreach ($vues as $idx => $vue)
                            <div class="absolute inset-0 bg-cover bg-center transition-[opacity,transform] duration-[1s,6s] ease-in-out"
                                 style="background-image: url('{{ $vue['img'] }}')"
                                 :class="i === {{ $idx }} ? 'opacity-100 scale-105' : 'opacity-0 scale-100'"></div>
                        @endforeach
                        <div class="absolute inset-0 bg-gradient-to-t from-[#3A0E00]/90 via-[#3A0E00]/10 to-transparent"></div>
                        <div class="absolute inset-x-0 bottom-0 p-6 lg:p-8">
                            <div class="grid">
                                @foreach ($vues as $idx => $vue)
                                    <p class="[grid-area:1/1] font-display text-[19px] font-bold lg:text-[22px] leading-snug text-white"
                                       x-show="i === {{ $idx }}" @if ($idx > 0) x-cloak @endif
                                       x-transition:enter="animate-fadeinup">{{ $vue['titre'] }}</p>
                                @endforeach
                            </div>
                            <div class="mt-4 flex gap-[7px]">
                                @foreach ($vues as $idx => $vue)
                                    <button type="button" aria-label="Vue {{ $idx + 1 }}" @click="i = {{ $idx }}"
                                            class="h-[5px] rounded-[3px] transition-all duration-400"
                                            :class="i === {{ $idx }} ? 'w-[26px] bg-brand' : 'w-2 bg-white/40'"></button>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div aria-hidden="true" class="absolute left-3 top-4 w-[230px] lg:-left-10 lg:top-[12%] lg:w-[250px] rounded-2xl bg-white p-4 shadow-[0_20px_50px_rgba(120,40,15,0.18)]">
                        <div class="flex items-center gap-3">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-green-100 text-green-600"><x-icone nom="coche" :taille="20" /></div>
                            <div>
                                <div class="text-[14px] font-bold text-ink">Créneau confirmé</div>
                                <div class="text-[12.5px] text-slate-500">Samedi · 18 h – 20 h</div>
                            </div>
                        </div>
                    </div>
                    <div aria-hidden="true" class="absolute right-3 top-[38%] rounded-2xl lg:-right-6 lg:bottom-[22%] lg:top-auto bg-white px-4 py-3 shadow-[0_20px_50px_rgba(120,40,15,0.18)]">
                        <div class="text-[12px] text-slate-500">Acompte payé</div>
                        <div class="font-display text-[18px] font-bold text-brand-dark">Mobile Money</div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Espaces disponibles --}}
        <section id="espaces" class="scroll-mt-20 bg-white py-14 lg:py-20">
            <div class="mx-auto max-w-6xl px-4 sm:px-8">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between sm:gap-6">
                    <div>
                        <h2 class="font-display text-[28px] font-extrabold tracking-[-0.6px] text-ink lg:text-[36px]">Espaces disponibles</h2>
                        <p class="mt-2 text-[15px] text-slate-600 lg:text-[16.5px]">
                            {{ $totalEspaces }} studio{{ $totalEspaces > 1 ? 's' : '' }} et terrain{{ $totalEspaces > 1 ? 's' : '' }} à réserver à Ouagadougou.
                        </p>
                    </div>
                    @if ($totalEspaces > $espaces->count())
                        <a href="/connexion" class="shrink-0 text-[15px] font-semibold text-brand hover:underline">Voir tous les espaces →</a>
                    @endif
                </div>

                @if ($espaces->isEmpty())
                    <x-vide titre="Aucun espace pour le moment" sous-titre="Les premiers studios et terrains arrivent bientôt." class="mt-10 rounded-3xl bg-[#FFF8F3]" />
                @else
                    <div class="mt-8 grid gap-4 sm:grid-cols-2 sm:gap-6 lg:mt-10 xl:grid-cols-3">
                        @foreach ($espaces as $espace)
                            {{-- Page publique de l'espace : infos, créneaux, réservation et paiement. --}}
                            <x-carte-espace :espace="$espace" class="mb-0 border border-brand-100/60 transition hover:-translate-y-0.5 hover:shadow-[0_14px_34px_rgba(120,40,15,0.12)]" />
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        {{-- Types d'espaces --}}
        <section class="py-14 lg:py-24">
            <div class="mx-auto max-w-6xl px-4 sm:px-8">
                <h2 class="font-display text-[28px] lg:text-[36px] font-extrabold tracking-[-0.6px] text-ink">Deux univers, une seule application</h2>
                <div class="mt-8 grid gap-4 sm:grid-cols-2 sm:gap-8 lg:mt-12">
                    @foreach ([
                        ['musique', 'Studios de répétition', 'Salles équipées pour répéter, enregistrer ou préparer un concert.', $vues[0]['img']],
                        ['football', 'Terrains de football', 'Terrains à réserver pour vos matchs entre amis ou vos entraînements.', $vues[1]['img']],
                    ] as [$icone, $titre, $texte, $img])
                        <a href="/inscription" class="group relative block aspect-[16/10] overflow-hidden rounded-[28px]">
                            <div class="absolute inset-0 bg-cover bg-center transition-transform duration-700 group-hover:scale-105" style="background-image: url('{{ $img }}')"></div>
                            <div class="absolute inset-0 bg-gradient-to-t from-[#3A0E00]/90 via-[#3A0E00]/20 to-transparent"></div>
                            <div class="absolute inset-x-0 bottom-0 p-6 text-white lg:p-8">
                                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-white/15 backdrop-blur"><x-icone :nom="$icone" :taille="22" /></div>
                                <h3 class="mt-3 font-display text-[22px] font-bold lg:mt-4 lg:text-[26px]">{{ $titre }}</h3>
                                <p class="mt-1 max-w-sm text-[15px] text-white/80">{{ $texte }}</p>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Gérants --}}
        <section id="gerants" class="scroll-mt-20 px-4 pb-14 sm:px-8 lg:pb-24">
            <div class="relative mx-auto flex max-w-6xl flex-col gap-7 overflow-hidden rounded-[28px] bg-brand-dark px-6 py-10 lg:flex-row lg:items-center lg:justify-between lg:gap-10 lg:rounded-[32px] lg:px-14 lg:py-14">
                <div aria-hidden="true" class="absolute -right-24 -top-24 h-80 w-80 rounded-full bg-brand/40 blur-3xl"></div>
                <div class="relative max-w-xl">
                    <h2 class="font-display text-[26px] font-extrabold leading-tight lg:text-[34px] tracking-[-0.5px] text-white">Vous gérez un studio ou un terrain ?</h2>
                    <p class="mt-4 text-[16.5px] leading-[1.6] text-white/80">
                        Publiez-le, recevez des réservations payées d'avance et suivez votre planning et vos revenus depuis un tableau de bord.
                    </p>
                </div>
                <a href="/inscription?role=gerant" class="relative shrink-0 rounded-2xl bg-gold px-8 py-4 text-center text-[16px] font-bold text-[#3A0E00] hover:bg-[#FFC81A]">
                    Publier mon espace
                </a>
            </div>
        </section>

        {{-- Pied de page --}}
        <footer class="border-t border-brand-100/70">
            <div class="mx-auto flex max-w-6xl flex-col gap-3 px-4 pb-[calc(24px+env(safe-area-inset-bottom))] pt-6 text-[13.5px] text-slate-500 sm:flex-row sm:items-center sm:justify-between sm:px-8 sm:py-8">
                <span>© {{ date('Y') }} BookSpace · Ouagadougou</span>
                <div class="flex gap-6">
                    <a href="/conditions" class="hover:text-brand">Conditions d'utilisation</a>
                    <a href="/confidentialite" class="hover:text-brand">Confidentialité</a>
                </div>
            </div>
        </footer>
    </div>
</x-layouts.base>
