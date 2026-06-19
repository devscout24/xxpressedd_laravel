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
        Schema::create('vehicle_request_dealers', function (Blueprint $table) {
            $table->id();

            $table->foreignId('vehicle_request_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('dealer_profile_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->enum('status', [
                'sent',
                'viewed',
                'offered',
                'accepted',
                'rejected',
                'expired',
            ])->default('sent');

            $table->timestamp('viewed_at')->nullable();

            $table->timestamp('offer_submitted_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->unique([
                'vehicle_request_id',
                'dealer_profile_id'
            ], 'vr_dealers_req_dealer_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vehicle_request_dealers');
    }
};
