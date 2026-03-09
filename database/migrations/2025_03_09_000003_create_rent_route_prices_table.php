<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rent_route_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rent_route_id')->constrained()->cascadeOnDelete();
            $table->foreignId('from_point_id')->constrained('rent_route_points')->cascadeOnDelete();
            $table->foreignId('to_point_id')->constrained('rent_route_points')->cascadeOnDelete();
            $table->decimal('price', 10, 2);
            $table->timestamps();

            $table->unique(['rent_route_id', 'from_point_id', 'to_point_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rent_route_prices');
    }
};
