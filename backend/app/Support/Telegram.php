<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;

/**
 * Tiny Telegram Bot API client. The bot token is kept in Settings.
 * Every call fails quietly (returns null/false) so Telegram problems
 * can never break attendance or payroll.
 */
class Telegram
{
    public const TOKEN = 'telegram_bot_token';
    public const USERNAME = 'telegram_bot_username';
    public const OFFSET = 'telegram_update_offset';
    public const GROUP = 'telegram_group_chat_id';
    public const GROUP_CODE = 'telegram_group_code';

    /** Why the last call failed (shown to the admin when saving the token). */
    public static ?string $lastError = null;

    public static function token(): ?string
    {
        return Setting::get(self::TOKEN);
    }

    public static function configured(): bool
    {
        return (bool) self::token();
    }

    public static function username(): ?string
    {
        return Setting::get(self::USERNAME);
    }

    /** Call a Bot API method. Returns the decoded "result" or null on failure. */
    public static function call(string $method, array $params = [], ?string $token = null, int $timeout = 10): mixed
    {
        $token = $token ?? self::token();
        self::$lastError = null;

        if (!$token) {
            return null;
        }

        try {
            $response = Http::timeout($timeout)->asForm()
                ->post("https://api.telegram.org/bot{$token}/{$method}", $params);

            if ($response->successful() && $response->json('ok')) {
                return $response->json('result');
            }

            self::$lastError = 'Telegram answered ' . $response->status() . ': ' . ($response->json('description') ?? 'no details');

            return null;
        } catch (\Throwable $e) {
            self::$lastError = 'This server cannot reach Telegram (' . class_basename($e) . ': ' . mb_substr($e->getMessage(), 0, 160) . ')';
            report($e);

            return null;
        }
    }

    public static function send(string|int $chatId, string $text): bool
    {
        return self::call('sendMessage', ['chat_id' => $chatId, 'text' => $text]) !== null;
    }

    /** The bot's @username for a token, or null when the token is wrong. */
    public static function botUsername(string $token): ?string
    {
        $me = self::call('getMe', [], $token);

        return is_array($me) ? ($me['username'] ?? null) : null;
    }

    public static function groupChatId(): ?string
    {
        return Setting::get(self::GROUP);
    }

    /** Secret the admin types in the group (/setgroup CODE) to pick that group. */
    public static function groupCode(): string
    {
        $code = Setting::get(self::GROUP_CODE);

        if (!$code) {
            $code = \Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(10));
            Setting::put(self::GROUP_CODE, $code);
        }

        return $code;
    }

    /**
     * Send a reminder about some team members.
     * Group set: ONE message in the group listing their names.
     * No group: a private message to each person who connected Telegram.
     *
     * @param  \Illuminate\Support\Collection<int,\App\Models\User>  $users
     */
    public static function remind($users, string $text): void
    {
        if ($users->isEmpty() || !self::configured()) {
            return;
        }

        if ($group = self::groupChatId()) {
            self::send($group, $text . "\n" . $users->map(fn ($u) => '• ' . $u->name)->implode("\n"));

            return;
        }

        foreach ($users as $user) {
            if ($user->telegram_chat_id) {
                self::send($user->telegram_chat_id, $text);
            }
        }
    }

    /**
     * Private message to every Super Admin who connected Telegram (never to the group).
     * Used for system reports such as the monthly accounts PDFs.
     */
    public static function notifyOwners(string $text): void
    {
        if (!self::configured()) {
            return;
        }

        \App\Models\User::where('role', 'super_admin')
            ->whereNotNull('telegram_chat_id')
            ->get()
            ->each(fn ($u) => self::send($u->telegram_chat_id, $text));
    }
}
