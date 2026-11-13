<?php

namespace App\Livewire\Client;

use App\Livewire\Concerns\ChoixDuCreneau;
use App\Models\Espace;
use App\Models\Reservation;
use App\Models\User;
use App\Services\AbonnementService;
use App\Services\CodeVerificationService;
use App\Services\GeoService;
use App\Services\InscriptionService;
use App\Services\PaiementService;
use App\Services\ReservationService;
use App\Services\VueImmersiveService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Renderless;
use Livewire\Component;
use RuntimeException;

/**
 * Page d'un espace (TDR §5.1, §8), publique : photos, informations, choix du
 * créneau, puis confirmation et paiement de l'acompte dans une fenêtre.
 *
 * Visiteur sans compte : à la confirmation, la fenêtre lui demande nom et
 * numéro, vérifie le numéro par code SMS, prépare son compte client (sans mot
 * de passe) et le connecte ; il paie l'acompte, puis peut choisir un mot de
 * passe pour suivre sa réservation. Le compte préparé est gardé en session
 * pendant la vérification (jamais dans une propriété Livewire).
 */
#[Layout('components.layouts.site')]
class EspaceFiche extends Component
{
    use ChoixDuCreneau;

    /** Nombre maximal de sondages (toutes les 3 s) avant d'abandonner. */
    private const SONDAGES_MAX = 20;

    public Espace $espace;

    /** Réservation créée par « Confirmer », en attente de l'acompte (revérifiée à chaque action). */
    public ?int $reservationId = null;

    /**
     * Fenêtre de réservation : '' (fermée), 'identite' et 'code' (visiteur sans
     * compte), 'paiement', 'attente' (validation sur le téléphone), 'payee'.
     */
    public string $etapePaiement = '';

    public int $sondages = 0;

    // Visiteur sans compte
    public string $invNom = '';

    public string $invTelephone = '';

    public bool $invAccepte = false;

    public string $invCode = '';

    /** Mot de passe choisi après le paiement par un client au compte préparé. */
    public string $motDePasse = '';

    public bool $compteCree = false;

    /** Clé de session du compte préparé en attente du code SMS. */
    private const SESSION_INVITE = 'reservation_invite_user_id';

    public function mount(Espace $espace): void
    {
        abort_unless($espace->statut === 'valide', 404);

        $this->espace = $espace;
        $this->initialiserChoix();
    }

    /**
     * Itinéraire routier depuis la position du client, appelé par la carte
     * (Alpine). Renvoie le tracé, ou `erreur` si le service est indisponible.
     */
    #[Renderless]
    public function itineraire(float $lat, float $lng): array
    {
        if (! auth()->check()) {
            return ['erreur' => "Connectez-vous pour calculer l'itinéraire."];
        }

        if (abs($lat) > 90 || abs($lng) > 180 || $this->espace->latitude === null) {
            return ['erreur' => 'Position invalide.'];
        }

        try {
            $route = app(GeoService::class)->itineraire(
                $lat, $lng, (float) $this->espace->latitude, (float) $this->espace->longitude,
            );
        } catch (RuntimeException $e) {
            return ['erreur' => $e->getMessage()];
        }

        $km = round($route['distance_m'] / 1000, 1);
        $minutes = (int) round($route['duree_s'] / 60);

        return [
            'distance' => distance_lisible($km),
            'duree' => duree_lisible($minutes),
            'coordonnees' => $route['coordonnees'],
        ];
    }

    /** Ajoute ou retire l'espace des favoris du client. */
    public function basculerFavori()
    {
        if (! auth()->check()) {
            return $this->versConnexion();
        }

        abort_unless(auth()->user()->estClient(), 403);

        auth()->user()->favoris()->toggle([$this->espace->id]);
    }

    /** « Confirmer la réservation » : crée la réservation puis ouvre la fenêtre de paiement. */
    public function reserver(ReservationService $reservations)
    {
        if (! auth()->check()) {
            return $this->demanderIdentite();
        }

        abort_unless(auth()->user()->estClient(), 403);

        if (! $this->creneau) {
            throw ValidationException::withMessages(['creneau' => 'Choisissez un créneau.']);
        }

        try {
            $reservation = $reservations->creer(
                auth()->user(),
                $this->espace,
                CarbonImmutable::parse("{$this->date} {$this->creneau}"),
                (float) $this->duree,
            );
        } catch (ValidationException $e) {
            // Créneau pris entre-temps : on rafraîchit la grille.
            $this->creneau = null;

            throw $e;
        }

        $this->reservationId = $reservation->id;
        $this->etapePaiement = 'paiement';
        $this->creneau = null;
    }

