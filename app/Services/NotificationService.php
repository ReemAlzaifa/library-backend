<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class NotificationService
{
    private const DEFAULT_PER_PAGE = 15;
    private const MAX_PER_PAGE = 50;

    public function list(User $user, array $filters): LengthAwarePaginator
    {
        $perPage = min(max((int) ($filters['per_page'] ??
 self::DEFAULT_PER_PAGE), 1), self::MAX_PER_PAGE);

        $query = Notification::query()->where('user_id', $user->id);

        if (array_key_exists('is_read', $filters) && $filters['is_read'] !== null) {
            $query->where('is_read', (bool) $filters['is_read']);
        }

        return $query->orderByDesc('id')->paginate($perPage);
    }

    public function create(User $user, string $type, array $params, array $data, ?string $bodyKey = null): Notification
    {
        $locale = in_array($user->locale, ['ar', 'en'], true) ? $user->locale : 'en';

        return Notification::create([
            'user_id' => $user->id,
            'type' => $type,
            'title' => __("notifications.{$type}.title", $params, $locale),
            'body' => $bodyKey === null
                ? __("notifications.{$type}.body", $params, $locale)
                : trans_choice("notifications.{$type}.{$bodyKey}", (int) ($params['days'] ?? 1), $params, $locale),
            'data' => $data,
            'is_read' => false,
        ]);
    }

    public function markAsRead(User $user, Notification $notification): Notification
    {
        // إشعار مستخدم ثاني = 404
        if ($notification->user_id !== $user->id) {
            abort(404);
        }

        if (! $notification->is_read) {
            $notification->update(['is_read' => true]);
        }

        return $notification;
    }
}