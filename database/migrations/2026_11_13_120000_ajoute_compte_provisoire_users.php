<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Compte préparé lors d'une réservation sans compte (numéro vérifié par SMS) :
 * pas encore de mot de passe choisi. Repasse à false dès qu'un mot de passe
 * est défini (voir User::booted).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('compte_provisoire')->default(false)->after('role');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('compte_provisoire');
        });
    }
};
