<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Card;
use App\Models\DailyCard;
use App\Models\Payment;
use App\Models\Reading;
use App\Models\ReadingCard;
use App\Models\TelegramUser;
use App\Services\PythonClient;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class MiniAppController extends Controller
{
    public function __construct(private readonly PythonClient $python)
    {
    }

    private function user(Request $request): TelegramUser
    {
        return $request->attributes->get('tg_user');
    }

    private function cardPayload(Card $card, int $position, bool $reversed): array
    {
        return [
            'position' => $position,
            'number' => $card->number,
            'slug' => $card->slug,
            'name_ru' => $card->name_ru,
            'name_en' => $card->name_en,
            'arcana' => $card->arcana,
            'reversed' => $reversed,
            'image_url' => $card->imageUrl(),
            'meaning_short' => $card->shortMeaning($reversed),
        ];
    }

    /** GET /api/miniapp/me */
    public function me(Request $request): JsonResponse
    {
        $user = $this->user($request);
        $price = (int) \App\Models\BotSetting::current()->price_explanation_stars;

        return response()->json([
            'user' => [
                'telegram_id' => $user->telegram_id,
                'first_name' => $user->first_name,
                'username' => $user->username,
                'explanations_balance' => $user->explanations_balance,
                'daily_card_enabled' => $user->daily_card_enabled,
                'daily_card_hour' => $user->daily_card_hour,
                'stories_enabled' => $user->stories_enabled,
            ],
            'price_explanation_stars' => $price,
        ]);
    }

    /** POST /api/miniapp/reading {type: 3|5, question?: string} */
    public function reading(Request $request): JsonResponse
    {
        $request->validate([
            'type' => 'required|integer|in:3,5',
            'question' => 'nullable|string|max:500',
        ]);

        /** @var TelegramUser $user */
        $user = $this->user($request);
        $type = (int) $request->input('type');
        $question = trim((string) $request->input('question', ''));

        try {
            $spread = $this->python->reading($user->telegram_id, $type, $question);
        } catch (ConnectionException|RuntimeException $e) {
            return response()->json(['error' => 'service_unavailable'], 503);
        }

        $cards = $spread['cards'] ?? [];
        $hash = $spread['hash'] ?? null;
        if ($hash === null || count($cards) !== $type) {
            return response()->json(['error' => 'bad_service_response'], 502);
        }

        // Идемпотентно: один пользователь/день/тип = один расклад, вопрос обновляется
        $reading = Reading::query()->firstOrCreate(
            ['telegram_user_id' => $user->id, 'type' => $type, 'hash' => $hash],
            ['question' => $question !== '' ? $question : null]
        );
        if ($question !== '' && (string) $reading->question !== $question) {
            $reading->question = $question;
            $reading->save();
        }

        $payload = [];
        foreach ($cards as $item) {
            $card = Card::query()->where('slug', $item['slug'])->firstOrFail();
            ReadingCard::query()->updateOrCreate(
                ['reading_id' => $reading->id, 'position' => $item['position']],
                [
                    'card_id' => $card->id,
                    'reversed' => (bool) $item['reversed'],
                    'meaning_snapshot' => $item['meaning_short'],
                ]
            );
            $payload[] = $this->cardPayload($card, (int) $item['position'], (bool) $item['reversed']);
        }

        return response()->json([
            'reading_id' => $reading->id,
            'type' => $type,
            'date' => $spread['date'] ?? null,
            'question' => $reading->question,
            'cards' => $payload,
        ]);
    }

    /** GET /api/miniapp/history — прошлые расклады пользователя */
    public function history(Request $request): JsonResponse
    {
        $user = $this->user($request);

        $readings = Reading::query()
            ->where('telegram_user_id', $user->id)
            ->with('cards.card')
            ->latest()
            ->limit(50)
            ->get();

        return response()->json([
            'readings' => $readings->map(fn (Reading $r) => [
                'id' => $r->id,
                'type' => $r->type,
                'question' => $r->question,
                'has_explanation' => $r->explanation_text !== null,
                'created_at' => $r->created_at->format('d.m.Y H:i'),
                'cards' => $r->cards->map(fn (ReadingCard $rc) => [
                    'position' => $rc->position,
                    'slug' => $rc->card->slug,
                    'name_ru' => $rc->card->name_ru,
                    'reversed' => $rc->reversed,
                    'image_url' => $rc->card->imageUrl(),
                    'meaning_short' => $rc->meaning_snapshot,
                ])->values(),
            ]),
        ]);
    }

    /** GET /api/miniapp/card-of-day */
    public function cardOfDay(Request $request): JsonResponse
    {
        /** @var TelegramUser $user */
        $user = $this->user($request);

        try {
            $result = $this->python->cardOfDay($user->telegram_id);
        } catch (ConnectionException|RuntimeException $e) {
            return response()->json(['error' => 'service_unavailable'], 503);
        }

        $card = Card::query()->where('slug', $result['card']['slug'] ?? '')->firstOrFail();
        $reversed = (bool) ($result['card']['reversed'] ?? false);
        $date = $result['date'] ?? now()->toDateString();

        DailyCard::query()->updateOrCreate(
            ['telegram_user_id' => $user->id, 'date' => $date],
            [
                'card_id' => $card->id,
                'message_snapshot' => $result['card']['daily_message'] ?? $card->daily_message,
            ]
        );

        return response()->json([
            'date' => $date,
            'card' => $this->cardPayload($card, 0, $reversed),
            'daily_message' => $result['card']['daily_message'] ?? $card->daily_message,
        ]);
    }

    /** POST /api/miniapp/explanations/purchase */
    public function purchase(Request $request): JsonResponse
    {
        /** @var TelegramUser $user */
        $user = $this->user($request);
        $price = (int) \App\Models\BotSetting::current()->price_explanation_stars;

        $payload = 'exp:'.$user->id.':'.now()->timestamp.':'.Str::random(8);

        Payment::query()->create([
            'telegram_user_id' => $user->id,
            'provider' => 'telegram_stars',
            'invoice_payload' => $payload,
            'amount' => $price,
            'status' => Payment::STATUS_PENDING,
        ]);

        try {
            $result = $this->python->invoiceLink($user->telegram_id, $price, $payload);
        } catch (ConnectionException|RuntimeException $e) {
            return response()->json(['error' => 'service_unavailable'], 503);
        }

        $url = $result['invoice_url'] ?? null;
        if (! is_string($url) || $url === '') {
            return response()->json(['error' => 'invoice_failed'], 502);
        }

        return response()->json([
            'invoice_url' => $url,
            'price_explanation_stars' => $price,
            'payload' => $payload,
        ]);
    }

    /** POST /api/miniapp/explanation {reading_id} */
    public function explanation(Request $request): JsonResponse
    {
        $request->validate(['reading_id' => 'required|integer']);

        /** @var TelegramUser $user */
        $user = $this->user($request);

        /** @var Reading|null $reading */
        $reading = Reading::query()
            ->where('telegram_user_id', $user->id)
            ->with('cards.card')
            ->find($request->integer('reading_id'));

        if ($reading === null) {
            return response()->json(['error' => 'not_found'], 404);
        }

        // Уже оплачено ранее — отдаём из кэша бесплатно
        if ($reading->explanation_text !== null) {
            return response()->json(['explanation' => $reading->explanation_text, 'cached' => true]);
        }

        $price = (int) \App\Models\BotSetting::current()->price_explanation_stars;

        // Атомарное списание объяснения с баланса
        $decremented = DB::update(
            'UPDATE telegram_users SET explanations_balance = explanations_balance - 1 WHERE id = ? AND explanations_balance > 0',
            [$user->id]
        );

        if ($decremented === 0) {
            return response()->json([
                'error' => 'need_payment',
                'price_explanation_stars' => $price,
                'explanations_balance' => $user->fresh()->explanations_balance,
            ], 402);
        }

        try {
            $cards = $reading->cards->map(fn (ReadingCard $rc) => [
                'position' => $rc->position,
                'name_ru' => $rc->card->name_ru,
                'name_en' => $rc->card->name_en,
                'reversed' => $rc->reversed,
                'meaning_short' => $rc->meaning_snapshot,
                'keywords' => $rc->card->keywords,
            ])->all();

            $result = $this->python->explanation($reading->question ?? '', $cards);
            $text = trim((string) ($result['explanation'] ?? ''));

            if ($text === '') {
                throw new RuntimeException('empty explanation');
            }
        } catch (Throwable $e) {
            // Возврат списания при сбое ИИ
            DB::update('UPDATE telegram_users SET explanations_balance = explanations_balance + 1 WHERE id = ?', [$user->id]);

            return response()->json(['error' => 'ai_unavailable'], 502);
        }

        $reading->explanation_text = $text;
        $reading->explanation_generated_at = now();
        $reading->save();

        return response()->json(['explanation' => $text, 'cached' => false]);
    }
}
