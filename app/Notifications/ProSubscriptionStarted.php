<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ProSubscriptionStarted extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @return array<int, string>
     */
    public function via(User $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $rawAppName = config('app.name');
        $appName = is_string($rawAppName) ? $rawAppName : '';

        return (new MailMessage)
            ->subject(__('Welcome to :app Pro', ['app' => $appName]))
            ->greeting(__('Welcome to Pro, :name!', ['name' => $notifiable->name]))
            ->line(__('Your subscription is active. You now have access to AI autofill and AI clue generation.'))
            ->action(__('Start creating'), route('crosswords.index'))
            ->line(__('Thanks for supporting :app.', ['app' => $appName]));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(User $notifiable): array
    {
        $rawAppName = config('app.name');
        $appName = is_string($rawAppName) ? $rawAppName : '';

        return [
            'type' => 'subscription.started',
            'title' => __('Welcome to :app Pro', ['app' => $appName]),
            'body' => __('Your Pro subscription is now active.'),
            'url' => route('billing.index'),
        ];
    }
}
