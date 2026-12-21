<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * An in-app notification. Only a translation key, its parameters, and a link
 * are stored, so the text follows the reader's language and never copies
 * chat messages or files.
 */
class ActivityNotification extends Notification
{
    /**
     * @param  string  $message  key under `notifications.messages` in resources/js/lang
     * @param  array<string, string|int>  $params
     */
    public function __construct(
        public readonly string $message,
        public readonly array $params = [],
        public readonly ?string $url = null,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array{message: string, params: array<string, string|int>, url: string|null}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'message' => $this->message,
            'params' => $this->params,
            'url' => $this->url,
        ];
    }
}
