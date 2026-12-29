{{-- Fin des formulaires d'inscription (classique et Google) : client ou gérant, puis conditions. --}}
        <fieldset class="mb-2 max-lg:mt-4 lg:mb-4">
            <legend class="etiquette max-lg:pl-6">Vous êtes…</legend>
            <div class="grid grid-cols-2 gap-1 lg:gap-2.5">
                @foreach (['client' => ['Client', 'Je réserve des espaces'], 'gerant' => ['Gérant', 'Je propose mes espaces']] as $valeur => [$libelle, $aide])
                    <label class="cursor-pointer rounded-xl border-[1.5px] border-slate-200 bg-white p-3 text-center text-slate-500 has-checked:border-brand has-checked:bg-brand-50 has-checked:text-brand has-focus-visible:ring-2 has-focus-visible:ring-brand max-lg:rounded-none max-lg:border-2 max-lg:border-transparent max-lg:bg-[#F4F1EF] max-lg:text-slate-600 max-lg:first:rounded-l-full max-lg:last:rounded-r-full">
                        <input type="radio" name="role" value="{{ $valeur }}" wire:model.live="role" class="sr-only" required>
                        <span class="block text-sm font-semibold">{{ $libelle }}</span>
                        <span class="block text-xs">{{ $aide }}</span>
                    </label>
                @endforeach
            </div>
        </fieldset>

        @if ($role === 'gerant')
            <div wire:key="raison-sociale">
                <x-champ-icone icone="batiment" libelle="Nom de votre établissement" wire:model="raison_sociale" placeholder="Studio Harmonie" autocomplete="organization" required />
            </div>
        @endif

        <label class="mb-5 mt-4 flex max-lg:px-2 lg:mt-2 items-start gap-2">
            <input type="checkbox" wire:model="accepte" class="h-[18px] w-[18px] shrink-0 accent-brand">
            <span class="text-xs leading-normal text-slate-500">
                J'accepte les <a href="/conditions" class="font-semibold text-brand underline">Conditions d'utilisation</a>
                et la <a href="/confidentialite" class="font-semibold text-brand underline">Politique de confidentialité</a>
            </span>
        </label>
