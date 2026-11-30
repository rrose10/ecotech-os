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

    /** Send a file (for example a PDF) to a chat. */
    public static function sendDocument(string|int $chatId, string $path, ?string $caption = null): bool
    {
        $token = self::token();
        self::$lastError = null;

        if (!$token || !is_file($path)) {
            return false;
        }

        try {
            $response = Http::timeout(60)->attach('document', file_get_contents($path), basename($path))
                ->post("https://api.telegram.org/bot{$token}/sendDocument", array_filter([
                    'chat_id' => $chatId,
                    'caption' => $caption,
                ]));

            if ($response->successful() && $response->json('ok')) {
                return true;
            }

            self::$lastError = 'Telegram answered ' . $response->status() . ': ' . ($response->json('description') ?? 'no details');

            return false;
        } catch (\Throwable $e) {
            self::$lastError = 'Could not send the file (' . class_basename($e) . ')';
            report($e);

            return false;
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

    public const REPORT_USERS = 'telegram_report_user_ids';

    /** User ids picked in Settings to receive system reports (empty = every connected Super Admin). */
    public static function reportUserIds(): array
    {
        return collect(explode(',', (string) Setting::get(self::REPORT_USERS)))
            ->map(fn ($v) => (int) trim($v))->filter()->values()->all();
    }

    /**
     * Private message for system reports such as the monthly accounts PDFs (never the group).
     * Goes to the people picked in Settings; if nobody is picked, to every Super Admin who connected Telegram.
     */
    public static function notifyOwners(string $text): void
    {
        if (!self::configured()) {
            return;
        }

        $ids = self::reportUserIds();

        \App\Models\User::whereNotNull('telegram_chat_id')
            ->when($ids, fn ($q) => $q->whereIn('id', $ids), fn ($q) => $q->where('role', 'super_admin'))
            ->get()
            ->each(fn ($u) => self::send($u->telegram_chat_id, $text));
    }

    /** Same people as notifyOwners(), but sends files (PDFs) instead of text. */
    public static function notifyOwnersFiles(array $paths, ?string $caption = null): void
    {
        if (!self::configured()) {
            return;
        }

        $ids = self::reportUserIds();

        \App\Models\User::whereNotNull('telegram_chat_id')
            ->when($ids, fn ($q) => $q->whereIn('id', $ids), fn ($q) => $q->where('role', 'super_admin'))
            ->get()
            ->each(function ($u) use ($paths, $caption) {
                foreach ($paths as $i => $path) {
                    self::sendDocument($u->telegram_chat_id, $path, $i === 0 ? $caption : null);
                }
            });
    }
}
