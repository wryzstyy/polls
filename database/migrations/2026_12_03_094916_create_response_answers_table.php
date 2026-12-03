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
        Schema::create('response_answers', function (Blueprint $table) {
    $table->id();
    $table->foreignId('response_id')->constrained()->cascadeOnDelete();
    $table->foreignId('question_id')->constrained('poll_questions')->restrictOnDelete();
    $table->string('question_text', 255);   // снимок
    $table->string('question_type', 16);    // снимок
    $table->unsignedSmallInteger('question_position'); // снимок
    $table->string('answer_text', 500)->nullable();    // для text
    $table->unsignedTinyInteger('scale_value')->nullable(); // для scale

    $table->unique(['response_id', 'question_id']);
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('response_answers');
    }
};
