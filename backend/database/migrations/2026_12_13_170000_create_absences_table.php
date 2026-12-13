<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('absences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etudiant_id')->constrained('etudiants')->restrictOnDelete();
            $table->foreignId('element_module_id')->constrained('element_modules')->restrictOnDelete();
            $table->foreignId('enseignant_id')->constrained('enseignants')->restrictOnDelete();
            $table->date('date');
            $table->string('seance', 20);
            $table->boolean('justifiee')->default(false);
            $table->timestamps();

            // ma ytsjjlch nefs l-ghyab jouj merrat
            $table->unique(['etudiant_id', 'element_module_id', 'date', 'seance'], 'absence_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('absences');
    }
};