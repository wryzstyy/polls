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
        Schema::create('question_options', function (Blueprint $table) {
    $table->id();
    $table->foreignId('question_id')->constrained('poll_questions')->cascadeOnDelete();
    $table->string('text', 128);
    $table->unsignedSmallInteger('position');
    $table->timestamps();

    $table->unique(['question_id', 'text']); // уникальность в вопросе без учёта регистра
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('question_options');
    }
};