    /** Pack de séances : la réservation et le paiement suivent l'écran dédié aux abonnements. */
    public function sabonner(AbonnementService $abonnements)
    {
        if (! auth()->check()) {
            return $this->demanderIdentite();
        }

        abort_unless(auth()->user()->estClient(), 403);

        if (! $this->creneau) {
            throw ValidationException::withMessages(['creneau' => 'Choisissez un créneau.']);
        }

        $formule = $this->formuleId ? $this->formules()->firstWhere('id', $this->formuleId) : null;

        if (! $formule) {
            throw ValidationException::withMessages(['formule' => 'Choisissez une formule.']);
        }

        try {
            $abonnement = $abonnements->creer(
                auth()->user(),
                $this->espace,
                $formule,
                CarbonImmutable::parse("{$this->date} {$this->creneau}"),
                (float) $this->duree,
            );
        } catch (ValidationException $e) {
            $this->creneau = null;

            throw $e;
        }

        return $this->redirect("/abonnements/{$abonnement->id}/paiement");
    }

    /**
     * Paiement de l'acompte depuis la fenêtre. Driver sans page hébergée
     * (fake, validation sur le téléphone) : on reste dans la fenêtre ;
     * agrégateur avec page hébergée (Yenga…) : on y redirige, le retour se
     * fait sur l'écran de paiement de la réservation.
     */
    public function payer(PaiementService $paiements)
    {
        $reservation = $this->reservationEnAttente();
        $this->resetErrorBag();

        try {
            $paiement = $paiements->initier($reservation, 'yenga', auth()->user()->telephone);
        } catch (RuntimeException $e) {
            report($e);

            throw ValidationException::withMessages([
                'paiement' => 'Le service de paiement est indisponible pour le moment. Réessayez dans un instant.',
            ]);
        }

        if ($reservation->fresh()->statut === 'confirmee') {
            $this->etapePaiement = 'payee';

            return;
        }

        if ($lien = $paiements->lienHeberge($paiement)) {
            return $this->redirect($lien);
        }

        $this->etapePaiement = 'attente';
        $this->sondages = 0;
    }

    /** Validation sur le téléphone : appelé toutes les 3 s (wire:poll) pendant l'attente. */
    public function sonder(PaiementService $paiements): void
    {
        if ($this->etapePaiement !== 'attente') {
            return;
        }

        $reservation = $this->reservationEnAttente(confirmeeAcceptee: true);

        if ($paiement = $reservation->paiement()->first()) {
            $paiement = $paiements->synchroniser($paiement);
        }

        if ($reservation->fresh()->statut === 'confirmee') {
            $this->etapePaiement = 'payee';

            return;
        }

        if ($paiement?->statut === 'echoue') {
            $this->etapePaiement = 'paiement';
            $this->addError('paiement', 'Le paiement a échoué. Réessayez.');

            return;
        }

        if (++$this->sondages >= self::SONDAGES_MAX) {
            $this->etapePaiement = 'paiement';
            $this->addError('paiement', 'Toujours en attente de confirmation. Réessayez dans un instant.');
        }
    }

    /** Visiteur : envoie le code SMS de vérification du numéro (compte client préparé). */
    public function envoyerCode(InscriptionService $inscriptions, CodeVerificationService $codes): void
    {
        $this->resetErrorBag();
        $this->validate([
            'invNom' => ['required', 'string', 'max:255'],
            'invTelephone' => ['required', 'string', 'max:30'],
            'invAccepte' => ['accepted'],
        ], [
            'invNom.required' => 'Indiquez votre nom.',
            'invTelephone.required' => 'Indiquez votre numéro de téléphone.',
            'invAccepte.accepted' => "Acceptez les conditions d'utilisation pour continuer.",
        ]);

        // Limite par adresse IP, en plus de la limite par numéro du service de codes.
        $cle = 'reservation-invite:' . request()->ip();
        if (RateLimiter::tooManyAttempts($cle, 10)) {
            throw ValidationException::withMessages(['invTelephone' => 'Trop de demandes. Réessayez plus tard.']);
        }
        RateLimiter::hit($cle, 3600);

        $user = $inscriptions->preparerCompteInvite(trim($this->invNom), $this->invTelephone, $codes);

        session()->put(self::SESSION_INVITE, $user->id);
        $this->invCode = '';
        $this->etapePaiement = 'code';
    }

