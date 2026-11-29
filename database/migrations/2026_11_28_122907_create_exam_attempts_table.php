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
        Schema::create('exam_attempts', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('participant_name');
            $table->json('question_ids');
            $table->json('answers')->nullable();
            $table->json('flags')->nullable();
            $table->unsignedSmallInteger('twk_score')->nullable();
            $table->unsignedSmallInteger('tiu_score')->nullable();
            $table->unsignedSmallInteger('tkp_score')->nullable();
            $table->timestamp('started_at');
            $table->timestamp('deadline_at');
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exam_attempts');
    }
};
