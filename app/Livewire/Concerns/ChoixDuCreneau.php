<?php

namespace App\Livewire\Concerns;

use App\Models\EspaceAbonnementFormule;
use App\Models\Parametre;
use App\Services\DisponibiliteService;
use Carbon\CarbonImmutable;
use Livewire\Attributes\Url;

/**
 * Choix d'un créneau sur la page d'un espace (date, durée, heure, ou formule
 * d'abonnement). La sélection est gardée dans l'URL : un visiteur envoyé vers
 * la connexion la retrouve à son retour. Ce ne sont que des préférences
 * d'affichage — ReservationService / AbonnementService revalident tout.
 *
 * Suppose une propriété publique `Espace $espace`.
 */
trait ChoixDuCreneau
{
    /** Nombre de jours proposés à la réservation, à partir de demain. */
    private static int $joursProposes = 14;

    /** @var int[] */
    private static array $dureesProposees = [1, 2, 3];

    #[Url]
    public string $date = '';

    #[Url]
    public int $duree = 1;

    #[Url]
    public ?string $creneau = null;

    /** Réservation ponctuelle ou pack de séances récurrentes (TDR §8 — amélioration). */
    #[Url]
    public string $mode = 'ponctuelle';

    #[Url(as: 'formule')]
    public ?int $formuleId = null;

    /** Valeurs reçues dans l'URL ramenées à des choix possibles. */
    protected function initialiserChoix(): void
    {
        if (! $this->jours()->contains(fn (CarbonImmutable $j) => $j->toDateString() === $this->date)) {
            $this->date = CarbonImmutable::tomorrow()->toDateString();
        }
        if (! in_array($this->duree, self::$dureesProposees, true)) {
            $this->duree = 1;
        }
        if (! in_array($this->mode, ['ponctuelle', 'abonnement'], true)) {
            $this->mode = 'ponctuelle';
        }
        if ($this->formuleId && ! $this->formules()->contains('id', $this->formuleId)) {
            $this->formuleId = null;
        }
        if ($this->creneau && ! $this->creneaux()->contains(fn ($c) => $c['heure'] === $this->creneau && $c['disponible'])) {
            $this->creneau = null;
        }
    }

    public function choisirMode(string $mode): void
    {
        if (in_array($mode, ['ponctuelle', 'abonnement'], true)) {
            $this->mode = $mode;
            $this->creneau = null;
        }
    }

    public function choisirFormule(int $id): void
    {
        if ($this->formules()->contains('id', $id)) {
            $this->formuleId = $id;
            $this->creneau = null;
        }
    }

    public function choisirDate(string $date): void
    {
        if ($this->jours()->contains(fn (CarbonImmutable $j) => $j->toDateString() === $date)) {
            $this->date = $date;
            $this->creneau = null;
        }
    }

    public function choisirDuree(int $heures): void
    {
        if (in_array($heures, self::$dureesProposees, true)) {
            $this->duree = $heures;
            $this->creneau = null;
        }
    }

    public function choisirCreneau(string $heure): void
    {
        $libre = $this->creneaux()->first(fn ($c) => $c['heure'] === $heure && $c['disponible']);

        $this->creneau = $libre ? $heure : null;
    }

    /** Données de la section « Choisir un créneau » et de l'encart de réservation. */
    protected function donneesChoix(): array
    {
        $tauxAcompte = (float) Parametre::valeur('deposit_rate', config('bookspace.deposit_rate'));
        $prixTotal = (float) $this->espace->tarif_horaire * $this->duree;
        $formules = $this->formules();
        $formule = $this->formuleId ? $formules->firstWhere('id', $this->formuleId) : null;

        return [
            'jours' => $this->jours(),
            'durees' => self::$dureesProposees,
            'creneaux' => $this->creneaux(),
            'jour' => CarbonImmutable::parse($this->date),
            'tauxAcompte' => $tauxAcompte,
            'prixTotal' => $prixTotal,
            'acompte' => round($prixTotal * $tauxAcompte / 100),
            'abonnementDisponible' => $this->espace->abonnement_actif && $formules->isNotEmpty(),
            'formules' => $formules,
            'formule' => $formule,
            'acompteFormule' => round(($formule ? (float) $formule->prix : 0.0) * $tauxAcompte / 100),
        ];
    }

    /** @return \Illuminate\Support\Collection<int, EspaceAbonnementFormule> */
    protected function formules()
    {
        return $this->espace->abonnementFormules()->where('actif', true)->get();
    }

    protected function jours()
    {
        $demain = CarbonImmutable::tomorrow();

        return collect(range(0, self::$joursProposes - 1))->map(fn (int $i) => $demain->addDays($i));
    }

    protected function creneaux()
    {
        return app(DisponibiliteService::class)
            ->creneauxDuJour($this->espace, CarbonImmutable::parse($this->date)->startOfDay(), (float) $this->duree);
    }
}
