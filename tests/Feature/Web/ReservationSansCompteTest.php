<?php

namespace Tests\Feature\Web;

use App\Livewire\Auth\Inscription;
use App\Livewire\Client\EspaceFiche;
use App\Models\Espace;
use App\Models\Reservation;
use App\Models\User;
use App\Services\ConnexionService;
use App\Services\Sms\PasserelleSms;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

/** Réservation par un visiteur sans compte : numéro vérifié par SMS, compte préparé, acompte, puis mot de passe. */
class ReservationSansCompteTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<array{0: string, 1: string}> SMS « envoyés » pendant le test */
    private array $sms = [];

    private Espace $espace;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->instance(PasserelleSms::class, new class($this->sms) implements PasserelleSms {
            public function __construct(private array &$boite) {}

            public function envoyer(string $telephone, string $message): bool
            {
                $this->boite[] = [$telephone, $message];

                return true;
            }
        });

        $this->espace = Espace::factory()->create(['tarif_horaire' => 5000]);
    }

    private function dernierCode(): string
    {
        preg_match('/\b(\d{6})\b/', end($this->sms)[1], $m);

        return $m[1];
    }

    public function test_parcours_complet_sans_compte(): void
    {
        $page = Livewire::test(EspaceFiche::class, ['espace' => $this->espace])
            ->call('choisirCreneau', '10:00')
            ->call('reserver')
            ->assertSet('etapePaiement', 'identite')
            ->assertSee('Vos coordonnées');

        $page->set('invNom', 'Awa Ouédraogo')
            ->set('invTelephone', '70 11 22 33')
            ->set('invAccepte', true)
            ->call('envoyerCode')
            ->assertHasNoErrors()
            ->assertSet('etapePaiement', 'code');

        $user = User::where('telephone', '+22670112233')->firstOrFail();
        $this->assertTrue($user->compte_provisoire);
        $this->assertSame('+22670112233', $this->sms[0][0]);
        $this->assertStringContainsString('confirmer votre réservation', $this->sms[0][1]);
        $this->assertGuest();

        $page->set('invCode', '000000')->call('validerCode')->assertHasErrors('invCode');
        $this->assertGuest();

        $page->set('invCode', $this->dernierCode())
            ->call('validerCode')
            ->assertHasNoErrors()
            ->assertSet('etapePaiement', 'paiement');

        $this->assertAuthenticatedAs($user);
        $reservation = Reservation::firstOrFail();
        $this->assertSame($user->id, $reservation->client_id);
        $this->assertSame('en_attente', $reservation->statut);

        // Paiement (driver fake) puis proposition de créer le compte.
        $page->call('payer')
            ->assertSet('etapePaiement', 'payee')
            ->assertSee('Réservation envoyée et confirmée')
            ->assertSee('Créez votre compte pour suivre votre réservation');
        $this->assertSame('confirmee', $reservation->fresh()->statut);

        $page->set('motDePasse', 'court')->call('creerCompte')->assertHasErrors('motDePasse');
        $page->set('motDePasse', 'monmotdepasse')
            ->call('creerCompte')
            ->assertHasNoErrors()
            ->assertSet('compteCree', true)
            ->assertSee('Voir ma réservation');

        $user->refresh();
        $this->assertFalse($user->compte_provisoire);
        $this->assertTrue(Hash::check('monmotdepasse', $user->password));
        $this->assertAuthenticatedAs($user);
    }

    public function test_un_numero_qui_a_deja_un_compte_doit_se_connecter(): void
    {
        User::factory()->client()->create(['telephone' => '+22670000001']);

        Livewire::test(EspaceFiche::class, ['espace' => $this->espace])
            ->call('choisirCreneau', '10:00')
            ->call('reserver')
            ->set('invNom', 'Quelqu’un')
            ->set('invTelephone', '+22670000001')
            ->set('invAccepte', true)
            ->call('envoyerCode')
            ->assertHasErrors('invTelephone')
            ->assertSet('etapePaiement', 'identite');

        $this->assertSame([], $this->sms);
    }

    public function test_conditions_et_creneau_obligatoires(): void
    {
        Livewire::test(EspaceFiche::class, ['espace' => $this->espace])
            ->call('reserver')
            ->assertHasErrors('creneau')
            ->assertSet('etapePaiement', '');

        Livewire::test(EspaceFiche::class, ['espace' => $this->espace])
            ->call('choisirCreneau', '10:00')
            ->call('reserver')
            ->set('invNom', 'Awa')
            ->set('invTelephone', '70112233')
            ->call('envoyerCode')
            ->assertHasErrors('invAccepte');

        $this->assertDatabaseCount('users', 1); // seulement le gérant de l'espace
    }

    /** Le compte préparé se récupère en prouvant le numéro (mot de passe oublié), pas par l'inscription. */
    public function test_compte_prepare_ne_se_recupere_pas_par_l_inscription(): void
    {
        $prepare = User::factory()->client()->create(['telephone' => '+22670112233', 'compte_provisoire' => true]);

        Livewire::test(Inscription::class)
            ->set('name', 'Usurpateur')
            ->set('telephone', '70112233')
            ->set('password', 'motdepasse')
            ->set('accepte', true)
            ->call('inscrire')
            ->assertHasErrors('telephone');

        try {
            app(ConnexionService::class)->verifier('70112233', 'nimportequoi', '127.0.0.1');
            $this->fail('La connexion aurait dû être refusée.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('Mot de passe oublié', $e->errors()['telephone'][0]);
        }

        // Mot de passe choisi (ex. « mot de passe oublié ») : le compte devient complet.
        $prepare->update(['password' => 'nouveaumotdepasse']);
        $this->assertFalse($prepare->fresh()->compte_provisoire);
    }
}
