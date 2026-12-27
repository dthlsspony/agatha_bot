<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Пользователи бота (админские users — стандартная таблица Laravel)
        Schema::create('telegram_users', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('telegram_id')->unique();
            $table->string('username')->nullable();
            $table->string('first_name')->nullable();
            $table->boolean('daily_card_enabled')->default(true);
            $table->unsignedTinyInteger('daily_card_hour')->default(9);
            $table->boolean('stories_enabled')->default(true);
            $table->unsignedInteger('explanations_balance')->default(0);
            $table->timestamp('last_active_at')->nullable();
            $table->timestamps();
        });

        Schema::create('cards', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('number')->unique(); // 1..78
            $table->string('slug')->unique();
            $table->string('name_ru');
            $table->string('name_en');
            $table->string('arcana'); // major|wands|cups|swords|pentacles
            $table->string('rank')->nullable(); // ace|2..10|page|knight|queen|king
            $table->string('image_path')->nullable(); // cards/{slug}.jpg на диске public
            $table->text('upright_short');
            $table->text('reversed_short');
            $table->text('daily_message'); // «посыл дня»
            $table->text('story'); // история для рассылки
            $table->string('keywords'); // через запятую, для ИИ-промпта
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Лог раскладов: пользователь + вопрос + расклад + расшифровка
        Schema::create('readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('telegram_user_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('type'); // 3 или 5
            $table->text('question')->nullable();
            $table->char('hash', 64);
            $table->text('explanation_text')->nullable();
            $table->timestamp('explanation_generated_at')->nullable();
            $table->timestamps();
            $table->unique(['telegram_user_id', 'type', 'hash']);
            $table->index('created_at');
        });

        // Карты расклада: позиция, ориентация, показанное краткое значение
        Schema::create('reading_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reading_id')->constrained()->cascadeOnDelete();
            $table->foreignId('card_id')->constrained();
            $table->unsignedTinyInteger('position');
            $table->boolean('reversed');
            $table->text('meaning_snapshot');
            $table->unique(['reading_id', 'position']);
        });

        Schema::create('daily_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('telegram_user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('card_id')->constrained();
            $table->date('date');
            $table->text('message_snapshot')->nullable();
            $table->timestamps();
            $table->unique(['telegram_user_id', 'date']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('telegram_user_id')->constrained()->cascadeOnDelete();
            $table->string('provider')->default('telegram_stars');
            $table->string('telegram_payment_charge_id')->nullable()->unique();
            $table->string('invoice_payload')->nullable()->index();
            $table->unsignedInteger('amount'); // в звёздах
            $table->string('status')->default('pending'); // pending|paid|refunded
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('stories_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('telegram_user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('card_id')->constrained();
            $table->timestamp('sent_at');
            $table->index(['telegram_user_id', 'sent_at']);
        });

        Schema::create('bot_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('price_explanation_stars')->default(25);
            $table->unsignedTinyInteger('story_interval_days')->default(3);
            $table->boolean('stories_enabled')->default(true);
            $table->unsignedTinyInteger('daily_card_default_hour')->default(9);
            $table->text('daily_greeting')->nullable(); // вступление перед картой дня
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stories_log');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('daily_cards');
        Schema::dropIfExists('reading_cards');
        Schema::dropIfExists('readings');
        Schema::dropIfExists('cards');
        Schema::dropIfExists('telegram_users');
        Schema::dropIfExists('bot_settings');
    }
};
