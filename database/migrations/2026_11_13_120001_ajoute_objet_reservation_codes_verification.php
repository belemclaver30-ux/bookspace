<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Code SMS de vérification du numéro lors d'une réservation sans compte. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('codes_verification', function (Blueprint $table) {
            $table->enum('objet', ['reinitialisation', 'changement_telephone', 'reservation'])->change();
        });
    }

    public function down(): void
    {
        Schema::table('codes_verification', function (Blueprint $table) {
            $table->enum('objet', ['reinitialisation', 'changement_telephone'])->change();
        });
    }
};
