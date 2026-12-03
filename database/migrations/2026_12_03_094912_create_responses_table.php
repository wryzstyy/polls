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
        Schema::create('responses', function (Blueprint $table) {
    $table->id();
    $table->foreignId('poll_id')->constrained()->restrictOnDelete();
    $table->foreignId('short_link_id')->constrained()->restrictOnDelete();
    $table->foreignId('form_token_id')->unique()->constrained('form_tokens')->restrictOnDelete();
    $table->dateTime('submitted_at');
    $table->unsignedInteger('duration_seconds');
    $table->boolean('is_suspicious')->default(false);
    $table->boolean('is_excluded')->default(false);
    $table->string('ip', 45);
    $table->string('user_agent', 512)->nullable();
    $table->timestamps();

    $table->index(['poll_id', 'is_excluded', 'submitted_at']);
    $table->index(['short_link_id', 'is_excluded']);
    $table->index('is_suspicious');
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('responses');
    }
};
