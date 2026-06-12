<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('titre');
            $table->string('adresse');
            $table->decimal('prix_par_jour', 10, 2);
            $table->decimal('note', 3, 2)->nullable();
            $table->unsignedInteger('nb_avis')->default(0);
            $table->string('image')->nullable();
            $table->boolean('en_vedette')->default(false);
            $table->string('type');
            $table->string('carburant');
            $table->string('transmission');
            $table->unsignedInteger('sieges');
            $table->text('description')->nullable();
            $table->json('options')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicules');
    }
};
