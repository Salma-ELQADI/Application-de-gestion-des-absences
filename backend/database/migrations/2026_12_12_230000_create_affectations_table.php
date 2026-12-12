<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('affectations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enseignant_id')->constrained('enseignants')->cascadeOnDelete();
            $table->foreignId('element_module_id')->constrained('element_modules')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['enseignant_id', 'element_module_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('affectations');
    }
};
