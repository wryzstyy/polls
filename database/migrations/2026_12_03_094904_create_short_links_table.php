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
        Schema::create('short_links', function (Blueprint $table) {
    $table->id();
    $table->foreignId('poll_id')->constrained()->restrictOnDelete();
    $table->string('code', 6)->collation('utf8mb4_bin')->unique();
    $table->string('name', 64);
    $table->unsignedInteger('max_completions')->nullable();
    $table->dateTime('expires_at')->nullable();
    $table->boolean('is_active')->default(true);
    $table->unsignedInteger('visits_count')->default(0);
    $table->softDeletes();
    $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('short_links');
    }
};
