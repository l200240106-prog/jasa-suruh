<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('freelancer_categories')) {
            return;
        }

        Schema::create('freelancer_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('freelancer_profile_id')
                ->constrained('freelancer_profiles')
                ->cascadeOnDelete();
            $table->foreignId('category_id')
                ->constrained('categories')
                ->cascadeOnDelete();
            $table->unsignedInteger('start_price')->nullable();
            $table->string('experience')->nullable();
            $table->timestamps();

            $table->unique(['freelancer_profile_id', 'category_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('freelancer_categories');
    }
};
