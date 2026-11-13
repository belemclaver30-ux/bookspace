@props(['title' => null])
{{--
    Coque de l'application cliente — même navigation sur téléphone et ordinateur :
    - Bureau (≥ 900 px) : barre latérale fixe à gauche + contenu sur toute la largeur
      disponible (carte jusqu'à 1152 px) ; les pages disposent leur contenu en colonnes.
    - Mobile : la même barre latérale, en tiroir ouvert par le bouton ☰ (comme le back-office).
--}}
@php
    $user = auth()->user();
    $liens = [
        ['/app', 'accueil', 'Accueil', request()->is('app'), 0, null],
        ['/reservations', 'calendrier', 'Réservations', request()->is('reservations*'), 0, null],
        ['/messages', 'message', 'Messages', request()->is('messages*'), app(\App\Services\MessagerieService::class)->nonLus($user), 'messages'],
        ['/notifications', 'cloche', 'Notifications', request()->is('notifications'), $user->notifications()->whereNull('lu_at')->count(), 'notifications'],
        ['/profil', 'utilisateur', 'Profil', request()->is('profil*'), 0, null],
    ];
    $nonLus = collect($liens)->sum(fn ($l) => $l[4]);
@endphp
<x-layouts.base :title="$title">
    <div class="flex min-h-dvh bg-slate-50 min-[900px]:bg-slate-100" x-data="{ ouvert: false }"
         @keydown.escape.window="ouvert = false" @visite-menu.window="ouvert = $event.detail">
        {{-- Voile du tiroir mobile --}}
        <div x-cloak x-show="ouvert" x-transition.opacity @click="ouvert = false"
             class="fixed inset-0 z-40 bg-black/45 min-[900px]:hidden"></div>

        <aside class="fixed left-0 top-0 z-50 flex h-dvh w-[250px] shrink-0 -translate-x-full flex-col bg-brand-dark px-4 py-6 text-white transition-transform duration-200 min-[900px]:sticky min-[900px]:w-[230px] min-[900px]:translate-x-0"
               :class="ouvert && '!translate-x-0'">
            <div class="flex items-center justify-between px-2 pb-5">
                <a href="/app" class="flex items-center gap-2.5">
                    <x-logo-marque :taille="34" />
                    <span class="font-display text-[19px] font-extrabold">BookSpace</span>
                </a>
                <button type="button" @click="ouvert = false" aria-label="Fermer le menu" class="p-1 text-white/70 min-[900px]:hidden">
                    <x-icone nom="fermer" taille="22" />
                </button>
            </div>
            @foreach ($liens as [$url, $icone, $libelle, $actif, $pastille, $compteur])
                <a href="{{ $url }}" data-visite="nav-{{ trim($url, '/') }}" @class([
                    'mb-[3px] flex items-center gap-3 rounded-[10px] px-3.5 py-[11px] text-sm font-semibold',
                    'bg-brand text-white' => $actif,
                    'text-white/60 hover:text-white' => ! $actif,
                ]) @if ($actif) aria-current="page" @endif>
                    <x-icone :nom="$icone" taille="22" /><span class="flex-1">{{ $libelle }}</span>
                    <x-pastille :nombre="$pastille" :compteur="$compteur" />
                </a>
            @endforeach

            <div class="mt-auto border-t border-white/[0.08] px-2 pt-4">
                <div class="truncate text-[13px] font-semibold">{{ $user->name }}</div>
                <div class="mb-2.5 truncate text-[11px] text-white/45">{{ $user->telephone }}</div>
                <form method="POST" action="/deconnexion">
                    @csrf
                    <button class="w-full rounded-lg bg-white/[0.08] px-3 py-[9px] text-[13px] font-semibold text-white hover:bg-white/15">Déconnexion</button>
                </form>
            </div>
        </aside>

        <div class="flex min-h-dvh min-w-0 flex-1 flex-col min-[900px]:px-8 min-[900px]:py-8">
            {{-- Mobile : barre de marque avec le bouton du menu (non collante : les en-têtes des pages le sont). --}}
            <header class="flex h-[54px] items-center gap-3 bg-brand-dark px-4 text-white min-[900px]:hidden">
                <button type="button" @click="ouvert = true" aria-label="Ouvrir le menu" data-visite="menu" class="relative -ml-1 p-1">
                    <x-icone nom="menu" taille="24" />
                    @if ($nonLus > 0)
                        <span class="absolute right-0 top-0.5 h-2.5 w-2.5 rounded-full bg-red-500 ring-2 ring-brand-dark"></span>
                    @endif
                </button>
                <a href="/app" class="flex items-center gap-2">
                    <x-logo-marque :taille="28" class="shadow-none" />
                    <span class="font-display text-[17px] font-extrabold">BookSpace</span>
                </a>
            </header>

            <div class="flex flex-1 flex-col min-[900px]:mx-auto min-[900px]:w-full min-[900px]:max-w-6xl min-[900px]:overflow-clip min-[900px]:rounded-3xl min-[900px]:bg-slate-50 min-[900px]:shadow-[0_10px_40px_rgba(120,40,15,0.08)]">
                {{ $slot }}
            </div>
        </div>
    </div>

    @if (\App\Livewire\VisiteGuidee::aProposer($user))
        <livewire:visite-guidee />
    @endif
</x-layouts.base>
