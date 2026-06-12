<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('set null');
            $table->enum('type', ['hebergement', 'vehicule', 'activite']);
            $table->unsignedBigInteger('item_id');
            $table->string('item_titre');
            $table->string('item_adresse');
            $table->date('date_debut');
            $table->date('date_fin');
            $table->decimal('prix_unitaire', 10, 2);
            $table->decimal('montant_total', 10, 2);
            $table->enum('statut', ['en_attente', 'confirmee', 'annulee', 'terminee'])->default('en_attente');
            $table->enum('statut_paiement', ['en_attente', 'paye', 'rembourse'])->default('en_attente');
            $table->string('nom_voyageur');
            $table->string('email_voyageur');
            $table->string('email_proprietaire');
            $table->timestamp('date_creation')->useCurrent();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
