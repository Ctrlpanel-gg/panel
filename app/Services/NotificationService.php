<?php

namespace App\Services;

use App\Classes\HtmlSanitizer;
use App\Models\User;
use App\Notifications\DynamicNotification;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Notification;

class NotificationService
{
    /**
     * Placeholders supported in notification titles and content.
     * CtrlPanel stores the username in the users.name column, so
     * {{user.username}} and {{user.name}} are the same value.
     * Unknown placeholders are left untouched.
     *
     * @return array<int, string>
     */
    public static function availablePlaceholders(): array
    {
        return [
            '{{user.username}}',
            '{{user.name}}',
            '{{user.email}}',
            '{{user.id}}',
            '{{user.pterodactyl_id}}',
            '{{user.credits}}',
        ];
    }

    /**
     * Replace {{user.*}} placeholders with the given user's details.
     * Each recipient gets their own values, so this must be called
     * once per user, not once for the whole notification.
     */
    public function replacePlaceholders(string $text, User $user): string
    {
        $name = (string) $user->name;
        $email = (string) $user->email;
        $id = (string) $user->id;
        $pterodactylId = (string) ($user->pterodactyl_id ?? '');
        $credits = (string) $user->credits;

        return str_replace(
            [
                '{{user.username}}',
                '{{ user.username }}',
                '{{user.name}}',
                '{{ user.name }}',
                '{{user.email}}',
                '{{ user.email }}',
                '{{user.id}}',
                '{{ user.id }}',
                '{{user.pterodactyl_id}}',
                '{{ user.pterodactyl_id }}',
                '{{user.credits}}',
                '{{ user.credits }}',
            ],
            [
                $name,
                $name,
                $name,
                $name,
                $email,
                $email,
                $id,
                $id,
                $pterodactylId,
                $pterodactylId,
                $credits,
                $credits,
            ],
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
