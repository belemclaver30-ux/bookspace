<div class="flex flex-col">
    <div class="hidden px-6 pt-4 lg:block"><x-retour href="/connexion" /></div>

    <div class="px-6 pb-9 pt-4">
        <div class="mb-6">
            <h1 class="mb-1.5 hidden font-display text-[30px] font-bold tracking-[-0.5px] text-ink lg:block lg:text-[36px]">Dernière étape</h1>
            <p class="text-[15px] leading-relaxed text-slate-600 max-lg:text-center">
                @if ($etape === 'code')
                    Un code à 6 chiffres vient d’être envoyé au <b class="whitespace-nowrap text-ink">{{ $telephone }}</b>.
                @else
                    Votre numéro sert à confirmer vos réservations. Déjà un compte ? Indiquez le même numéro, il sera relié à Google.
                @endif
            </p>
        </div>

        <x-erreur />

        @if ($etape === 'infos')
            <form wire:submit="envoyerCode" wire:key="infos">
                <x-champ-icone icone="utilisateur" libelle="Nom complet" wire:model="name" autocomplete="name" required />
                <x-champ-icone icone="telephone" libelle="Numéro de téléphone" type="tel" wire:model="telephone" placeholder="+226 70 00 00 00" autocomplete="tel" required autofocus />

                @include('livewire.auth._type-de-compte')

                <button type="submit" class="btn-primaire" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="envoyerCode">Recevoir un code par SMS</span>
                    <span wire:loading wire:target="envoyerCode">Envoi…</span>
                </button>
            </form>
        @else
            <form wire:submit="terminer" wire:key="code">
                <label class="mb-5 block">
                    <span class="etiquette">Code reçu par SMS</span>
                    <input type="text" wire:model="code" class="champ text-center text-2xl font-bold tracking-[0.5em]" inputmode="numeric"
                           autocomplete="one-time-code" maxlength="6" placeholder="••••••" required autofocus>
                </label>
                <button type="submit" class="btn-primaire" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="terminer">Valider et continuer</span>
                    <span wire:loading wire:target="terminer">Vérification…</span>
                </button>
            </form>
            <button type="button" wire:click="modifier" class="mt-5 block w-full py-2 text-center text-[14px] font-semibold text-slate-600">
                Pas reçu ? Vérifier le numéro ou renvoyer un code
            </button>
        @endif
    </div>
</div>
