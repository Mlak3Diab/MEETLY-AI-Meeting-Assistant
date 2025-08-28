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
        Schema::create('meetings', function (Blueprint $table) {
            $table->id();
            $table->string('meet_id')->unique()->comment('Unique ID from Google Meet URL')->nullable();
            $table->timestamp('last_heartbeat_at')->nullable();
            $table->string('title');
            $table->integer('duration')->nullable();
            $table->date('meeting_date');
            $table->integer('number_of_speakers')->default(0);
            $table->enum('status', ['active', 'complete'])->default('active');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('meetings');
    }
};
