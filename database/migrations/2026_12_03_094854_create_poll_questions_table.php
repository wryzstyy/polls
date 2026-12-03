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
            Schema::create('poll_questions', function (Blueprint $table) {
        $table->id();
        $table->foreignId('poll_id')->constrained()->cascadeOnDelete();
        $table->enum('type', ['single', 'multiple', 'scale', 'text']);
        $table->string('text', 255);
        $table->boolean('is_required')->default(true);
        $table->unsignedSmallInteger('position');
        $table->unsignedTinyInteger('scale_max')->nullable();
        $table->unsignedTinyInteger('min_choices')->nullable();
        $table->unsignedTinyInteger('max_choices')->nullable();
        $table->timestamps();

        $table->index(['poll_id', 'position']);
    });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('poll_questions');
    }
};
