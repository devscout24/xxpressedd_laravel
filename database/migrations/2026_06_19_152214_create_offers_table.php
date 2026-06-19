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
        Schema::create('offers', function (Blueprint $table) {
            $table->id();

            $table->foreignId('vehicle_request_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('dealer_profile_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('vehicle_request_dealer_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->decimal('offer_amount', 12, 2);

            $table->text('dealer_note')->nullable();

            $table->unsignedTinyInteger('expires_in_days')
                ->default(7);

            $table->timestamp('expires_at');

            $table->enum('status', [
                'pending',
                'accepted',
                'rejected',
                'expired',
            ])->default('pending');

            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('rejected_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index([
                'vehicle_request_id',
                'dealer_profile_id'
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('offers');
    }
};
