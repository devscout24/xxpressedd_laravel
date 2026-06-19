<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('vin_number')->nullable();

            $table->year('year');

            $table->string('make');

            $table->string('model');

            $table->unsignedInteger('current_mileage');

            $table->enum('vehicle_type', [
                'car',
                'suv',
                'truck',
                'luxury',
                'commercial'
            ])->default('car');

            $table->enum('vehicle_condition', [
                'excellent',
                'good',
                'fair',
                'poor'
            ]);

            $table->text('additional_note')->nullable();

            $table->enum('status', [
                'active',
                'sold',
                'archived'
            ])->default('active');

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
