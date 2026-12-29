<?php

namespace App\Livewire\Auth;

use App\Livewire\Concerns\RetourApresConnexion;
use App\Models\User;
use App\Services\GoogleService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Première connexion avec Google : numéro de téléphone et type de compte, puis
 * code SMS. L'identité Google reste en session (GoogleService) : rien de ce que
 * le navigateur envoie ne permet de la modifier.
 */
#[Layout('components.layouts.ecran', ['fond' => 'bg-white', 'vitrine' => true, 'retour' => '/connexion'])]
#[Title('Dernière étape')]
class InscriptionGoogle extends Component
{
    use RetourApresConnexion;

    /** 'infos' | 'code' */
    public string $etape = 'infos';

    public string $name = '';

    public string $telephone = '';

    public string $role = '';

    public string $raison_sociale = '';

    public bool $accepte = false;

    public string $code = '';

    public function mount(GoogleService $google)
    {
        $attente = $google->enAttente();

        if (! $attente) {
            return $this->redirect('/connexion');
        }

        $this->name = $attente['nom'];
        $this->role = $this->espaceVise() ? 'client' : '';
    }

    public function envoyerCode(GoogleService $google): void
    {
        $this->resetErrorBag();
        $this->telephone = User::normaliserTelephone($this->telephone);
        $infos = $this->infos();

        $cle = 'inscription-google:' . request()->ip();
        if (RateLimiter::tooManyAttempts($cle, 10)) {
            throw ValidationException::withMessages(['telephone' => 'Trop de demandes. Réessayez dans une heure.']);
        }
        RateLimiter::hit($cle, 3600);

        $google->envoyerCode($infos['name'], $this->telephone);

        $this->code = '';
        $this->etape = 'code';
    }

    public function modifier(): void
    {
        $this->resetErrorBag();
        $this->etape = 'infos';
    }

    public function terminer(GoogleService $google)
    {
        $this->resetErrorBag();
        $this->code = preg_replace('/\D/', '', $this->code);
        $infos = $this->infos();
        $this->validate(['code' => ['required', 'digits:6']], ['code.digits' => 'Le code comporte 6 chiffres.']);

        $user = $google->finaliser($this->code, $infos);

        Auth::login($user, remember: (bool) session()->pull('google_souvenir', true));
        session()->regenerate();
        session()->flash('toast', 'Votre compte est relié à Google.');

        return $this->redirigerApresConnexion($user);
    }

    public function render()
    {
        return view('livewire.auth.inscription-google');
    }

    /** @return array{name: string, role: string, raison_sociale: ?string} */
    private function infos(): array
    {
        $this->name = trim($this->name);
        $this->raison_sociale = trim($this->raison_sociale);

        $data = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'telephone' => ['required', 'string', 'max:30', 'regex:/^\+\d{8,15}$/'],
            'role' => ['required', Rule::in(['client', 'gerant'])],
            'raison_sociale' => ['required_if:role,gerant', 'nullable', 'string', 'max:255'],
            'accepte' => ['accepted'],
        ], [
            'telephone.regex' => 'Numéro de téléphone invalide.',
            'role.required' => 'Choisissez votre type de compte : client ou gérant.',
            'raison_sociale.required_if' => 'Indiquez le nom de votre établissement.',
            'accepte.accepted' => "Vous devez accepter les conditions d'utilisation.",
        ], ['name' => 'nom', 'telephone' => 'numéro de téléphone']);

        return ['name' => $data['name'], 'role' => $data['role'], 'raison_sociale' => $data['raison_sociale'] ?: null];
    }
}
