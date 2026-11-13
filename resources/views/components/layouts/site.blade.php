@props(['title' => null])
{{--
    Page publique en pleine largeur (page d'un espace) : en-tête du site, contenu
    jusqu'à 1152 px, pied de page. Même présentation sur téléphone et ordinateur.
--}}
@php
    $user = auth()->user();
    // Visiteur : après connexion ou inscription, retour sur cette page.
    $retour = '?retour=' . urlencode('/' . request()->path());
@endphp
<x-layouts.base :title="$title">
    <div class="flex min-h-dvh flex-col bg-[#FFF8F3]">
        <header class="sticky top-0 z-30 border-b border-brand-100/70 bg-[#FFF8F3]/90 backdrop-blur-md">
            <div class="mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 pb-3 pt-[max(12px,env(safe-area-inset-top))] sm:px-8 lg:py-4">
                <a href="{{ $user ? $user->accueil() : '/' }}" class="flex min-w-0 items-center gap-2.5 sm:gap-3">
                    <x-logo-marque :taille="38" />
                    <div>
                        <div class="font-display text-lg font-extrabold leading-none tracking-[-0.3px] text-brand-dark">BookSpace</div>
                        <div class="mt-0.5 text-[11px] tracking-[0.5px] text-slate-500">Ouagadougou</div>
                    </div>
                </a>
                <div class="flex shrink-0 items-center gap-1.5 sm:gap-3">
                    @if ($user)
                        <a href="{{ $user->accueil() }}" class="flex items-center gap-2 rounded-xl px-2 py-1.5 text-[14px] font-semibold text-brand-dark hover:bg-brand-50 sm:px-3">
                            <x-avatar :user="$user" taille="30" />
                            <span class="hidden sm:inline">Mon espace</span>
                        </a>
                    @else
                        <a href="/connexion{{ $retour }}" class="rounded-xl px-3 py-2.5 text-[14px] font-semibold text-brand-dark hover:bg-brand-50 sm:px-4 sm:text-[14.5px]">Se connecter</a>
                        <a href="/inscription{{ $retour }}" class="hidden whitespace-nowrap rounded-xl bg-brand px-4 py-2.5 text-[14px] font-semibold text-white shadow-[0_8px_22px_rgba(252,78,0,0.3)] hover:bg-[#E54600] min-[400px]:block sm:px-5 sm:text-[14.5px]">Créer un compte</a>
                    @endif
                </div>
            </div>
        </header>

        <main class="flex-1">{{ $slot }}</main>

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
