<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\GoogleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as Redirection;
use Throwable;

/** Aller-retour vers Google (voir GoogleService pour les règles de rattachement). */
class GoogleController extends Controller
{
    public function rediriger(Request $request): Redirection
    {
        if (! GoogleService::configure()) {
            return $this->echec("La connexion avec Google n'est pas encore configurée.");
        }

        $request->session()->put('google_souvenir', $request->query('souvenir') !== '0');

        // Toujours laisser choisir le compte (téléphone partagé).
        return Socialite::driver('google')->with(['prompt' => 'select_account'])->redirect();
    }

    public function retour(Request $request, GoogleService $service): RedirectResponse
    {
        if (! GoogleService::configure() || $request->has('error')) {
            return $this->echec('Connexion avec Google annulée.');
        }

        try {
            $google = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            report($e);

            return $this->echec("La connexion avec Google n'a pas abouti. Réessayez.");
        }

        $user = $service->compteRelie($google);

        if (! $user) {
            $service->memoriser($google);

            return redirect('/inscription/google');
        }

        if (! $user->actif) {
            return $this->echec('Compte désactivé.');
        }

        $user->forceFill(['derniere_connexion_at' => now()])->save();
        Auth::login($user, remember: (bool) $request->session()->pull('google_souvenir', true));
        $request->session()->regenerate();

        if ($user->estClient()) {
            return redirect()->intended($user->accueil());
        }
        $request->session()->forget('url.intended');

        return redirect($user->accueil());
    }

    private function echec(string $message): RedirectResponse
    {
        return redirect('/connexion')->with('erreur_google', $message);
    }
}
