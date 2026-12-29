<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Connexion avec Google : identifiant Google relié au compte, et code SMS qui prouve le numéro. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('google_id')->nullable()->unique()->after('email');
        });
        Schema::table('codes_verification', function (Blueprint $table) {
            $table->enum('objet', ['reinitialisation', 'changement_telephone', 'reservation', 'google'])->change();
        });
    }

    public function down(): void
    {
        Schema::table('codes_verification', function (Blueprint $table) {
            $table->enum('objet', ['reinitialisation', 'changement_telephone', 'reservation'])->change();
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['google_id']);
            $table->dropColumn('google_id');
        });
    }
};