    /** Visiteur : code SMS correct → compte préparé connecté, puis réservation et paiement. */
    public function validerCode(
        InscriptionService $inscriptions,
        CodeVerificationService $codes,
        ReservationService $reservations,
        AbonnementService $abonnements,
    ) {
        $this->resetErrorBag();
        $user = User::find(session(self::SESSION_INVITE));

        if (! $user || ! $user->estClient()) {
            $this->etapePaiement = 'identite';
            throw ValidationException::withMessages(['invTelephone' => 'Session expirée. Indiquez à nouveau votre numéro.']);
        }

        $inscriptions->verifierCompteInvite($user, trim($this->invNom), $this->invCode, $codes);

        session()->forget(self::SESSION_INVITE);
        Auth::login($user);
        session()->regenerate();

        // Les erreurs éventuelles (créneau pris entre-temps) s'affichent sous les créneaux.
        $this->etapePaiement = '';

        return $this->mode === 'abonnement' ? $this->sabonner($abonnements) : $this->reserver($reservations);
    }

    /** Client au compte préparé, après le paiement : il choisit son mot de passe. */
    public function creerCompte(InscriptionService $inscriptions): void
    {
        abort_unless(auth()->check() && auth()->user()->compte_provisoire, 403);
        $this->resetErrorBag();

        $this->validate(['motDePasse' => ['required', 'string', 'min:8']], [
            'motDePasse.required' => 'Choisissez un mot de passe.',
            'motDePasse.min' => 'Le mot de passe doit contenir au moins 8 caractères.',
        ]);

        $user = $inscriptions->finaliserCompte(auth()->user(), $this->motDePasse);

        // Le mot de passe change : on reconnecte la session courante (AuthenticateSession).
        Auth::login($user);
        $this->motDePasse = '';
        $this->compteCree = true;
    }

    /** « J'ai déjà un compte » depuis la fenêtre : connexion puis retour ici. */
    public function seConnecter()
    {
        return $this->versConnexion();
    }

    /** Ferme la fenêtre ; une réservation non payée reste dans « Mes réservations » jusqu'à expiration. */
    public function fermerPaiement(): void
    {
        $this->etapePaiement = '';
        $this->resetErrorBag();
        session()->forget(self::SESSION_INVITE);
    }

    public function render()
    {
        $this->espace->loadMissing([
            'photos',
            'vues',
            'gerant',
            'evaluations' => fn ($q) => $q->with('client')->latest()->limit(20),
        ]);

        $user = auth()->user();

        return view('livewire.client.espace-fiche', [
            ...$this->donneesChoix(),
            'peutReserver' => ! $user || $user->estClient(),
            'favori' => $user?->estClient() && $user->favoris()->whereKey($this->espace->id)->exists(),
            'immersif' => app(VueImmersiveService::class)->pourVisionneuse($this->espace),
            'provisoire' => (bool) $user?->compte_provisoire,
            'reservation' => $this->reservationId && $this->etapePaiement
                ? Reservation::where('client_id', $user?->id)->find($this->reservationId)
                : null,
        ])->title($this->espace->nom);
    }

    /** Réservation de la fenêtre, à condition qu'elle appartienne au client et attende son acompte. */
    private function reservationEnAttente(bool $confirmeeAcceptee = false): Reservation
    {
        $reservation = $this->reservationId
            ? Reservation::where('client_id', auth()->id())->find($this->reservationId)
            : null;

        abort_unless($reservation, 403);

        $statuts = $confirmeeAcceptee ? ['en_attente', 'confirmee'] : ['en_attente'];
        if (! in_array($reservation->statut, $statuts, true)) {
            throw ValidationException::withMessages(['paiement' => "Cette réservation n'attend plus de paiement."]);
        }

        return $reservation;
    }

    /** Visiteur : la fenêtre lui demande ses coordonnées (réservation sans compte). */
    private function demanderIdentite(): void
    {
        if (! $this->creneau) {
            throw ValidationException::withMessages(['creneau' => 'Choisissez un créneau.']);
        }

        $this->resetErrorBag();
        $this->etapePaiement = 'identite';
    }

    /** Visiteur : connexion (ou inscription), puis retour ici avec le créneau choisi. */
    private function versConnexion()
    {
        $requete = array_filter([
            'date' => $this->date,
            'duree' => $this->duree,
            'creneau' => $this->creneau,
            'mode' => $this->mode === 'ponctuelle' ? null : $this->mode,
            'formule' => $this->formuleId,
        ]);

        session()->put('url.intended', url("/espaces/{$this->espace->id}") . '?' . http_build_query($requete) . '#reserver');

        return $this->redirect('/connexion');
    }
}
