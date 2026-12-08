<?php

namespace App\Jobs;

use App\Models\Webhook;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SendUserCreatedWebhook implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public array $user;

    public function __construct(array $user)
    {
        $this->user = $user;
    }

    public function handle(): void
    {
        try {
            $webhooks = Webhook::where('enabled', true)->get();
        } catch (\Throwable $e) {
            Log::warning('Webhook user created lookup failed: ' . $e->getMessage());

            return;
        }

        $genericPayload = [
            'event' => 'user.created',
            'timestamp' => now()->toIso8601String(),
            'data' => [
                'user' => [
                    'id' => $this->user['id'] ?? null,
                    'username' => $this->user['username'] ?? null,
                    'email' => $this->user['email'] ?? null,
                    'created_at' => $this->user['created_at'] ?? null,
                ],
            ],
        ];

        $discordPayload = [
            'content' => 'New user created: ' . ($this->user['username'] ?? 'Unknown')
                . ' (' . ($this->user['email'] ?? 'no email') . ')'
                . "\nUser ID: " . ($this->user['id'] ?? 'unknown')
                . "\nCreated: " . ($this->user['created_at'] ?? now()->toIso8601String()),
        ];

        foreach ($webhooks as $webhook) {
            try {
                $payload = $webhook->type === 'discord' ? $discordPayload : $genericPayload;
                $response = Http::timeout(5)->post($webhook->url, $payload);

                if ($response->failed()) {
                    Log::warning('Webhook user created failed for webhook ' . $webhook->id . ': HTTP ' . $response->status());
                }
            } catch (\Throwable $e) {
                Log::warning('Webhook user created failed for webhook ' . $webhook->id . ': ' . $e->getMessage());
            }
        }
    }
}
