<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('negotiations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('freelancer_profile_id')->constrained('freelancer_profiles')->restrictOnDelete();
            $table->string('status', 20)->default('open')->index();
            $table->unsignedInteger('last_offer')->nullable();
            $table->foreignId('last_offer_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('agreed_price')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->unique(['order_id', 'freelancer_profile_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('negotiations');
    }
};
