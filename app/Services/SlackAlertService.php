<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SlackAlertService
{
    private ?string $webhookUrl;

    public function __construct()
    {
        $this->webhookUrl = config('services.slack.webhook_url');
    }

    /**
     * إرسال إشعار خطأ إلى قناة Slack.
     */
    public function sendError(string $title, string $message, string $color = 'danger'): void
    {
        if (empty($this->webhookUrl)) {
            Log::warning('Slack webhook URL غير موجود، لم يتم إرسال الإشعار.');
            return;
        }

        try {
            Http::timeout(5)->post($this->webhookUrl, [
                'attachments' => [
                    [
                        'color' => $color,
                        'title' => $title,
                        'text'  => $message,
                        'fields' => [
                            [
                                'title' => 'التطبيق',
                                'value' => config('app.name'),
                                'short' => true,
                            ],
                            [
                                'title' => 'البيئة',
                                'value' => app()->environment(),
                                'short' => true,
                            ],
                        ],
                        'footer' => 'FNDS Monitoring',
                        'ts' => now()->timestamp,
                    ],
                ],
            ]);

            Log::info('تم إرسال إشعار Slack بنجاح.');
        } catch (\Throwable $e) {
            Log::error('فشل إرسال إشعار Slack: ' . $e->getMessage());
        }
    }
}