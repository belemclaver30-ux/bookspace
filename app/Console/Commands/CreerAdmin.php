<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/**
 * Crée un compte administrateur en production (aucun admin n'existe après un
 * déploiement sans données de démonstration). Le mot de passe est saisi de
 * façon masquée dans le terminal : il n'apparaît ni à l'écran ni dans
 * l'historique du shell.
 */
class CreerAdmin extends Command
{
    protected $signature = 'bookspace:creer-admin';

    protected $description = 'Crée un compte administrateur (questions posées dans le terminal)';

    public function handle(): int
    {
        $nom = trim((string) $this->ask('Nom complet'));
        if ($nom === '') {
            $this->error('Le nom est obligatoire.');

            return self::FAILURE;
        }

        $telephone = User::normaliserTelephone((string) $this->ask('Numéro de téléphone (ex. 70 00 00 00)'));
        if (! preg_match('/^\+\d{8,15}$/', $telephone)) {
            $this->error("Numéro invalide : {$telephone}");

            return self::FAILURE;
        }

        if (User::whereIn('telephone', User::variantesTelephone($telephone))->exists()) {
            $this->error("Un compte existe déjà avec le numéro {$telephone}.");

            return self::FAILURE;
        }

        $email = trim((string) $this->ask('Email (facultatif, Entrée pour passer)', '')) ?: null;
        if ($email !== null && User::where('email', $email)->exists()) {
            $this->error("Un compte utilise déjà l'email {$email}.");

            return self::FAILURE;
        }

        $motDePasse = (string) $this->secret('Mot de passe (8 caractères minimum, rien ne s’affiche)');
        if (mb_strlen($motDePasse) < 8) {
            $this->error('Le mot de passe doit faire au moins 8 caractères.');

            return self::FAILURE;
        }
        if ($motDePasse !== (string) $this->secret('Confirmez le mot de passe')) {
            $this->error('Les deux mots de passe ne correspondent pas.');

            return self::FAILURE;
        }

        User::create([
            'name' => $nom,
            'telephone' => $telephone,
            'email' => $email,
            'password' => $motDePasse, // haché par le cast `hashed` du modèle
            'role' => 'admin',
        ]);

        $this->info("Compte administrateur créé pour {$telephone}. Connectez-vous sur /connexion.");

        return self::SUCCESS;
    }
}
