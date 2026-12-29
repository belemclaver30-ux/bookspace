<?php

namespace Tests\Feature\Web;

use App\Livewire\Auth\InscriptionGoogle;
use App\Models\Reservation;
use App\Models\User;
use App\Services\Sms\PasserelleSms;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use Laravel\Socialite\Two\User as UtilisateurGoogle;
use Livewire\Livewire;
use Tests\TestCase;

class ConnexionGoogleTest extends TestCase
{
    use RefreshDatabase;

    private string $dernierSms = '';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.google.client_id' => 'id-test', 'services.google.client_secret' => 'secret-test']);

        $sms = $this->createMock(PasserelleSms::class);
        $sms->method('envoyer')->willReturnCallback(function (string $telephone, string $message) {
            $this->dernierSms = $message;

            return true;
        });
        $this->app->instance(PasserelleSms::class, $sms);
    }

    private function retourDeGoogle(string $id = 'g-1', string $email = 'awa@gmail.com', bool $verifie = true)
    {
        $google = (new UtilisateurGoogle)
            ->setRaw(['sub' => $id, 'email_verified' => $verifie])
            ->map(['id' => $id, 'name' => 'Awa Traoré', 'email' => $email]);
        $fournisseur = \Mockery::mock(GoogleProvider::class);
        $fournisseur->shouldReceive('user')->andReturn($google);
        Socialite::shouldReceive('driver')->with('google')->andReturn($fournisseur);

        return $this->get('/auth/google/callback?code=x&state=y');
    }

    private function demanderCode(string $telephone, string $role = 'client')
    {
        return Livewire::test(InscriptionGoogle::class)
            ->assertSet('name', 'Awa Traoré')
            ->set('telephone', $telephone)
            ->set('role', $role)
            ->set('raison_sociale', $role === 'gerant' ? 'Studio Awa' : '')
            ->set('accepte', true)
            ->call('envoyerCode')
            ->assertHasNoErrors()
            ->assertSet('etape', 'code');
    }

    private function code(): string
    {
        preg_match('/\b(\d{6})\b/', $this->dernierSms, $m);

        return $m[1];
    }

    public function test_bouton_masque_sans_configuration(): void
    {
        $this->get('/connexion')->assertSee('Continuer avec Google');
        $this->get('/inscription')->assertSee('Continuer avec Google');

        config(['services.google.client_id' => '']);
        $this->get('/connexion')->assertDontSee('Continuer avec Google');
        $this->get('/auth/google')->assertRedirect('/connexion');
    }

    public function test_redirection_vers_google(): void
    {
        $lien = $this->get('/auth/google')->assertRedirect()->headers->get('Location');

        $this->assertStringStartsWith('https://accounts.google.com/', $lien);
        $this->assertStringContainsString(urlencode(url('/auth/google/callback')), $lien);
        $this->assertStringContainsString('state=', $lien);
    }

    public function test_connexion_annulee_ou_etat_invalide(): void
    {
        $this->get('/auth/google/callback?error=access_denied')->assertRedirect('/connexion');
        // Sans état en session (retour forgé) : refus, personne n'est connecté.
        $this->get('/auth/google/callback?code=x&state=faux')->assertRedirect('/connexion')->assertSessionHas('erreur_google');
        $this->assertGuest();
    }

    public function test_premiere_connexion_cree_un_compte_client(): void
    {
        $this->retourDeGoogle()->assertRedirect('/inscription/google');
        $this->assertGuest();

        $this->demanderCode('70 00 00 01')
            ->set('code', '000000')->call('terminer')->assertHasErrors('code')
            ->set('code', $this->code())->call('terminer')->assertHasNoErrors()->assertRedirect('/app');

        $user = User::sole();
        $this->assertAuthenticatedAs($user);
        $this->assertSame(['+22670000001', 'client', 'g-1', 'awa@gmail.com'], [$user->telephone, $user->role, $user->google_id, $user->email]);
        $this->assertFalse($user->compte_provisoire);
    }

    public function test_premiere_connexion_gerant_en_attente_de_validation(): void
    {
        $this->retourDeGoogle();
        $this->demanderCode('+22670000010', 'gerant')->set('code', $this->code())->call('terminer')->assertRedirect('/gerant');

        $this->assertDatabaseHas('gerants', ['raison_sociale' => 'Studio Awa', 'statut_validation' => 'en_attente']);
    }

    public function test_compte_deja_relie_se_connecte_directement(): void
    {
        $user = User::factory()->client()->create();
        $user->forceFill(['google_id' => 'g-1'])->save();

        $this->retourDeGoogle()->assertRedirect('/app');
        $this->assertAuthenticatedAs($user);
    }

    public function test_compte_desactive_refuse(): void
    {
        User::factory()->client()->create(['actif' => false])->forceFill(['google_id' => 'g-1'])->save();

        $this->retourDeGoogle()->assertRedirect('/connexion');
        $this->assertGuest();
    }

    /** Même e-mail qu'un compte existant : aucune connexion sans preuve du numéro. */
    public function test_meme_email_ne_donne_pas_acces_au_compte(): void
    {
        $victime = User::factory()->client()->create(['email' => 'awa@gmail.com']);

        $this->retourDeGoogle()->assertRedirect('/inscription/google');
        $this->assertGuest();

        $this->demanderCode('+22670000002')->set('code', $this->code())->call('terminer')->assertHasNoErrors();

        $this->assertNull($victime->fresh()->google_id);
        $this->assertNull(User::where('google_id', 'g-1')->sole()->email); // e-mail déjà pris : laissé vide
    }

    public function test_numero_d_un_compte_existant_le_relie_sans_le_modifier(): void
    {
        $user = User::factory()->client()->create(['name' => 'Nom Actuel', 'telephone' => '+22670000001']);

        $this->retourDeGoogle();
        $this->demanderCode('+22670000001', 'gerant')->set('code', $this->code())->call('terminer')->assertRedirect('/app');

        $user->refresh();
        $this->assertSame(['g-1', 'Nom Actuel', 'client'], [$user->google_id, $user->name, $user->role]);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_compte_admin_ou_deja_relie_a_un_autre_google_refuse(): void
    {
        User::factory()->admin()->create(['telephone' => '+22670000001']);
        User::factory()->client()->create(['telephone' => '+22670000002'])->forceFill(['google_id' => 'g-autre'])->save();

        $this->retourDeGoogle();
        foreach (['+22670000001', '+22670000002'] as $telephone) {
            $this->demanderCode($telephone)->set('code', $this->code())->call('terminer')->assertHasErrors('code');
        }
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['google_id' => 'g-1']);
    }

    public function test_numero_ayant_deja_reserve_ne_devient_pas_gerant(): void
    {
        $user = User::factory()->client()->create(['telephone' => '+22670000001', 'compte_provisoire' => true]);
        Reservation::factory()->create(['client_id' => $user->id]);

        $this->retourDeGoogle();
        $this->demanderCode('+22670000001', 'gerant')->set('code', $this->code())->call('terminer')->assertHasErrors('code');
        $this->assertSame('client', $user->fresh()->role);
    }

    public function test_etape_inaccessible_sans_passer_par_google(): void
    {
        $this->get('/inscription/google')->assertRedirect('/connexion');
    }
}
