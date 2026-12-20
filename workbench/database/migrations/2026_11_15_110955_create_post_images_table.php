<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('post_images', function (Blueprint $table) {
            $table->id();
            $table->string('path');
            // The owner is stored the way a host stores a polymorphic owner,
            // so the trait's lookup from the row's own columns is exercised.
            $table->string('post_type')->nullable();
            $table->unsignedBigInteger('post_id')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_images');
    }
};
