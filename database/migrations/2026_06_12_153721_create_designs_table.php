<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('designs', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->string('artwork_path')->nullable();
            $table->string('preview_path')->nullable();
            $table->json('config');
            $table->string('source')->default('upload'); // upload | ai
            $table->string('status')->default('draft');  // draft | confirmed
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('designs');
    }
};
