@php
    $galerie = $espace->photos->pluck('url')->all() ?: [\App\Models\Espace::PHOTO_PAR_DEFAUT];
    $salle = $espace->type === 'salle_repetition';
    $faits = $salle
        ? [['equipement', 'Capacité', $espace->capacite ? "{$espace->capacite} personnes" : '—'], ['musique', 'Insonorisé', $espace->isolation_phonique ? 'Oui' : 'Non']]
        : [['football', 'Pelouse', $espace->type_pelouse ?? '—'], ['etoile', 'Éclairage', $espace->eclairage ? 'Oui' : 'Non'], ['batiment', 'Dimensions', $espace->dimensions ?? '—']];
    $abonnement = $mode === 'abonnement';
    $pret = $creneau && (! $abonnement || $formule);
    $action = $abonnement ? 'sabonner' : 'reserver';
    $aPayer = $abonnement ? $acompteFormule : $acompte;
    $finCreneau = $creneau ? \Carbon\CarbonImmutable::parse($creneau)->addHours($duree)->format('H:i') : null;
    $initiales = ['D', 'L', 'M', 'M', 'J', 'V', 'S'];
    $avis = $espace->evaluations->take(6);
@endphp
<div x-data="{ photo: 0, galerie: @js($galerie) }">
    {{-- ─── Titre ─────────────────────────────────────────────────────────── --}}
    <div class="mx-auto max-w-6xl px-4 pt-5 sm:px-8 lg:pt-8">
        <div class="mb-4 flex items-center justify-between gap-3">
            <x-retour :href="auth()->user()?->accueil() ?? '/'" />
            @if ($peutReserver)
                <button type="button" wire:click="basculerFavori" aria-pressed="{{ $favori ? 'true' : 'false' }}"
                        class="flex items-center gap-2 rounded-xl border border-brand-100 bg-white px-3.5 py-2 text-[13.5px] font-semibold text-brand-dark hover:border-brand/40">
                    <span class="text-brand"><x-icone nom="coeur" taille="18" :plein="$favori" /></span>
                    {{ $favori ? 'Dans mes favoris' : 'Ajouter aux favoris' }}
                </button>
            @endif
        </div>

        <span @class(['inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-[12px] font-semibold text-white', 'bg-brand' => $salle, 'bg-brand-dark' => ! $salle])>
            <x-icone :nom="$salle ? 'musique' : 'football'" taille="14" />{{ libelle_type($espace->type) }}
        </span>
        <h1 class="mt-3 text-balance font-display text-[26px] font-extrabold leading-tight tracking-[-0.5px] text-ink lg:text-[38px]">{{ $espace->nom }}</h1>
        <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-[14px] text-slate-600">
            <span class="flex items-center gap-1">
                <x-icone nom="etoile" taille="15" plein class="text-gold" />
                <span class="font-bold text-ink">{{ number_format((float) $espace->note_moyenne, 1, ',', '') }}</span>
                <a href="#avis" class="underline decoration-slate-300 underline-offset-2">{{ $espace->nb_avis }} avis</a>
            </span>
            <span class="text-slate-300">·</span>
            <span class="flex items-center gap-1"><x-icone nom="lieu" taille="15" />{{ $espace->adresse }}, {{ $espace->ville }}</span>
            @if ($espace->gerant?->estValide())
                <span class="text-slate-300">·</span>
                <span class="flex items-center gap-1 font-semibold text-green-700"><x-icone nom="bouclier" taille="15" />Gérant vérifié</span>
            @endif
        </div>
    </div>

    {{-- ─── Photos ────────────────────────────────────────────────────────── --}}
    <div class="mx-auto mt-5 max-w-6xl sm:px-8 lg:mt-7">
        <div class="flex flex-col gap-2 lg:h-[460px] lg:flex-row">
            <div class="relative h-64 overflow-hidden bg-slate-200 sm:h-96 sm:rounded-3xl lg:h-full lg:flex-1">
                <img :src="galerie[photo]" src="{{ $galerie[0] }}" alt="{{ $espace->nom }}" class="h-full w-full object-cover">
                @if ($immersif)
                    <button type="button" @click="$dispatch('ouvrir-vue-immersive')"
                            class="absolute bottom-4 left-4 flex items-center gap-1.5 rounded-full bg-black/65 px-4 py-2.5 text-[13px] font-bold text-white shadow-carte backdrop-blur-sm">
                        <x-icone nom="rotation" taille="16" />
                        {{ $immersif['type'] === 'panorama' ? 'Vue 360°' : 'Visiter · 4 angles' }}
                    </button>
                @endif
                @if (count($galerie) > 1)
                    <span class="absolute bottom-4 right-4 rounded-full bg-black/55 px-3 py-1 text-[12px] font-semibold text-white"
                          x-text="(photo + 1) + ' / ' + galerie.length"></span>
                @endif
            </div>
            @if (count($galerie) > 1)
                <div class="flex gap-2 overflow-x-auto px-4 sm:px-0 lg:grid lg:w-[42%] lg:grid-cols-2 lg:grid-rows-2 lg:overflow-visible">
                    @foreach (array_slice($galerie, 0, 4) as $i => $url)
                        <button type="button" @click="photo = {{ $i }}" aria-label="Photo {{ $i + 1 }}"
                                class="relative h-16 w-24 shrink-0 overflow-hidden rounded-xl ring-offset-2 lg:h-full lg:w-full lg:rounded-2xl"
                                :class="photo === {{ $i }} && 'ring-2 ring-brand'">
                            <img src="{{ $url }}" alt="" loading="lazy" class="h-full w-full object-cover transition hover:scale-105">
                            @if ($i === 3 && count($galerie) > 4)
                                <span class="absolute inset-0 flex items-center justify-center bg-black/50 text-sm font-bold text-white">+{{ count($galerie) - 4 }}</span>
                            @endif
                        </button>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- ─── Informations + réservation ───────────────────────────────────── --}}
    <div class="mx-auto max-w-6xl px-4 pb-28 pt-8 sm:px-8 lg:grid lg:grid-cols-[minmax(0,1fr)_380px] lg:items-start lg:gap-12 lg:pb-16">
        <div class="min-w-0">
            {{-- Caractéristiques --}}
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                @foreach ($faits as [$icone, $libelle, $valeur])
                    <div class="flex items-center gap-3 rounded-2xl bg-white p-4 shadow-carte">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand"><x-icone :nom="$icone" taille="20" /></span>
                        <div class="min-w-0">
                            <div class="text-[12px] text-slate-500">{{ $libelle }}</div>
                            <div class="text-[14.5px] font-bold leading-snug text-ink">{{ $valeur }}</div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- À propos --}}
            <section class="mt-10">
                <h2 class="font-display text-[21px] font-bold text-ink">À propos de cet espace</h2>
                <p class="mt-3 whitespace-pre-line text-[15px] leading-[1.75] text-slate-600">{{ $espace->description ?: 'Aucune description fournie.' }}</p>
            </section>

            {{-- Équipements --}}
            <section class="mt-10">
                <h2 class="font-display text-[21px] font-bold text-ink">Équipements</h2>
                <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3">
                    @forelse ($espace->equipements ?? [] as $equipement)
                        <div class="flex items-center gap-2.5 rounded-xl border border-slate-100 bg-white p-3">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-dark"><x-icone nom="coche" taille="16" /></span>
                            <span class="text-[13.5px] font-medium text-slate-700">{{ $equipement }}</span>
                        </div>
                    @empty
                        <div class="text-[14px] text-slate-400">Non renseigné.</div>
                    @endforelse
                </div>
            </section>

            {{-- Localisation --}}
            <section class="mt-10">
                <h2 class="font-display text-[21px] font-bold text-ink">Localisation</h2>
                <p class="mt-1 text-[14px] text-slate-500">{{ $espace->adresse }}, {{ $espace->ville }}</p>
                @if ($espace->latitude !== null && $espace->longitude !== null)
                    <div class="mt-4" x-data="carteItineraire({ lat: {{ $espace->latitude }}, lng: {{ $espace->longitude }} })">
                        <div wire:ignore x-ref="carte" class="z-0 h-[260px] w-full overflow-hidden rounded-2xl bg-[#E8EEF3] lg:h-[340px]"></div>

                        <div x-cloak x-show="route" class="mt-3 flex items-center justify-center gap-4 rounded-xl bg-brand-50 px-3.5 py-2.5 text-sm font-bold text-brand-dark">
                            <span>🚗 <span x-text="route?.distance"></span></span>
                            <span class="text-[#CBB8AC]">·</span>
                            <span>⏱ <span x-text="route?.duree"></span></span>
                        </div>
                        <div x-cloak x-show="erreur" x-text="erreur" role="alert"
                             class="mt-3 rounded-xl bg-red-50 px-3.5 py-2.5 text-[13px] font-medium text-red-600"></div>

                        <div class="mt-3 flex flex-col gap-2.5 sm:flex-row">
                            <button type="button" @click="calculer()" :disabled="occupe"
                                    class="flex-1 rounded-xl bg-brand-dark p-3 text-[14px] font-bold text-white disabled:bg-slate-100 disabled:text-slate-400"
                                    x-text="occupe ? 'Calcul…' : (route ? 'Recalculer' : 'Calculer l\'itinéraire depuis ma position')">Calculer l'itinéraire</button>
                            <a :href="lienNavigation" target="_blank" rel="noopener noreferrer"
                               class="flex-1 rounded-xl border-[1.5px] border-brand-dark/20 bg-white p-3 text-center text-[14px] font-bold text-brand-dark">
                                Ouvrir dans Maps
                            </a>
                        </div>
                    </div>
                @else
                    <p class="mt-2 text-[14px] text-slate-400">Position sur la carte non renseignée par le gérant.</p>
                @endif
            </section>

            {{-- Avis --}}
            <section id="avis" class="mt-10 scroll-mt-24">
                <h2 class="flex items-center gap-2 font-display text-[21px] font-bold text-ink">
                    <x-icone nom="etoile" taille="20" plein class="text-gold" />
                    {{ number_format((float) $espace->note_moyenne, 1, ',', '') }} · {{ $espace->nb_avis }} avis
                </h2>
                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    @forelse ($avis as $a)
                        <div class="rounded-2xl bg-white p-4 shadow-carte">
                            <div class="mb-1.5 flex items-center justify-between gap-3">
                                <span class="text-[14px] font-semibold text-brand-dark">{{ $a->client?->name ?? 'Client' }}</span>
                                <span class="flex gap-0.5 text-gold" aria-label="{{ $a->note }} sur 5">
                                    @for ($n = 1; $n <= 5; $n++)
                                        <x-icone nom="etoile" taille="13" :plein="$n <= $a->note" />
                                    @endfor
                                </span>
                            </div>
                            <p class="text-[13.5px] leading-relaxed text-slate-600">{{ $a->commentaire ?: 'Note sans commentaire.' }}</p>
                        </div>
                    @empty
                        <div class="text-[14px] text-slate-400">Pas encore d'avis sur cet espace.</div>
                    @endforelse
                </div>
            </section>

            {{-- Choisir un créneau --}}
            <section id="reserver" class="mt-12 scroll-mt-24 rounded-3xl bg-white p-5 shadow-carte-lg sm:p-7">
                <h2 class="font-display text-[22px] font-bold text-ink">Choisir votre créneau</h2>
                <p class="mt-1 text-[14px] text-slate-500">Les créneaux affichés sont libres en ce moment.</p>

                @if ($abonnementDisponible)
                    <div class="mt-5 flex gap-2 rounded-xl bg-slate-100 p-1">
                        @foreach (['ponctuelle' => 'Séance unique', 'abonnement' => 'Abonnement'] as $valeur => $libelle)
                            <button type="button" wire:click="choisirMode('{{ $valeur }}')" aria-pressed="{{ $mode === $valeur ? 'true' : 'false' }}"
                                    @class(['flex-1 rounded-[10px] py-2.5 text-[14px] font-semibold', 'bg-white text-brand shadow-carte' => $mode === $valeur, 'text-slate-500' => $mode !== $valeur])>
                                {{ $libelle }}
                            </button>
                        @endforeach
                    </div>
                @endif

                @if ($abonnement)
                    <div class="titre-section mb-2.5 mt-6">Formule</div>
                    <div class="grid gap-2 sm:grid-cols-2">
                        @foreach ($formules as $f)
                            <button type="button" wire:click="choisirFormule({{ $f->id }})" wire:key="formule-{{ $f->id }}"
                                    aria-pressed="{{ $formuleId === $f->id ? 'true' : 'false' }}" @class([
                                'flex items-center justify-between rounded-xl p-3.5 text-left',
                                'border-2 border-brand bg-brand-50' => $formuleId === $f->id,
                                'border-[1.5px] border-slate-200 bg-white' => $formuleId !== $f->id,
                            ])>
                                <span class="text-[14px] font-semibold text-brand-dark">{{ $f->nombre_seances }} séances</span>
                                <span class="text-[14px] font-bold text-brand">{{ fcfa($f->prix) }}</span>
                            </button>
                        @endforeach
                    </div>
                    <p class="mt-2 text-[12.5px] text-slate-400">Une séance par semaine, à partir de la première date choisie ci-dessous.</p>
                @endif

                <div class="titre-section mb-2.5 mt-6">Date {{ $abonnement ? 'de la première séance' : '' }}</div>
                <div class="flex gap-2 overflow-x-auto pb-2">
                    @foreach ($jours as $j)
                        @php $actif = $j->toDateString() === $date; @endphp
                        <button type="button" wire:click="choisirDate('{{ $j->toDateString() }}')" wire:key="jour-{{ $j->toDateString() }}"
                                aria-pressed="{{ $actif ? 'true' : 'false' }}" aria-label="{{ date_longue($j) }}"
                                @class(['min-w-[54px] shrink-0 rounded-[14px] border px-1 py-2.5', 'border-brand-dark bg-brand-dark' => $actif, 'border-slate-200 bg-white hover:border-brand/40' => ! $actif])>
                            <div @class(['mb-1 text-[11px] font-medium', 'text-white/60' => $actif, 'text-slate-400' => ! $actif])>{{ $initiales[$j->dayOfWeek] }}</div>
                            <div @class(['text-[16px] font-bold', 'text-white' => $actif, 'text-slate-700' => ! $actif])>{{ $j->day }}</div>
                        </button>
                    @endforeach
                </div>

                <div class="titre-section mb-2.5 mt-5">Durée</div>
                <div class="flex gap-2">
                    @foreach ($durees as $h)
                        <button type="button" wire:click="choisirDuree({{ $h }})" aria-pressed="{{ $duree === $h ? 'true' : 'false' }}" @class([
                            'flex-1 rounded-xl p-3 text-[14px] font-semibold',
                            'border-2 border-brand bg-brand-50 text-brand' => $duree === $h,
                            'border-[1.5px] border-slate-200 bg-white text-slate-500' => $duree !== $h,
                        ])>{{ $h }} h</button>
                    @endforeach
                </div>

                <div class="titre-section mb-2.5 mt-5">Heure de début</div>
                <div class="grid grid-cols-3 gap-2 sm:grid-cols-5 xl:grid-cols-6" wire:loading.class="opacity-50" wire:target="choisirDate, choisirDuree">
                    @forelse ($creneaux as $c)
                        <button type="button" wire:click="choisirCreneau('{{ $c['heure'] }}')" wire:key="creneau-{{ $c['heure'] }}"
                                @disabled(! $c['disponible']) aria-pressed="{{ $creneau === $c['heure'] ? 'true' : 'false' }}" @class([
                            'rounded-xl px-1 py-3 text-[14px] font-semibold',
                            'bg-slate-100 text-slate-300 line-through' => ! $c['disponible'],
                            'bg-brand text-white shadow-carte' => $c['disponible'] && $creneau === $c['heure'],
                            'border border-slate-200 bg-white text-slate-700 hover:border-brand/40' => $c['disponible'] && $creneau !== $c['heure'],
                        ])>{{ $c['heure'] }}</button>
                    @empty
                        <div class="col-span-full rounded-xl bg-slate-50 p-4 text-[14px] text-slate-500">Fermé ce jour-là : choisissez une autre date.</div>
                    @endforelse
                </div>

                @unless ($etapePaiement)
                    <x-erreur class="mb-0 mt-5" />
                @endunless
            </section>
        </div>

        {{-- Encart de réservation (ordinateur : collé à droite) --}}
        <aside class="hidden lg:sticky lg:top-24 lg:block">
            <div class="rounded-3xl border border-slate-100 bg-white p-6 shadow-[0_20px_50px_rgba(120,40,15,0.10)]">
                <div class="flex items-baseline gap-1.5">
                    <span class="font-display text-[28px] font-extrabold text-ink">{{ nombre($espace->tarif_horaire) }}</span>
                    <span class="text-[14px] text-slate-500">FCFA / heure</span>
                </div>

                <div class="mt-5 rounded-2xl border border-slate-200">
                    <a href="#reserver" class="grid grid-cols-2 divide-x divide-slate-200 border-b border-slate-200">
                        <span class="p-3">
                            <span class="block text-[11px] font-bold uppercase tracking-[0.4px] text-slate-500">Date</span>
                            <span class="text-[14px] font-semibold text-ink">{{ $jour->translatedFormat('D j M') }}</span>
                        </span>
                        <span class="p-3">
                            <span class="block text-[11px] font-bold uppercase tracking-[0.4px] text-slate-500">Horaire</span>
                            <span @class(['text-[14px] font-semibold', 'text-ink' => $creneau, 'text-slate-400' => ! $creneau])>{{ $creneau ? "{$creneau} – {$finCreneau}" : 'À choisir' }}</span>
                        </span>
                    </a>
                    <div class="p-3">
                        <span class="block text-[11px] font-bold uppercase tracking-[0.4px] text-slate-500">{{ $abonnement ? 'Formule' : 'Durée' }}</span>
                        <span class="text-[14px] font-semibold text-ink">
                            {{ $abonnement ? ($formule ? "{$formule->nombre_seances} séances · {$duree} h" : 'À choisir') : $duree . ' heure' . ($duree > 1 ? 's' : '') }}
                        </span>
                    </div>
                </div>

                <div class="mt-4">
                    @if ($abonnement)
                        <x-ligne libelle="Prix du pack" :valeur="$formule ? fcfa($formule->prix) : '—'" />
                    @else
                        <x-ligne :libelle="nombre($espace->tarif_horaire) . ' FCFA × ' . $duree . ' h'" :valeur="fcfa($prixTotal)" />
                    @endif
                    <x-ligne :libelle="'Acompte à payer (' . heures_lisibles($tauxAcompte) . ' %)'" :valeur="fcfa($aPayer)" />
                </div>

                <div class="mt-5">
                    @include('livewire.client.partials.bouton-reserver')
                </div>
                <p class="mt-3 text-center text-[12.5px] text-slate-500">Vous ne payez que l'acompte maintenant, le reste sur place.</p>
            </div>
        </aside>
    </div>

    {{-- Téléphone : barre de réservation collée en bas --}}
    <div class="fixed inset-x-0 bottom-0 z-20 border-t border-slate-100 bg-white px-4 pb-[calc(12px+env(safe-area-inset-bottom))] pt-3 shadow-[0_-8px_24px_rgba(120,40,15,0.08)] lg:hidden">
        <div class="mx-auto flex max-w-6xl items-center gap-4">
            <div class="min-w-0 flex-1">
                @if ($creneau)
                    <div class="truncate text-[13px] font-semibold text-ink">{{ $jour->translatedFormat('D j M') }} · {{ $creneau }} – {{ $finCreneau }}</div>
                    <div class="text-[12.5px] text-slate-500">Acompte <span class="font-bold text-brand">{{ fcfa($aPayer) }}</span></div>
                @else
                    <div class="text-[16px] font-bold text-ink">{{ nombre($espace->tarif_horaire) }} <span class="text-[12.5px] font-medium text-slate-500">FCFA / heure</span></div>
                    <div class="text-[12.5px] text-slate-500">Choisissez un créneau</div>
                @endif
            </div>
            <div class="w-[52%] max-w-[260px]">
                @include('livewire.client.partials.bouton-reserver')
            </div>
        </div>
    </div>

    {{-- ─── Fenêtre de paiement ───────────────────────────────────────────── --}}
    @if (in_array($etapePaiement, ['identite', 'code'], true) || ($etapePaiement && $reservation))
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-black/55 sm:items-center sm:p-4" role="dialog" aria-modal="true"
             aria-labelledby="titre-paiement" @if ($etapePaiement === 'attente') wire:poll.3s="sonder" @endif
             @keydown.escape.window="$wire.fermerPaiement()">
            <div class="max-h-[92dvh] w-full max-w-md animate-fadeinup overflow-y-auto rounded-t-3xl bg-white p-6 pb-[calc(24px+env(safe-area-inset-bottom))] sm:rounded-3xl">
                @if ($etapePaiement === 'identite')
                    {{-- Visiteur sans compte : coordonnées, puis code SMS. --}}
                    <div class="mb-5 flex items-start justify-between gap-3">
                        <div>
                            <h2 id="titre-paiement" class="font-display text-[21px] font-bold text-brand-dark">Vos coordonnées</h2>
                            <p class="mt-0.5 text-[13px] text-slate-500">Pour envoyer votre réservation, pas besoin de compte.</p>
                        </div>
                        <button type="button" wire:click="fermerPaiement" aria-label="Fermer" class="-mr-1 -mt-1 rounded-lg p-1.5 text-slate-400 hover:bg-slate-100">
                            <x-icone nom="fermer" taille="22" />
                        </button>
                    </div>

                    <div class="mb-5 rounded-2xl bg-slate-50 p-4">
                        <x-ligne libelle="Espace" :valeur="$espace->nom" />
                        <x-ligne libelle="Date" :valeur="date_longue($jour)" />
                        <x-ligne libelle="Horaire" :valeur="$creneau ? $creneau . ' – ' . $finCreneau : '—'" />
                        <x-ligne libelle="Acompte à payer" :valeur="fcfa($aPayer)" />
                    </div>

                    <form wire:submit="envoyerCode">
                        <x-erreur />
                        <label class="mb-4 block">
                            <span class="etiquette">NOM COMPLET</span>
                            <input type="text" wire:model="invNom" class="champ" placeholder="Ex. Awa Ouédraogo" autocomplete="name" required>
                        </label>
                        <label class="mb-4 block">
                            <span class="etiquette">NUMÉRO DE TÉLÉPHONE</span>
                            <input type="tel" wire:model="invTelephone" class="champ" placeholder="+226 70 00 00 00" autocomplete="tel" required>
                            <span class="mt-1.5 block text-[12px] text-slate-500">Vous recevrez un code par SMS pour confirmer ce numéro.</span>
                        </label>
                        <label class="mb-5 flex items-start gap-2.5 text-[13px] leading-snug text-slate-600">
                            <input type="checkbox" wire:model="invAccepte" class="mt-0.5 h-4 w-4 shrink-0 accent-brand">
                            <span>J'accepte les <a href="/conditions" class="font-semibold text-brand underline">conditions d'utilisation</a>
                                et la <a href="/confidentialite" class="font-semibold text-brand underline">politique de confidentialité</a>.</span>
                        </label>
                        <button type="submit" class="btn-primaire" wire:loading.attr="disabled" wire:target="envoyerCode">
                            <span wire:loading.remove wire:target="envoyerCode">Recevoir le code par SMS</span>
                            <span wire:loading wire:target="envoyerCode">Envoi…</span>
                        </button>
                    </form>
                    <p class="mt-4 text-center text-[13px] text-slate-500">
                        Déjà un compte ? <button type="button" wire:click="seConnecter" class="font-semibold text-brand">Se connecter</button>
                    </p>
                @elseif ($etapePaiement === 'code')
                    <div class="mb-5 flex items-start justify-between gap-3">
                        <div>
                            <h2 id="titre-paiement" class="font-display text-[21px] font-bold text-brand-dark">Code reçu par SMS</h2>
                            <p class="mt-0.5 text-[13px] text-slate-500">Saisissez le code à 6 chiffres envoyé au <span class="font-semibold text-ink">{{ $invTelephone }}</span>.</p>
                        </div>
                        <button type="button" wire:click="fermerPaiement" aria-label="Fermer" class="-mr-1 -mt-1 rounded-lg p-1.5 text-slate-400 hover:bg-slate-100">
                            <x-icone nom="fermer" taille="22" />
                        </button>
                    </div>
                    <form wire:submit="validerCode">
                        <x-erreur />
                        <label class="mb-5 block">
                            <span class="etiquette">CODE</span>
                            <input type="text" wire:model="invCode" inputmode="numeric" autocomplete="one-time-code" maxlength="6"
                                   class="champ text-center text-[22px] font-bold tracking-[0.5em]" placeholder="••••••" required autofocus>
                        </label>
                        <button type="submit" class="btn-primaire" wire:loading.attr="disabled" wire:target="validerCode">
                            <span wire:loading.remove wire:target="validerCode">Confirmer et passer au paiement</span>
                            <span wire:loading wire:target="validerCode">Vérification…</span>
                        </button>
                    </form>
                    <div class="mt-4 flex justify-between text-[13px]">
                        <button type="button" wire:click="$set('etapePaiement', 'identite')" class="font-semibold text-slate-500">← Modifier le numéro</button>
                        <button type="button" wire:click="envoyerCode" class="font-semibold text-brand">Renvoyer le code</button>
                    </div>
                @elseif ($etapePaiement === 'payee')
                    <div class="text-center">
                        <div class="mx-auto mb-5 flex h-20 w-20 items-center justify-center rounded-full bg-green-600 text-white shadow-[0_12px_40px_rgba(22,163,74,0.4)]">
                            <x-icone nom="coche" taille="30" />
                        </div>
                        <h2 id="titre-paiement" class="font-display text-[24px] font-extrabold text-brand-dark">Réservation envoyée et confirmée !</h2>
                        <p class="mt-1.5 text-[14px] text-slate-500">Acompte reçu. Le gérant a été prévenu et vous recevez une confirmation par SMS.</p>
                    </div>
                    <div class="mt-6 rounded-2xl bg-slate-50 p-4">
                        <x-ligne libelle="Référence" :valeur="$reservation->reference" />
                        <x-ligne libelle="Date" :valeur="date_longue($reservation->date_debut)" />
                        <x-ligne libelle="Horaire" :valeur="plage_horaire($reservation->date_debut, $reservation->date_fin)" />
                        <x-ligne libelle="Acompte payé" :valeur="fcfa($reservation->montant_acompte)" />
                        <x-ligne libelle="Reste à régler sur place" :valeur="fcfa($reservation->prix_total - $reservation->montant_acompte)" />
                    </div>
                    @if ($provisoire)
                        {{-- Réservation faite sans compte : on propose d'en créer un pour la suivre. --}}
                        <form wire:submit="creerCompte" class="mt-6 rounded-2xl border-2 border-brand/30 bg-brand-50/60 p-4">
                            <div class="font-display text-[16px] font-bold text-brand-dark">Créez votre compte pour suivre votre réservation</div>
                            <p class="mt-1 text-[13px] leading-relaxed text-slate-600">
                                Votre compte est prêt avec le numéro {{ auth()->user()->telephone }}. Choisissez un mot de passe pour retrouver
                                votre réservation, écrire au gérant et recevoir vos rappels.
                            </p>
                            <x-erreur class="mb-0 mt-3" />
                            <label class="mt-3 block">
                                <span class="sr-only">Mot de passe</span>
                                <input type="password" wire:model="motDePasse" class="champ" placeholder="Mot de passe (8 caractères minimum)" autocomplete="new-password" required>
                            </label>
                            <button type="submit" class="btn-primaire mt-3" wire:loading.attr="disabled" wire:target="creerCompte">Créer mon compte</button>
                        </form>
                        <button type="button" wire:click="fermerPaiement" class="mt-3 w-full py-2 text-center text-[13.5px] font-semibold text-slate-500">Plus tard</button>
                    @else
                        @if ($compteCree)
                            <div class="mt-5 flex items-center gap-2.5 rounded-xl bg-green-50 px-4 py-3 text-[13.5px] font-semibold text-green-700" role="status">
                                <x-icone nom="coche" taille="18" />Compte créé : vous pouvez suivre votre réservation.
                            </div>
                        @endif
                        <div class="mt-6 flex flex-col gap-2.5">
                            <a href="/reservations/{{ $reservation->id }}" class="btn-primaire">Voir ma réservation</a>
                            <button type="button" wire:click="fermerPaiement" class="btn-contour">Fermer</button>
                        </div>
                    @endif
                @elseif ($etapePaiement === 'attente')
                    <div class="py-6 text-center">
                        <div class="mx-auto mb-5 h-14 w-14 animate-spin rounded-full border-4 border-brand-100 border-t-brand"></div>
                        <h2 id="titre-paiement" class="font-display text-[20px] font-bold text-brand-dark">Validez le paiement sur votre téléphone</h2>
                        <p class="mt-2 text-[14px] text-slate-500">
                            Confirmez le retrait de <span class="font-bold text-ink">{{ fcfa($reservation->montant_acompte) }}</span> avec votre code Mobile Money.
                            Cette fenêtre se met à jour toute seule.
                        </p>
                    </div>
                    <button type="button" wire:click="fermerPaiement" class="btn-contour">Fermer, je paierai plus tard</button>
                @else
                    <div class="mb-5 flex items-start justify-between gap-3">
                        <div>
                            <h2 id="titre-paiement" class="font-display text-[21px] font-bold text-brand-dark">Paiement de l'acompte</h2>
                            <p class="mt-0.5 text-[13px] text-slate-500">Dernière étape pour confirmer votre réservation</p>
                        </div>
                        <button type="button" wire:click="fermerPaiement" aria-label="Fermer" class="-mr-1 -mt-1 rounded-lg p-1.5 text-slate-400 hover:bg-slate-100">
                            <x-icone nom="fermer" taille="22" />
                        </button>
                    </div>

                    <div class="rounded-2xl bg-brand-dark p-5 text-center">
                        <div class="text-[12px] font-medium text-white/55">Montant à payer</div>
                        <div class="mt-1 font-display text-[32px] font-extrabold text-white">{{ fcfa($reservation->montant_acompte) }}</div>
                        <div class="mt-0.5 text-[12px] text-white/50">Acompte {{ heures_lisibles($reservation->taux_acompte) }} % · {{ $espace->nom }}</div>
                    </div>

                    <div class="mt-4 rounded-2xl bg-slate-50 p-4">
                        <x-ligne libelle="Date" :valeur="date_longue($reservation->date_debut)" />
                        <x-ligne libelle="Horaire" :valeur="plage_horaire($reservation->date_debut, $reservation->date_fin)" />
                        <x-ligne libelle="Prix total" :valeur="fcfa($reservation->prix_total)" />
                        <x-ligne libelle="Reste à régler sur place" :valeur="fcfa($reservation->prix_total - $reservation->montant_acompte)" />
                    </div>

                    {{-- Moyen de paiement : agrégateur Mobile Money (driver choisi par MOMO_DRIVER). --}}
                    <div class="titre-section mb-2.5 mt-5">Moyen de paiement</div>
                    <div class="flex items-center gap-3.5 rounded-2xl border-2 border-brand bg-brand-50/60 p-4">
                        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand text-[15px] font-black text-white">MM</div>
                        <div class="flex-1">
                            <div class="text-[14px] font-bold text-brand-dark">Mobile Money</div>
                            <div class="text-[12.5px] text-slate-500">Orange Money, Moov Money, Telecel Money…</div>
                        </div>
                        <span class="text-brand"><x-icone nom="coche" taille="20" /></span>
                    </div>

                    <x-erreur class="mb-0 mt-4" />

                    <button type="button" class="btn-primaire mt-5" wire:click="payer" wire:loading.attr="disabled" wire:target="payer">
                        <span wire:loading.remove wire:target="payer">Payer {{ fcfa($reservation->montant_acompte) }}</span>
                        <span wire:loading wire:target="payer">Paiement en cours…</span>
                    </button>
                    <p class="mt-3 text-center text-[12px] leading-relaxed text-slate-500">
                        Votre créneau est bloqué {{ config('bookspace.reservation_expiration_minutes') }} minutes le temps du paiement.
                        Sans paiement, il est libéré automatiquement.
                    </p>
                @endif
            </div>
        </div>
    @endif

    @if ($immersif)
        <x-vue-immersive :donnees="$immersif" :titre="$espace->nom" />
    @endif
</div>
