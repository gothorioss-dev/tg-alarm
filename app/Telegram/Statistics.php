<?php

namespace App\Telegram;

use App\Address\CityRegistry;
use App\Models\Address;
use App\Models\ChannelPost;
use App\Models\Chat;
use App\Models\City;
use App\Models\SourceState;
use App\Models\Subscription;
use App\Sources\SourceRegistry;
use Carbon\CarbonImmutable;

/**
 * Aggregated numbers for the admin, without personal data.
 *
 * @phpstan-type Stats array{
 *     total: int, active: int, unsubscribed: int, blocked: int, several: int,
 *     new: int, reminders: int, silent: int, queues: array<string, int>,
 *     address_chats: int, addresses: int, cities: array<string, int>, unknown_houses: int,
 *     posts_failed: int, posts_pending: int,
 *     sources: list<array{label: string, failing: bool, succeeded_at: ?CarbonImmutable}>
 * }
 */
final class Statistics
{
    public function __construct(private SourceRegistry $sources, private CityRegistry $registry) {}

    /** @return Stats */
    public function collect(): array
    {
        $active = fn () => Chat::query()->where('active', true)->whereHas('subscriptions');
        $states = SourceState::query()->get()->keyBy('source');
        $codes = City::query()->pluck('code', 'id');

        return [
            'total' => Chat::query()->count(),
            'active' => $active()->count(),
            'unsubscribed' => Chat::query()->where('active', true)->whereDoesntHave('subscriptions')->count(),
            'blocked' => Chat::query()->where('active', false)->count(),
            'several' => $active()->has('subscriptions', '>', 1)->count(),
            'new' => Chat::query()->where('created_at', '>=', now()->subDays(7))->count(),
            'reminders' => $active()->whereNotNull('remind_minutes')->count(),
            'silent' => $active()->where('silent', true)->count(),
            'queues' => Subscription::query()->whereIn('chat_id', $active()->select('id'))
                ->selectRaw('queue, count(*) as total')->groupBy('queue')->orderBy('queue')
                ->pluck('total', 'queue')->map(fn ($total) => (int) $total)->all(),
            'address_chats' => Address::query()->distinct()->count('chat_id'),
            'addresses' => Address::query()->count(),
            'cities' => Address::query()->selectRaw('city_id, count(*) as total')->groupBy('city_id')->pluck('total', 'city_id')
                ->mapWithKeys(fn ($total, $id) => [$this->registry->name((string) ($codes[$id] ?? $id)) => (int) $total])
                ->sortKeys()->all(),
            'unknown_houses' => Address::query()->where('house_known', false)->count(),
            'posts_failed' => ChannelPost::query()->where('status', ChannelPost::FAILED)->count(),
            'posts_pending' => ChannelPost::query()->where('status', ChannelPost::PENDING)->count(),
            'sources' => array_map(fn (string $key) => [
                'label' => $this->sources->label($key),
                'failing' => ($states[$key]->failures ?? 0) > 0,
                'succeeded_at' => $states[$key]->succeeded_at ?? null,
            ], $this->sources->keys()),
        ];
    }
}
