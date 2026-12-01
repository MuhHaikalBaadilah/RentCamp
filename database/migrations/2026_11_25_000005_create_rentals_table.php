<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rentals', function (Blueprint $table) {
            $table->id();
            $table->string('rental_code', 30)->unique();
            $table->foreignId('renter_id')->constrained('renters');
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete(); // petugas/admin pemroses
            $table->date('rental_date');
            $table->date('due_date');
            $table->date('returned_date')->nullable();
            $table->unsignedBigInteger('total_amount')->default(0);
            $table->unsignedBigInteger('fine_amount')->default(0);
            $table->string('status', 20)->default('active'); // active | returned | late | cancelled
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rentals');
    }
};
