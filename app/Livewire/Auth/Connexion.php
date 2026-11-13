<?php

namespace App\Livewire\Auth;

use App\Livewire\Concerns\RetourApresConnexion;
use App\Services\ConnexionService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Connexion par numéro de téléphone (TDR §5.1) — session web. */
#[Layout('components.layouts.ecran', ['fond' => 'bg-white', 'vitrine' => true])]
#[Title('Connexion')]
class Connexion extends Component
{
    use RetourApresConnexion;

    public string $telephone = '';

    public string $password = '';

    public function mount(): void
    {
        $this->memoriserRetour();
    }

    public function connecter(ConnexionService $connexions)
    {
        $this->validate([
            'telephone' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $user = $connexions->verifier($this->telephone, $this->password, request()->ip());

        Auth::login($user, remember: true);
        session()->regenerate();

        return $this->redirigerApresConnexion($user);
    }

    public function render()
    {
        return view('livewire.auth.connexion');
    }
}
