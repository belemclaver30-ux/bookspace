<?php

namespace App\Console\Commands;

use App\Models\Espace;
use App\Models\Gerant;
use App\Models\Reservation;
use App\Models\User;
use App\Services\PaiementService;
use App\Services\PhotoEspaceService;
use App\Services\ReservationService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Vérification de bout en bout sur un serveur déployé, sans rien y laisser :
 * comptes de test (gérant, client, admin) sans mot de passe utilisable, espace
 * validé, photos converties et servies, réservation, paiement (driver fake),
 * notifications, puis rendu des pages de chaque rôle. Tout se passe dans une
 * transaction annulée à la fin ; les fichiers photo créés sont supprimés.
 */
class VerifierParcours extends Command
{
    protected $signature = 'bookspace:verifier';

    protected $description = 'Teste le parcours complet (photos, réservation, paiement, pages) puis annule tout';

    private int $echecs = 0;

    /** @var list<string> */
    private array $fichiers = [];

    public function handle(Kernel $http): int
    {
        if (config('bookspace.mobile_money.driver') !== 'fake') {
            $this->error('MOMO_DRIVER doit être « fake » : ce test ne doit jamais déclencher de vrai paiement.');

            return self::FAILURE;
        }

        DB::beginTransaction();

        try {
            $this->parcours($http);
        } catch (Throwable $e) {
            $this->echec('Erreur inattendue', $e::class . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
        } finally {
            DB::rollBack();
            $disque = Storage::disk(config('bookspace.photos_disk', 'public'));
            foreach ($this->fichiers as $chemin) {
                $disque->delete($chemin);
            }
            foreach (array_unique(array_map('dirname', $this->fichiers)) as $dossier) {
                if ($disque->files($dossier) === [] && $disque->directories($dossier) === []) {
                    $disque->deleteDirectory($dossier);
                }
            }
            $this->line('Nettoyage : transaction annulée, ' . count($this->fichiers) . ' fichier(s) photo supprimé(s).');
        }

        $this->newLine();
        $this->echecs === 0
            ? $this->info('Tout fonctionne.')
            : $this->error("{$this->echecs} vérification(s) en échec.");

        return $this->echecs === 0 ? self::SUCCESS : self::FAILURE;
    }

    private function parcours(Kernel $http): void
    {
        $suffixe = Str::lower(Str::random(6));
        $creer = fn (string $role, string $tel) => User::create([
            'name' => "Test vérification {$role} {$suffixe}",
            'telephone' => $tel,
            'password' => Str::random(40),
            'role' => $role,
            'visite_terminee_at' => now(),
        ]);

        $admin = $creer('admin', '+22699000001');
        $gerantUser = $creer('gerant', '+22699000002');
        $client = $creer('client', '+22699000003');
        $this->ok('Comptes de test créés (admin, gérant, client)');

        $gerant = Gerant::create([
            'user_id' => $gerantUser->id,
            'raison_sociale' => "Test vérification {$suffixe}",
            'telephone_pro' => $gerantUser->telephone,
            'ville' => 'Ouagadougou',
            'statut_validation' => 'valide',
            'valide_at' => now(),
        ]);

        $espace = Espace::create([
            'gerant_id' => $gerant->id,
            'type' => 'salle_repetition',
            'nom' => "Studio test {$suffixe}",
            'description' => 'Espace créé par la vérification automatique.',
            'adresse' => 'Ouaga 2000',
            'ville' => 'Ouagadougou',
            'tarif_horaire' => 5000,
            'statut' => 'en_attente',
            'equipements' => ['WiFi'],
            'capacite' => 8,
            'isolation_phonique' => true,
        ]);
        for ($jour = 0; $jour <= 6; $jour++) {
            $espace->disponibilites()->create(['jour_semaine' => $jour, 'heure_ouverture' => '08:00', 'heure_fermeture' => '20:00']);
        }

        // Même mise à jour que Admin\Validations::validerEspace.
        $espace->update(['statut' => 'valide', 'motif_rejet' => null]);
        $this->verifier('Espace créé puis validé', $espace->fresh()->statut === 'valide');

        // ─── Photos ───────────────────────────────────────────────────────────
        app(PhotoEspaceService::class)->ajouter($espace, [$this->imageTest('jpg'), $this->imageTest('png')]);
        $photos = $espace->photos()->get();
        $this->fichiers = $photos->pluck('chemin')->all();
        $disque = Storage::disk(config('bookspace.photos_disk', 'public'));
        $this->verifier('2 photos converties et enregistrées', $photos->count() === 2 && $photos->every(fn ($p) => $disque->exists($p->chemin)),
            $photos->pluck('chemin')->implode(', '));

        $url = $disque->url($photos->first()->chemin);
        try {
            $reponse = Http::timeout(15)->get($url);
            $this->verifier('Photo servie publiquement', $reponse->ok() && str_starts_with((string) $reponse->header('Content-Type'), 'image/'),
                "{$reponse->status()} {$reponse->header('Content-Type')} {$url}");
        } catch (Throwable $e) {
            $this->echec('Photo servie publiquement', $e->getMessage());
        }

        // ─── Réservation + paiement ───────────────────────────────────────────
        $debut = CarbonImmutable::now()->addDays(2)->setTime(10, 0);
        $reservation = app(ReservationService::class)->creer($client, $espace, $debut, 2);
        $this->verifier('Réservation créée (en attente, 10 000 FCFA, acompte 30 %)',
            $reservation->statut === 'en_attente' && (int) $reservation->prix_total === 10000 && (int) $reservation->montant_acompte === 3000,
            "statut={$reservation->statut} total={$reservation->prix_total} acompte={$reservation->montant_acompte}");

        try {
            app(ReservationService::class)->creer($client, $espace, $debut, 1);
            $this->echec('Double réservation refusée', 'le même créneau a été accepté deux fois');
        } catch (Throwable) {
            $this->ok('Double réservation refusée');
        }

        app(PaiementService::class)->initier($reservation, 'yenga', $client->telephone);
        $reservation = $reservation->fresh();
        $this->verifier('Paiement simulé : réservation confirmée', $reservation->statut === 'confirmee', "statut={$reservation->statut}");
        $this->verifier('Paiement enregistré comme validé', $reservation->paiements()->where('statut', 'valide')->exists());
        $this->verifier('Gérant notifié de la réservation',
            DB::table('app_notifications')->where('user_id', $gerantUser->id)->where('type', 'nouvelle_reservation')->exists());

        // ─── Pages de chaque rôle ─────────────────────────────────────────────
        $photo = basename($photos->first()->chemin);
        $this->page($http, null, "/espaces/{$espace->id}", 'Fiche publique de l\'espace (avec photo)', $photo);
        $this->page($http, $client, '/reservations', 'Client : mes réservations', $espace->nom);
        $this->page($http, $client, "/reservations/{$reservation->id}", 'Client : détail de la réservation', $reservation->reference);
        $this->page($http, $client, '/notifications', 'Client : notifications');
        $this->page($http, $gerantUser, '/gerant', 'Gérant : tableau de bord');
        $this->page($http, $gerantUser, '/gerant/espaces', 'Gérant : mes espaces', $espace->nom);
        $this->page($http, $gerantUser, "/gerant/espaces/{$espace->id}", 'Gérant : gestion de l\'espace (avec photo)', $photo);
        $this->page($http, $gerantUser, '/gerant/reservations', 'Gérant : réservations');
        $this->page($http, $admin, '/admin', 'Admin : tableau de bord');
        $this->page($http, $admin, '/admin/validations', 'Admin : validations');
        $this->page($http, $admin, '/admin/gerants', 'Admin : gérants et versements');
    }

    private function page(Kernel $http, ?User $user, string $uri, string $libelle, ?string $attendu = null): void
    {
        $requete = Request::create(rtrim((string) config('app.url'), '/') . $uri, 'GET');
        // Session et garde neuves à chaque page : sinon la session du compte
        // précédent (empreinte du mot de passe) déconnecte le suivant.
        app('session')->forgetDrivers();
        Auth::forgetGuards();
        if ($user) {
            Auth::guard('web')->setUser($user);
        }

        $reponse = $http->handle($requete);
        $http->terminate($requete, $reponse);
        $contenu = (string) $reponse->getContent();
        $erreur = property_exists($reponse, 'exception') && $reponse->exception
            ? $reponse->exception::class . ': ' . $reponse->exception->getMessage()
            : '';

        $this->verifier($libelle,
            $reponse->getStatusCode() === 200 && ($attendu === null || str_contains($contenu, $attendu)),
            "{$reponse->getStatusCode()} {$uri}" . ($attendu && ! str_contains($contenu, $attendu) ? " (« {$attendu} » absent)" : '') . ($erreur ? " {$erreur}" : ''));
    }

    private function imageTest(string $format): UploadedFile
    {
        $image = imagecreatetruecolor(1600, 1200);
        imagefill($image, 0, 0, imagecolorallocate($image, 252, 78, 0));
        imagefilledrectangle($image, 200, 200, 1400, 1000, imagecolorallocate($image, 243, 187, 0));
        $chemin = tempnam(sys_get_temp_dir(), 'verif') . ".{$format}";
        $format === 'png' ? imagepng($image, $chemin) : imagejpeg($image, $chemin, 85);
        imagedestroy($image);

        return new UploadedFile($chemin, "test.{$format}", $format === 'png' ? 'image/png' : 'image/jpeg', null, true);
    }

    private function verifier(string $libelle, bool $condition, string $detail = ''): void
    {
        $condition ? $this->ok($libelle) : $this->echec($libelle, $detail);
    }

    private function ok(string $libelle): void
    {
        $this->line("  <fg=green>✓</> {$libelle}");
    }

    private function echec(string $libelle, string $detail = ''): void
    {
        $this->echecs++;
        $this->line("  <fg=red>✗</> {$libelle}" . ($detail !== '' ? " — {$detail}" : ''));
    }
}
