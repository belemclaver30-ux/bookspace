<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreerAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_cree_un_administrateur_avec_numero_normalise(): void
    {
        $this->artisan('bookspace:creer-admin')
            ->expectsQuestion('Nom complet', 'Admin BookSpace')
            ->expectsQuestion('Numéro de téléphone (ex. 70 00 00 00)', '70 11 22 33')
            ->expectsQuestion('Email (facultatif, Entrée pour passer)', '')
            ->expectsQuestion('Mot de passe (8 caractères minimum, rien ne s’affiche)', 'secret-solide')
            ->expectsQuestion('Confirmez le mot de passe', 'secret-solide')
            ->assertSuccessful();

        $admin = User::where('telephone', '+22670112233')->firstOrFail();
        $this->assertSame('admin', $admin->role);
        $this->assertNull($admin->email);
        $this->assertTrue(Hash::check('secret-solide', $admin->password));
    }

    public function test_refuse_un_numero_deja_utilise(): void
    {
        User::factory()->create(['telephone' => '+22670112233']);

        $this->artisan('bookspace:creer-admin')
            ->expectsQuestion('Nom complet', 'Admin')
            ->expectsQuestion('Numéro de téléphone (ex. 70 00 00 00)', '70112233')
            ->assertFailed();

        $this->assertSame(0, User::where('role', 'admin')->count());
    }

    public function test_refuse_des_mots_de_passe_differents(): void
    {
        $this->artisan('bookspace:creer-admin')
            ->expectsQuestion('Nom complet', 'Admin')
            ->expectsQuestion('Numéro de téléphone (ex. 70 00 00 00)', '70112233')
            ->expectsQuestion('Email (facultatif, Entrée pour passer)', '')
            ->expectsQuestion('Mot de passe (8 caractères minimum, rien ne s’affiche)', 'secret-solide')
            ->expectsQuestion('Confirmez le mot de passe', 'autre-chose')
            ->assertFailed();

        $this->assertSame(0, User::count());
    }
}
