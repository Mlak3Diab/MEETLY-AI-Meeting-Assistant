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
        Schema::create('users', function (Blueprint $table) {
            $table->id(); // PK
            $table->string('name');
            $table->string('email')->unique(); // يجب أن يكون البريد الإلكتروني فريدًا
            $table->timestamp('email_verified_at')->nullable(); // عمود افتراضي لـ Laravel
            $table->string('password');
            $table->rememberToken(); // عمود افتراضي لـ Laravel لتذكر تسجيل الدخول
            $table->timestamps(); // created_at و updated_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
