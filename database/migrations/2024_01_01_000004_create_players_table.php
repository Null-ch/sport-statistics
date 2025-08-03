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
        Schema::create('players', function (Blueprint $table) {
            $table->id();
            $table->string('first_name')->comment('Имя игрока');
            $table->string('last_name')->comment('Фамилия игрока');
            $table->string('nickname')->nullable()->comment('Псевдоним игрока');
            $table->date('birth_date')->nullable()->comment('Дата рождения');
            $table->enum('gender', ['male', 'female', 'other'])->nullable()->comment('Пол');
            $table->string('telegram_id')->nullable()->unique()->comment('ID в Telegram');
            $table->string('phone')->comment('Номер телефона');
            $table->string('email')->nullable()->unique()->comment('Email адрес');
            $table->string('avatar')->nullable()->comment('Аватар игрока');
            $table->text('bio')->nullable()->comment('Биография игрока');
            $table->json('preferences')->nullable()->comment('Предпочтения игрока');
            $table->boolean('is_active')->default(true)->comment('Активен ли игрок');
            $table->timestamps();
            
            $table->index(['first_name', 'last_name']);
            $table->index('birth_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('players');
    }
}; 