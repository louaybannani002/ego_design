<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->foreignId('design_id')->constrained()->cascadeOnDelete();
            $table->string('customer_name');
            $table->string('phone');
            $table->string('email')->nullable();
            $table->string('city');
            $table->string('address');
            $table->string('shoe_size');
            $table->unsignedTinyInteger('quantity')->default(1);
            $table->unsignedInteger('total_millimes'); // price in TND millimes
            $table->string('payment_method')->default('cod');
            $table->string('status')->default('pending'); // pending | in_production | shipped | delivered | cancelled
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
