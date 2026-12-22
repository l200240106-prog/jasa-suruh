<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('order_recommendations')) {
            return;
        }

        Schema::create('order_recommendations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')
                ->constrained('orders')
                ->cascadeOnDelete();
            $table->foreignId('freelancer_profile_id')
                ->constrained('freelancer_profiles')
                ->cascadeOnDelete();
            $table->unsignedTinyInteger('priority_tier')->default(0);
            $table->unsignedTinyInteger('rank')->default(1);
            $table->unsignedInteger('load_count')->default(0);
            $table->string('status', 20)->default('shown');
            $table->timestamps();

            $table->unique(['order_id', 'freelancer_profile_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_recommendations');
    }
};
