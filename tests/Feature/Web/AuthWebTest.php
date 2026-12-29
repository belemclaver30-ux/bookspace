<?php

namespace Tests\Feature\Web;

use App\Livewire\Auth\Connexion;
use App\Livewire\Auth\Inscription;
use App\Livewire\Client\EspaceFiche;
use App\Models\Espace;
use App\Models\Gerant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Livewire\Livewire;
use Tests\TestCase;

class AuthWebTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_visiteur_voit_l_accueil_public_et_les_formulaires(): void
    {
        $this->get('/')->assertOk()->assertSee('BookSpace')->assertSee('Se connecter');
        $this->get('/connexion')->assertOk()->assertSeeLivewire(Connexion::class);
        $this->get('/inscription')->assertOk()->assertSeeLivewire(Inscription::class);
    }

    public function test_les_pages_protegees_renvoient_vers_la_connexion(): void
    {
        foreach (['/app', '/reservations', '/gerant', '/admin', '/profil', '/notifications'] as $url) {
            $this->get($url)->assertRedirect('/connexion');
        }
    }

    public function test_connexion_par_telephone_et_redirection_selon_le_role(): void
    {
        User::factory()->gerant()->create(['telephone' => '+22670000010']);

        // Le numéro est accepté avec ou sans espaces.
        Livewire::test(Connexion::class)
            ->set('telephone', '+226 70 00 00 10')
            ->set('password', 'password')
            ->call('connecter')
            ->assertRedirect('/gerant');

        $this->assertAuthenticated();
    }

    public function test_mauvais_mot_de_passe_refuse(): void
    {
        User::factory()->client()->create(['telephone' => '+22670000001']);

        Livewire::test(Connexion::class)
            ->set('telephone', '+22670000001')
            ->set('password', 'mauvais')
            ->call('connecter')
            ->assertHasErrors('telephone')
            ->assertNoRedirect();

        $this->assertGuest();
    }

    /** Force brute répartie sur plusieurs adresses IP : bloquée par numéro. */
    public function test_force_brute_bloquee_par_numero(): void
    {
        User::factory()->client()->create(['telephone' => '+22670000001']);

        for ($i = 1; $i <= 20; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => "10.0.0.{$i}"])
                ->postJson('/api/auth/login', ['telephone' => '+22670000001', 'password' => "essai{$i}"])
                ->assertStatus(422);
        }

        // Même avec le bon mot de passe et une nouvelle adresse : refusé.
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.1.1'])
            ->postJson('/api/auth/login', ['telephone' => '+22670000001', 'password' => 'password'])
            ->assertStatus(422)
            ->assertJsonPath('errors.telephone.0', fn ($m) => str_starts_with($m, 'Trop de tentatives'));
    }

    public function test_api_login_limite_par_adresse_ip(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/auth/login', ['telephone' => "+2267000{$i}999", 'password' => 'x']);
        }

        $this->postJson('/api/auth/login', ['telephone' => '+22670009999', 'password' => 'x'])->assertStatus(429);
    }

    public function test_entetes_de_securite(): void
    {
        $this->get('/connexion')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    /** Numéro tapé sans indicatif, avec espaces ou en 00226 : même compte. */
    public function test_numero_saisi_sous_toutes_ses_formes(): void
    {
        $this->assertSame('+22670000001', User::normaliserTelephone('70 00 00 01'));
        $this->assertSame('+22670000001', User::normaliserTelephone('00226 70-00-00-01'));
        $this->assertSame('+22670000001', User::normaliserTelephone('226 70 00 00 01'));
        $this->assertSame('+33612345678', User::normaliserTelephone('+33 6 12 34 56 78'));

        $user = User::factory()->client()->create(['telephone' => '+22670000001']);
        Livewire::test(Connexion::class)->set('telephone', '70 00 00 01')->set('password', 'password')
            ->call('connecter')->assertHasNoErrors();
        $this->assertAuthenticatedAs($user);
    }

    public function test_ancien_compte_enregistre_sans_indicatif(): void
    {
        $ancien = User::factory()->client()->create(['telephone' => '70000002']);

        Livewire::test(Connexion::class)->set('telephone', '+226 70 00 00 02')->set('password', 'password')
            ->call('connecter')->assertHasNoErrors();
        $this->assertAuthenticatedAs($ancien);

        // Impossible de recréer un compte avec le même numéro sous une autre forme.
        auth()->logout();
        Livewire::test(Inscription::class)
            ->set('name', 'Doublon')->set('telephone', '+22670000002')->set('password', 'motdepasse')->set('accepte', true)
            ->call('inscrire')
            ->assertHasErrors('telephone');
    }

    public function test_compte_desactive_refuse(): void
    {
        User::factory()->client()->create(['telephone' => '+22670000001', 'actif' => false]);

        Livewire::test(Connexion::class)
            ->set('telephone', '+22670000001')
            ->set('password', 'password')
            ->call('connecter')
            ->assertHasErrors('telephone');

        $this->assertGuest();
    }

    public function test_se_souvenir_de_moi_est_facultatif(): void
    {
        User::factory()->client()->create(['telephone' => '+22670000001', 'remember_token' => null]);
        $cookie = Auth::guard('web')->getRecallerName();

        $connecter = fn (bool $souvenir) => Livewire::test(Connexion::class)
            ->assertSet('souvenir', true)
            ->set('telephone', '+22670000001')
            ->set('password', 'password')
            ->set('souvenir', $souvenir)
            ->call('connecter')
            ->assertRedirect('/app');

        $connecter(false);
        $this->assertAuthenticated();
        $this->assertFalse(Cookie::hasQueued($cookie));

        Auth::logout();
        Cookie::flushQueuedCookies();
        $connecter(true);
        $this->assertTrue(Cookie::hasQueued($cookie));
    }

    public function test_inscription_client(): void
    {
        Livewire::test(Inscription::class)
            ->set('role', 'client')
            ->set('name', 'Konan Marcel')
            ->set('telephone', '+226 70 00 00 01')
            ->set('password', 'motdepasse')
            ->set('accepte', true)
            ->call('inscrire')
            ->assertHasNoErrors()
            ->assertRedirect('/app');

        $this->assertDatabaseHas('users', ['telephone' => '+22670000001', 'role' => 'client']);
        $this->assertAuthenticated();
    }

    /** Page publique d'un espace → « Confirmer » → connexion → retour sur la page avec le créneau choisi. */
    public function test_espace_choisi_avant_connexion_ramene_sur_sa_page_avec_le_creneau(): void
    {
        $espace = Espace::factory()->create(['nom' => 'Studio Choisi']);
        User::factory()->client()->create(['telephone' => '+22670000001']);
        $demain = now()->addDay()->toDateString();

        $this->get('/')->assertSee("/espaces/{$espace->id}", false);
        $this->get("/espaces/{$espace->id}")->assertOk()->assertSee('Studio Choisi')->assertSee('Choisir votre créneau');

        Livewire::test(EspaceFiche::class, ['espace' => $espace])
            ->call('choisirCreneau', '10:00')
            ->call('seConnecter')
            ->assertRedirect('/connexion');

        $retour = "/espaces/{$espace->id}?date={$demain}&duree=1&creneau=10%3A00#reserver";
        $this->assertSame(url($retour), session('url.intended'));
        $this->get('/connexion')->assertSee('Connectez-vous pour réserver')->assertSee('Studio Choisi');

        Livewire::test(Connexion::class)
            ->set('telephone', '+22670000001')
            ->set('password', 'password')
            ->call('connecter')
            ->assertRedirect(url($retour));
    }

    public function test_espace_choisi_avant_inscription_ramene_sur_sa_page(): void
    {
        $espace = Espace::factory()->create();

        Livewire::test(EspaceFiche::class, ['espace' => $espace])
            ->call('choisirCreneau', '10:00')
            ->call('seConnecter')
            ->assertRedirect('/connexion');
        $retour = session('url.intended');
        $this->assertStringContainsString("/espaces/{$espace->id}?", $retour);

        Livewire::test(Inscription::class)
            ->set('name', 'Konan Marcel')
            ->set('telephone', '+226 70 00 00 01')
            ->set('password', 'motdepasse')
            ->set('accepte', true)
            ->call('inscrire')
            ->assertHasNoErrors()
            ->assertRedirect($retour);
    }

    /** « Se connecter » / « Créer un compte » de l'en-tête d'une page d'espace : retour sur cette page. */
    public function test_lien_connexion_de_la_page_espace_ramene_sur_l_espace(): void
    {
        $espace = Espace::factory()->create();
        User::factory()->client()->create(['telephone' => '+22670000001']);

        $this->get("/espaces/{$espace->id}")->assertSee("/connexion?retour=%2Fespaces%2F{$espace->id}", false);

        Livewire::withQueryParams(['retour' => "/espaces/{$espace->id}"])->test(Connexion::class)
            ->set('telephone', '+22670000001')
            ->set('password', 'password')
            ->call('connecter')
            ->assertRedirect(url("/espaces/{$espace->id}"));

        // Une adresse hors des pages d'espace est ignorée (pas de redirection vers un autre site).
        auth()->logout();
        session()->forget('url.intended');
        Livewire::withQueryParams(['retour' => 'https://exemple.com'])->test(Inscription::class)
            ->set('role', 'client')
            ->set('name', 'Awa')
            ->set('telephone', '+226 70 00 00 02')
            ->set('password', 'motdepasse')
            ->set('accepte', true)
            ->call('inscrire')
            ->assertRedirect('/app');
    }

    /** La réservation est réservée aux clients : un gérant va toujours à son tableau de bord. */
    public function test_gerant_ignore_l_espace_choisi_avant_connexion(): void
    {
        $espace = Espace::factory()->create();
        User::factory()->gerant()->create(['telephone' => '+22670000010']);

        Livewire::test(EspaceFiche::class, ['espace' => $espace])->call('choisirCreneau', '10:00')->call('seConnecter');

        Livewire::test(Connexion::class)
            ->set('telephone', '+22670000010')
            ->set('password', 'password')
            ->call('connecter')
            ->assertRedirect('/gerant');
    }

    public function test_inscription_gerant_cree_un_profil_en_attente(): void
    {
        Livewire::test(Inscription::class)
            ->set('role', 'gerant')
            ->set('name', 'Awa Traoré')
            ->set('raison_sociale', 'Studio Harmonie SARL')
            ->set('telephone', '+22670000010')
            ->set('password', 'motdepasse')
            ->set('accepte', true)
            ->call('inscrire')
            ->assertRedirect('/gerant');

        $this->assertDatabaseHas('gerants', ['raison_sociale' => 'Studio Harmonie SARL', 'statut_validation' => 'en_attente']);
    }

    /** Un seul formulaire : le type de compte n'est pas présélectionné et doit être choisi. */
    public function test_inscription_demande_le_type_de_compte(): void
    {
        Livewire::test(Inscription::class)
            ->assertSet('role', '')
            ->assertSeeInOrder(['Mot de passe', 'Vous êtes', 'Créer mon compte'])
            ->assertDontSee('Nom de votre établissement')
            ->set('name', 'Awa Traoré')
            ->set('telephone', '+22670000010')
            ->set('password', 'motdepasse')
            ->set('accepte', true)
            ->call('inscrire')
            ->assertHasErrors('role')
            ->set('role', 'gerant')
            ->assertSee('Nom de votre établissement');

        $this->assertDatabaseCount('users', 0);

        Livewire::withQueryParams(['role' => 'gerant'])->test(Inscription::class)->assertSet('role', 'gerant');
    }

    public function test_inscription_exige_conditions_et_raison_sociale(): void
    {
        Livewire::test(Inscription::class)
            ->set('role', 'gerant')
            ->set('name', 'Awa Traoré')
            ->set('telephone', '+22670000010')
            ->set('password', 'motdepasse')
            ->call('inscrire')
            ->assertHasErrors(['accepte', 'raison_sociale']);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_chaque_role_est_renvoye_vers_son_espace(): void
    {
        $client = User::factory()->client()->create();
        $gerant = Gerant::factory()->valide()->create()->user;
        $admin = User::factory()->admin()->create();

        $this->actingAs($client)->get('/gerant')->assertRedirect('/app');
        $this->actingAs($client)->get('/admin')->assertRedirect('/app');
        $this->actingAs($gerant)->get('/app')->assertRedirect('/gerant');
        $this->actingAs($gerant)->get('/admin/parametres')->assertRedirect('/gerant');
        $this->actingAs($admin)->get('/gerant/espaces')->assertRedirect('/admin');

        // Un utilisateur connecté ne revoit pas l'écran d'accueil public.
        $this->actingAs($admin)->get('/')->assertRedirect('/admin');
        $this->actingAs($client)->get('/connexion')->assertRedirect('/app');
    }

    public function test_deconnexion(): void
    {
        $this->actingAs(User::factory()->client()->create())
            ->post('/deconnexion')
            ->assertRedirect('/');

        $this->assertGuest();
    }
}
