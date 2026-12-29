<?php

namespace App\Services;

use App\Models\Gerant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Contracts\User as UtilisateurGoogle;

/**
 * Connexion avec Google. Un compte BookSpace repose sur un numéro de téléphone
 * (SMS, acompte), que Google ne fournit pas : à la première connexion, le numéro
 * est vérifié par code SMS, puis le compte est créé — ou relié s'il existe déjà.
 *
 * Un compte n'est JAMAIS retrouvé par son adresse e-mail : elle n'est pas
 * vérifiée chez BookSpace, on pourrait donc entrer dans le compte d'un autre.
 */
class GoogleService
{
    private const CLE_SESSION = 'google_en_attente';

    private const VALIDITE_MINUTES = 30;

    public function __construct(private readonly CodeVerificationService $codes) {}

    public static function configure(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    /** Bouton affiché si Google est configuré ; toujours visible en développement. */
    public static function visible(): bool
    {
        return self::configure() || app()->isLocal();
    }

    /** Compte déjà relié à ce compte Google. */
    public function compteRelie(UtilisateurGoogle $google): ?User
    {
        return User::where('google_id', (string) $google->getId())->first();
    }

    /** Garde l'identité Google côté serveur, le temps de vérifier le numéro. */
    public function memoriser(UtilisateurGoogle $google): void
    {
        $emailVerifie = ($google->user['email_verified'] ?? false) === true;

        session()->put(self::CLE_SESSION, [
            'id' => (string) $google->getId(),
            'nom' => Str::limit(trim((string) $google->getName()), 255, ''),
            'email' => $emailVerifie ? $google->getEmail() : null,
            'expire' => now()->addMinutes(self::VALIDITE_MINUTES)->timestamp,
        ]);
    }

    /** @return array{id: string, nom: string, email: ?string, expire: int, user_id?: int}|null */
    public function enAttente(): ?array
    {
        $attente = session(self::CLE_SESSION);

        return ($attente['expire'] ?? 0) >= now()->timestamp ? $attente : null;
    }

    /**
     * Envoie le code SMS au numéro indiqué. La réponse est la même que le numéro
     * ait déjà un compte ou non.
     */
    public function envoyerCode(string $nom, string $telephone): void
    {
        $attente = $this->enAttente() ?? $this->sessionExpiree();
        $telephone = User::normaliserTelephone($telephone);

        $user = User::whereIn('telephone', User::variantesTelephone($telephone))->first()
            ?? User::create([
                'name' => $nom,
                'telephone' => $telephone,
                'password' => Str::random(40), // inconnu de tous
                'role' => 'client',
                'compte_provisoire' => true,
            ]);

        $this->codes->envoyer($user, 'google', $telephone);
        session()->put(self::CLE_SESSION, [...$attente, 'user_id' => $user->id]);
    }

    /**
     * Code correct : le numéro appartient bien à la personne. Un compte complet
     * est seulement relié à Google (son nom et son rôle ne changent pas) ; un
     * compte préparé devient complet avec les informations du formulaire.
     *
     * @param  array{name: string, role: string, raison_sociale: ?string}  $infos
     */
    public function finaliser(string $code, array $infos): User
    {
        $attente = $this->enAttente() ?? $this->sessionExpiree();
        $user = User::find($attente['user_id'] ?? null) ?? $this->sessionExpiree();

        $this->codes->verifier($user, 'google', $code);

        $refus = match (true) {
            ! $user->actif => 'Compte désactivé.',
            $user->estAdmin() => 'Ce compte se connecte uniquement avec son mot de passe.',
            $user->google_id !== null && $user->google_id !== $attente['id'] => 'Ce numéro est déjà relié à un autre compte Google.',
            $user->compte_provisoire && $infos['role'] === 'gerant' && $user->reservations()->exists() => 'Ce numéro a déjà servi à réserver : choisissez « Client », ou un autre numéro pour votre compte gérant.',
            default => null,
        };
        if ($refus) {
            throw ValidationException::withMessages(['code' => $refus]);
        }

        DB::transaction(function () use ($user, $attente, $infos) {
            if ($user->compte_provisoire) {
                $emailLibre = $attente['email'] && ! User::where('email', $attente['email'])->whereKeyNot($user->id)->exists();

                $user->forceFill([
                    'name' => $infos['name'],
                    'role' => $infos['role'],
                    'compte_provisoire' => false,
                    ...($emailLibre ? ['email' => $attente['email'], 'email_verified_at' => now()] : []),
                ]);

                if ($infos['role'] === 'gerant') {
                    Gerant::firstOrCreate(['user_id' => $user->id], [
                        'raison_sociale' => $infos['raison_sociale'],
                        'telephone_pro' => $user->telephone,
                        'statut_validation' => 'en_attente',
                    ]);
                }
            }

            $user->forceFill(['google_id' => $attente['id'], 'derniere_connexion_at' => now()])->save();
        });

        session()->forget(self::CLE_SESSION);

        return $user;
    }

    private function sessionExpiree(): never
    {
        throw ValidationException::withMessages([
            'telephone' => 'La connexion avec Google a expiré. Recommencez depuis la page de connexion.',
        ]);
    }
}
