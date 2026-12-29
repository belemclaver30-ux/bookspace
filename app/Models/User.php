<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\HasApiTokens;

/**
 * Classe Utilisateur (TDR §7) : socle commun aux trois acteurs internes.
 * Le rôle discrimine Client / Gérant / Administrateur.
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'telephone',
        'email',
        'password',
        'role',
        'compte_provisoire',
        'avatar',
        'actif',
        'derniere_connexion_at',
        'notif_sms',
        'notif_rappels',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'google_id',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'derniere_connexion_at' => 'datetime',
            'password' => 'hashed',
            'actif' => 'boolean',
            'compte_provisoire' => 'boolean',
            'notif_sms' => 'boolean',
            'notif_rappels' => 'boolean',
            'visite_terminee_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Compte préparé lors d'une réservation sans compte : choisir un mot de
        // passe (finalisation, « mot de passe oublié »…) en fait un compte complet.
        static::updating(function (User $user) {
            if ($user->isDirty('password') && $user->compte_provisoire) {
                $user->compte_provisoire = false;
            }
        });
    }

    // ─── Rôles ───────────────────────────────────────────────────────────────
    public function estClient(): bool { return $this->role === 'client'; }
    public function estGerant(): bool { return $this->role === 'gerant'; }
    public function estAdmin(): bool { return $this->role === 'admin'; }

    /**
     * Forme internationale servant d'identifiant de connexion :
     * « 70 00 00 01 », « 0022670000001 », « 226 70 00 00 01 » -> « +22670000001 ».
     * Un numéro à 8 chiffres est un numéro burkinabè saisi sans indicatif.
     */
    public static function normaliserTelephone(string $telephone): string
    {
        $numero = preg_replace('/[\s.\-()]+/', '', trim($telephone));

        return match (true) {
            str_starts_with($numero, '00') => '+' . substr($numero, 2),
            (bool) preg_match('/^\d{8}$/', $numero) => '+226' . $numero,
            (bool) preg_match('/^226\d{8}$/', $numero) => '+' . $numero,
            default => $numero,
        };
    }

    /**
     * Formes sous lesquelles un numéro saisi peut être enregistré : la forme
     * normalisée, et celles des comptes créés avant l'ajout automatique de +226.
     *
     * @return list<string>
     */
    public static function variantesTelephone(string $telephone): array
    {
        $normalise = self::normaliserTelephone($telephone);

        return array_values(array_unique(array_filter([
            $normalise,
            preg_replace('/[\s.\-()]+/', '', trim($telephone)),
            trim($telephone),
            // Numéro burkinabè enregistré sans indicatif.
            preg_match('/^\+226(\d{8})$/', $normalise, $m) ? $m[1] : null,
        ])));
    }

    // ─── Préférences de notification (actives par défaut) ────────────────────
    public function accepteSms(): bool { return $this->notif_sms !== false; }
    public function accepteRappels(): bool { return $this->notif_rappels !== false; }

    /** Écran d'accueil par défaut selon le rôle. */
    public function accueil(): string
    {
        return match ($this->role) {
            'admin' => '/admin',
            'gerant' => '/gerant',
            default => '/app',
        };
    }

    // ─── Relations ───────────────────────────────────────────────────────────
    public function gerant(): HasOne
    {
        return $this->hasOne(Gerant::class);
    }

    /** Réservations passées en tant que client. */
    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class, 'client_id');
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class, 'client_id');
    }

    /** Abonnements (packs de séances récurrentes) souscrits en tant que client. */
    public function abonnements(): HasMany
    {
        return $this->hasMany(Abonnement::class, 'client_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(AppNotification::class);
    }

    /** Espaces mis en favori par le client. */
    public function favoris(): BelongsToMany
    {
        return $this->belongsToMany(Espace::class, 'favoris')->withTimestamps();
    }

    /** URL publique de la photo de profil, ou null (initiale affichée à la place). */
    public function avatarUrl(): ?string
    {
        return $this->avatar ? Storage::disk(config('bookspace.photos_disk', 'public'))->url($this->avatar) : null;
    }
}
