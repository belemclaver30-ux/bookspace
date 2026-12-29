<div class="flex flex-col">
    <div class="hidden px-6 pt-4 lg:block"><x-retour href="/" /></div>

    <form wire:submit="connecter" class="px-6 pb-9 pt-5">
        <div class="mb-6">
            <h1 class="mb-1.5 hidden font-display lg:block text-[30px] font-bold tracking-[-0.5px] text-ink lg:text-[36px]">Connexion</h1>
            <p class="text-[15px] text-slate-600 max-lg:text-center">Retrouvez vos réservations et vos messages.</p>
        </div>

        @if ($espace = $this->espaceVise())
            <div class="mb-6 flex items-center gap-3 rounded-2xl border border-brand-100 bg-brand-50 p-3">
                <img src="{{ $espace->photos->first()?->url ?? \App\Models\Espace::PHOTO_PAR_DEFAUT }}" alt="" class="h-12 w-12 shrink-0 rounded-xl object-cover">
                <div class="min-w-0 text-[13px] leading-snug text-brand-dark">
                    Connectez-vous pour réserver
                    <div class="truncate font-bold">{{ $espace->nom }}</div>
                </div>
            </div>
        @endif

        <x-erreur />
        @if (session('erreur_google'))
            <x-erreur :message="session('erreur_google')" />
        @endif

        <x-champ-icone icone="telephone" libelle="Numéro de téléphone" type="tel" wire:model="telephone" placeholder="+226 70 00 00 00" autocomplete="tel" required autofocus />
        <x-champ-icone icone="cadenas" libelle="Mot de passe" type="password" wire:model="password" placeholder="••••••••" autocomplete="current-password" required />

        <div class="mb-6 flex flex-wrap max-lg:mt-4 max-lg:px-2 items-center justify-between gap-x-4 gap-y-2 text-[14px]">
            <label class="flex items-center gap-2 py-1 text-slate-600">
                <input type="checkbox" wire:model="souvenir" class="h-[18px] w-[18px] accent-brand"> Se souvenir de moi
            </label>
            <a href="/mot-de-passe-oublie" class="py-1 font-semibold text-brand-dark hover:underline">Mot de passe oublié ?</a>
        </div>

        <button type="submit" class="btn-primaire" wire:loading.attr="disabled">
            <span wire:loading.remove wire:target="connecter">Se connecter</span>
            <span wire:loading wire:target="connecter">Connexion…</span>
        </button>

        @if (\App\Services\GoogleService::visible())
            <div class="my-4 flex items-center gap-3 text-[13px] text-slate-500">
                <span class="h-px flex-1 bg-slate-200"></span>ou<span class="h-px flex-1 bg-slate-200"></span>
            </div>
            <x-bouton-google x-bind:href="'/auth/google' + ($wire.souvenir ? '' : '?souvenir=0')" />
        @endif

        <p class="mt-6 text-center text-[14px] text-slate-600">
            Pas encore de compte ? <a href="/inscription" class="font-semibold text-brand-dark underline underline-offset-4">Créer un compte</a>
        </p>
    </form>
</div>
