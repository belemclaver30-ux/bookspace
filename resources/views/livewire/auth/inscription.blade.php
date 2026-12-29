<div class="flex flex-1 flex-col">
    <div class="hidden px-6 pt-4 lg:block"><x-retour href="/" /></div>

    <form wire:submit="inscrire" class="flex-1 px-6 pb-9 pt-4">
        <div class="mb-6">
            <h1 class="mb-1.5 hidden font-display lg:block text-[30px] font-bold tracking-[-0.5px] text-ink lg:text-[36px]">Créer un compte</h1>
            <p class="text-[15px] text-slate-600 max-lg:text-center">Un seul formulaire, une minute suffit.</p>
        </div>

        @if ($espace = $this->espaceVise())
            <div class="mb-6 flex items-center gap-3 rounded-2xl border border-brand-100 bg-brand-50 p-3">
                <img src="{{ $espace->photos->first()?->url ?? \App\Models\Espace::PHOTO_PAR_DEFAUT }}" alt="" class="h-12 w-12 shrink-0 rounded-xl object-cover">
                <div class="min-w-0 text-[13px] leading-snug text-brand-dark">
                    Créez votre compte client pour réserver
                    <div class="truncate font-bold">{{ $espace->nom }}</div>
                </div>
            </div>
        @endif

        <x-erreur />

        @if (\App\Services\GoogleService::visible())
            <x-bouton-google />
            <p class="my-3 text-center text-[14px] text-slate-500">ou</p>
        @endif

        <x-champ-icone icone="utilisateur" libelle="Nom complet" wire:model="name" placeholder="Konan Yao Marcel" autocomplete="name" required />

        <x-champ-icone icone="telephone" libelle="Numéro de téléphone" type="tel" wire:model="telephone" placeholder="+226 70 00 00 00" autocomplete="tel" required />

        <x-champ-icone icone="enveloppe" libelle="E-mail (facultatif)" type="email" wire:model="email" placeholder="email@exemple.com" autocomplete="email" />

        <x-champ-icone icone="cadenas" libelle="Mot de passe" type="password" wire:model="password" placeholder="Min. 8 caractères" autocomplete="new-password" minlength="8" required />

        @include('livewire.auth._type-de-compte')

        <button type="submit" class="btn-primaire" wire:loading.attr="disabled">
            <span wire:loading.remove wire:target="inscrire">Créer mon compte</span>
            <span wire:loading wire:target="inscrire">Création…</span>
        </button>

        <p class="mt-5 text-center text-[13px] text-slate-500">
            Déjà un compte ? <a href="/connexion" class="font-semibold text-brand">Se connecter</a>
        </p>
    </form>
</div>
