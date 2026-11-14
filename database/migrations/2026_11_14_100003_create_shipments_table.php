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
        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->string('shipment_number', 50)->unique();
            $table->foreignId('customer_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('carrier_id')->constrained('carriers')->onDelete('restrict');
            $table->foreignId('origin_id')->constrained('locations')->onDelete('restrict');
            $table->foreignId('destination_id')->constrained('locations')->onDelete('restrict');
            $table->foreignId('current_location_id')->nullable()->constrained('locations')->nullOnDelete();
            
            $table->string('cargo_type', 50)->default('GENERAL_CARGO');
            $table->decimal('weight', 10, 2)->comment('in kg');
            $table->decimal('volume', 10, 2)->comment('in cbm');
            
            $table->dateTime('expected_departure');
            $table->dateTime('expected_arrival');
            $table->dateTime('estimated_arrival')->nullable();
            $table->dateTime('actual_departure')->nullable();
            $table->dateTime('actual_arrival')->nullable();
            
            $table->enum('current_status', [
                'CREATED',
                'BOOKED',
                'PICKED_UP',
                'IN_TRANSIT',
                'DELIVERED'
            ])->default('CREATED')->index();
            
            $table->decimal('delay_hours', 8, 2)->default(0.00);
            $table->boolean('is_delayed')->default(false)->index();
            $table->enum('delay_severity', ['LOW', 'MEDIUM', 'HIGH'])->nullable();
            $table->string('delay_reason')->nullable();
            
            $table->enum('group_scenario', ['GROUP_A', 'GROUP_B', 'GROUP_C'])->nullable()->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shipments');
    }
};
