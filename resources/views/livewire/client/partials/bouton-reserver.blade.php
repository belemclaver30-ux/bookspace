{{-- Bouton de l'encart (ordinateur) et de la barre du bas (téléphone) de la page d'un espace. --}}
@if (! $peutReserver)
    <button type="button" class="btn-primaire" disabled>Réservation réservée aux clients</button>
@elseif (! $pret)
    <a href="#reserver" class="btn-primaire">Choisir un créneau</a>
@else
    <button type="button" class="btn-primaire" wire:click="{{ $action }}" wire:loading.attr="disabled" wire:target="{{ $action }}">
        <span wire:loading.remove wire:target="{{ $action }}">Confirmer la réservation</span>
        <span wire:loading wire:target="{{ $action }}">Un instant…</span>
    </button>
@endif
