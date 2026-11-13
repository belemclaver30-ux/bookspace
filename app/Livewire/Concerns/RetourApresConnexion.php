<?php

namespace App\Livewire\Concerns;

use App\Models\Espace;
use App\Models\User;

/**
 * Connexion / inscription lancées depuis un espace de l'accueil public :
 * le client revient sur la page demandée (formulaire de réservation de cet
 * espace) au lieu de son accueil. Les autres rôles vont toujours à leur
 * accueil (la réservation est réservée aux clients).
 */
trait RetourApresConnexion
{
    /**
     * Lien « Se connecter » / « Créer un compte » d'une page d'espace
     * (`?retour=/espaces/12`) : on y reviendra après la connexion. Seules les
     * pages d'espace sont acceptées (pas de redirection vers un autre site).
     */
    protected function memoriserRetour(): void
    {
        $retour = (string) request()->query('retour', '');

        if (preg_match('#^/espaces/\d+$#', $retour)) {
            session()->put('url.intended', url($retour));
        }
    }

    protected function redirigerApresConnexion(User $user)
    {
        if ($user->estClient()) {
            return $this->redirectIntended($user->accueil());
        }

        session()->forget('url.intended');

        return $this->redirect($user->accueil());
    }

    /** Espace que le visiteur voulait réserver avant d'être envoyé ici (bandeau d'information). */
    public function espaceVise(): ?Espace
    {
        $chemin = parse_url((string) session('url.intended'), PHP_URL_PATH) ?? '';

        return preg_match('#^/espaces/(\d+)(/reserver)?$#', $chemin, $m)
            ? Espace::query()->publies()->find($m[1])
            : null;
    }
}
