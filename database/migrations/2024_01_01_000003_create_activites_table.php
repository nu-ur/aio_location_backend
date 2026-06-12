<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('titre');
            $table->string('ville');
            $table->text('description')->nullable();
            $table->decimal('prix', 10, 2);
            $table->string('duree');
            $table->string('lieu');
            $table->string('image')->nullable();
            $table->string('categorie');
            $table->decimal('note', 3, 2)->nullable();
            $table->string('difficulte');
            $table->json('horaires')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activites');
    }
};
