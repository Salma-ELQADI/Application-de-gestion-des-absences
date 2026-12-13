<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('admin')->after('password');   // admin | chef_departement
            $table->foreignId('departement_id')->nullable()->after('role')
                  ->constrained('departements')->nullOnDelete();           // département du chef
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('departement_id');
            $table->dropColumn('role');
        });
    }
};
