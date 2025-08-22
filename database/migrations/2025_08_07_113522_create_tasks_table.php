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
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meeting_id')->constrained('meetings')->onDelete('cascade');
            $table->string('task_description');
            $table->foreignId('assigned_to')->constrained('users')->onDelete('cascade');

//            $table->string('assigned_to')->nullable();
            $table->string('deadline')->nullable();
            $table->boolean('is_completed')->default(false);
            $table->json('raw_ai_data')->nullable()->comment('Store the raw AI output for auditing purposes');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
