<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tracker_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tracker_device_id')->constrained('tracker_devices')->restrictOnDelete();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->decimal('altitude_m', 9, 2)->nullable();
            $table->decimal('speed_kmh', 8, 2)->nullable();
            $table->unsignedSmallInteger('satellites')->nullable();
            $table->decimal('hdop', 6, 2)->nullable();
            $table->boolean('gps_fix');
            $table->string('source', 16);
            $table->timestamp('recorded_at');
            $table->timestamp('received_at');
            $table->timestamps();

            $table->index(['tracker_device_id', 'recorded_at']);
            $table->index(['tracker_device_id', 'received_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tracker_locations');
    }
};
