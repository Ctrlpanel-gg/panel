<?php

namespace App\Services;

use App\Classes\HtmlSanitizer;
use App\Facades\Currency;
use App\Models\User;
use App\Notifications\DynamicNotification;
use App\Settings\GeneralSettings;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Notification;

class NotificationService
{
    /**
     * Placeholder key to value map. The key is the part between
     * the curly braces, e.g. "user.username" for "{{ user.username }}".
     *
     * @return array<string, callable(User): string>
     */
    public static function placeholders(): array
    {
        return [
            'user.username' => fn (User $user) => (string) $user->name,
            'user.email' => fn (User $user) => (string) $user->email,
            'user.credits' => fn (User $user) => Currency::formatForDisplay($user->credits),
            'credits_name' => fn () => app(GeneralSettings::class)->credits_display_name,
        ];
    }

    /**
     * Placeholder tokens shown to admins, e.g. "{{ user.username }}".
     *
     * @return array<int, string>
     */
    public static function availablePlaceholders(): array
    {
        return array_map(fn (string $key) => "{{ {$key} }}", array_keys(self::placeholders()));
    }

    /**
     * Replace placeholders (e.g. {{ user.username }}) with the given
     * user's details. User-scoped tokens get that user's values, so
     * this must be called once per user, not once for the whole
     * notification.
     * Any whitespace inside the braces is tolerated and unknown
     * placeholders are left untouched.
     */
    public function replacePlaceholders(string $text, User $user): string
    {
        $placeholders = self::placeholders();

        return preg_replace_callback(
            // /u so \s also matches non-breaking spaces; summernote stores
            // typed spaces both as U+00A0 and as literal "&nbsp;" entities.
            '/{{(?:\s|&nbsp;|\x{00A0})*([a-z_.]+)(?:\s|&nbsp;|\x{00A0})*}}/u',
            fn (array $matches) => isset($placeholders[$matches[1]])
                ? $placeholders[$matches[1]]($user)
                : $matches[0],
            $text
        );
    }

    /**
     * Build the payload for the database channel.
     *
     * @param  string  $title
     * @param  string  $content
     * @return array<string, string>
     */
    public function buildDatabaseNotification(string $title, string $content): array
    {
        return [
            'title' => $title,
            'content' => (new HtmlSanitizer())->clean($content),
        ];
    }

    /**
     * Send notification to multiple users
     */
    public function sendToUsers(Collection $users, array $via, ?array $database = null, ?MailMessage $mail = null): void
    {
        Notification::send($users, new DynamicNotification($via, $database, $mail));
    }

    /**
     * Send notification to single user
     */
    public function sendToUser(User $user, array $via, ?array $database = null, ?MailMessage $mail = null): void
    {
        $user->notify(new DynamicNotification($via, $database, $mail));
    }

    /**
     * Send database notification only
     */
    public function sendDatabaseNotification(User $user, string $title, string $content): void
    {
        $this->sendToUser($user, ['database'], ['title' => $title, 'content' => $content]);
    }

    /**
     * Send email notification only
     */
    public function sendEmailNotification(User $user, string $subject, string $content): void
    {
        $mail = (new MailMessage)
            ->subject($subject)
            ->line($content);

        $this->sendToUser($user, ['mail'], null, $mail);
    }
}
