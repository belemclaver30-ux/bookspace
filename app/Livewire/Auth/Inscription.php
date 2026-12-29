<?php

namespace App\Livewire\Auth;

use App\Livewire\Concerns\RetourApresConnexion;
use App\Models\User;
use App\Services\InscriptionService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Session;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Création d'un compte (TDR §5.1) : un seul formulaire pour tous, le type de
 * compte (client ou gérant) est demandé à la fin.
 */
#[Layout('components.layouts.ecran', ['fond' => 'bg-white', 'vitrine' => true, 'retour' => '/'])]
#[Title('Créer un compte')]
class Inscription extends Component
{
    use RetourApresConnexion;

    /** Vide tant que l'utilisateur n'a pas choisi ; `?role=gerant` présélectionne. */
    #[Url]
    public string $role = '';

    // Conservés en session : l'utilisateur peut aller lire les conditions
    // d'utilisation puis revenir sans perdre sa saisie (mot de passe exclu).
    #[Session]
    public string $name = '';

    #[Session]
    public string $telephone = '';

    #[Session]
    public string $email = '';

    public string $password = '';

    #[Session]
    public string $raison_sociale = '';

    #[Session]
    public bool $accepte = false;

    public function mount(): void
    {
        $this->memoriserRetour();

        if (! in_array($this->role, ['client', 'gerant'], true)) {
            // Venu réserver un espace : seul un compte client le permet.
            $this->role = $this->espaceVise() ? 'client' : '';
        }
    }

    public function inscrire(InscriptionService $inscriptions)
    {
        $this->telephone = User::normaliserTelephone($this->telephone);
        $this->name = trim($this->name);
        $this->email = trim($this->email);
        $this->raison_sociale = trim($this->raison_sociale);

        $data = $this->validate(
            InscriptionService::regles() + ['accepte' => ['accepted']],
            [
                'accepte.accepted' => "Vous devez accepter les conditions d'utilisation.",
                'role.required' => 'Choisissez votre type de compte : client ou gérant.',
                'raison_sociale.required_if' => 'Indiquez le nom de votre établissement.',
            ],
        );

        $user = $inscriptions->inscrire([
            ...$data,
            'email' => $data['email'] ?: null,
            'raison_sociale' => $data['role'] === 'gerant' ? $data['raison_sociale'] : null,
        ]);

        $this->reset('name', 'telephone', 'email', 'raison_sociale', 'accepte');

        Auth::login($user, remember: true);
        session()->regenerate();

        return $this->redirigerApresConnexion($user);
    }

    public function render()
    {
        return view('livewire.auth.inscription');
    }
}
