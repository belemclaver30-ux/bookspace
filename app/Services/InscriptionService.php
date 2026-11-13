<?php

namespace App\Services;

use App\Models\Gerant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Création d'un compte client ou gérant (TDR §5.1). Un gérant reçoit un profil
 * `en_attente`, à valider par l'administrateur avant de publier un espace.
 */
class InscriptionService
{
    /** Règles de validation communes à l'API et au formulaire web. */
    public static function regles(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'telephone' => ['required', 'string', 'max:30', function (string $attribut, mixed $valeur, \Closure $echec) {
                // Y compris un compte enregistré sans indicatif (« 70000001 » = « +22670000001 »).
                $existant = User::whereIn('telephone', User::variantesTelephone((string) $valeur))->first();
                if ($existant?->compte_provisoire) {
                    // Compte préparé lors d'une réservation : on le récupère en prouvant le
                    // numéro par SMS (« mot de passe oublié »), pas avec un simple formulaire.
                    $echec('Une réservation a déjà été faite avec ce numéro. Choisissez votre mot de passe avec « Mot de passe oublié » pour retrouver votre compte.');
                } elseif ($existant) {
                    $echec('Ce numéro de téléphone est déjà associé à un compte.');
                }
            }],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', Rule::in(['client', 'gerant'])],
            'raison_sociale' => ['required_if:role,gerant', 'nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Réservation sans compte, étape 1 : compte client préparé (nom + numéro,
     * sans mot de passe utilisable) et code SMS envoyé pour vérifier le numéro.
     * Un numéro qui a déjà un vrai compte doit se connecter.
     */
    public function preparerCompteInvite(string $nom, string $telephone, CodeVerificationService $codes): User
    {
        $telephone = User::normaliserTelephone($telephone);
        $existant = User::whereIn('telephone', User::variantesTelephone($telephone))->first();

        if ($existant && ! $existant->compte_provisoire) {
            throw ValidationException::withMessages([
                'invTelephone' => 'Ce numéro a déjà un compte BookSpace : connectez-vous pour réserver.',
            ]);
        }

        $user = $existant ?? User::create([
            'name' => $nom,
            'telephone' => $telephone,
            'password' => Str::random(40), // inconnu de tous : le client choisira le sien
            'role' => 'client',
            'compte_provisoire' => true,
        ]);

        $codes->envoyer($user, 'reservation', $telephone, 'invTelephone');

        return $user;
    }

    /** Réservation sans compte, étape 2 : numéro vérifié par le code SMS. */
    public function verifierCompteInvite(User $user, string $nom, string $code, CodeVerificationService $codes): User
    {
        $codes->verifier($user, 'reservation', $code, 'invCode');

        if ($user->compte_provisoire) {
            $user->update(['name' => $nom]);
        }

        return $user;
    }

    /** Compte préparé : le client choisit son mot de passe (le compte devient complet). */
    public function finaliserCompte(User $user, string $password): User
    {
        if (! $user->compte_provisoire) {
            throw ValidationException::withMessages(['motDePasse' => 'Ce compte a déjà un mot de passe.']);
        }

        $user->update(['password' => $password]);

        return $user;
    }

    public function inscrire(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'telephone' => User::normaliserTelephone($data['telephone']),
                'email' => $data['email'] ?? null,
                'password' => $data['password'],
                'role' => $data['role'],
            ]);

            if ($data['role'] === 'gerant') {
                Gerant::create([
                    'user_id' => $user->id,
                    'raison_sociale' => $data['raison_sociale'],
                    'telephone_pro' => User::normaliserTelephone($data['telephone']),
                    'statut_validation' => 'en_attente',
                ]);
            }

            return $user;
        });
    }
}
