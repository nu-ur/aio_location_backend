<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hebergements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('titre');
            $table->string('adresse');
            $table->decimal('prix_par_nuit', 10, 2);
            $table->decimal('note', 3, 2)->nullable();
            $table->unsignedInteger('nb_avis')->default(0);
            $table->string('image')->nullable();
            $table->boolean('en_vedette')->default(false);
            $table->string('type');
            $table->unsignedInteger('lits');
            $table->unsignedInteger('salles_de_bain');
            $table->unsignedInteger('nb_voyageurs');
            $table->text('description')->nullable();
            $table->json('equipements')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hebergements');
    }
};
