<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rental_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rental_id')->constrained('rentals')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('items'); // restrict: barang yang pernah disewa tidak bisa dihapus
            $table->unsignedInteger('qty');
            $table->unsignedInteger('daily_rate');              // tarif saat disewa (snapshot)
            $table->unsignedBigInteger('subtotal');
            $table->string('return_condition', 20)->nullable(); // baik | rusak | hilang
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rental_items');
    }
};
