<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('etudiant_groupe', function (Blueprint $table) {
            $table->foreignId('etudiant_id')->constrained('etudiants')->cascadeOnDelete();
            $table->foreignId('groupe_id')->constrained('groupes')->cascadeOnDelete();
            $table->primary(['etudiant_id', 'groupe_id']);   // évite les doublons
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('etudiant_groupe');
    }
};
