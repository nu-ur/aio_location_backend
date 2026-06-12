<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hebergements', function (Blueprint $table) {
            // 'pending' = en attente de validation, 'approved' = publié, 'rejected' = refusé
            $table->enum('statut', ['pending', 'approved', 'rejected'])->default('pending')->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('hebergements', function (Blueprint $table) {
            $table->dropColumn('statut');
        });
    }
};
