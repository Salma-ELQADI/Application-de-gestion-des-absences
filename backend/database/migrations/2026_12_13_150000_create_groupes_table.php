<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('groupes', function (Blueprint $table) {
            $table->id();
            $table->string('nom');
            $table->enum('type', ['TD', 'TP']);   // seulement ces 2 valeurs
            $table->foreignId('filiere_id')->constrained('filieres')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['filiere_id', 'type', 'nom']);   // pas deux "G1" TD dans la même filière
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('groupes');
    }
};
