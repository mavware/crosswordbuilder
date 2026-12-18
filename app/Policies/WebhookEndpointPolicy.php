<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Models\WebhookEndpoint;

class WebhookEndpointPolicy
{
    public function viewAny(): bool
    {
        return true;
    }

    public function view(User $user, WebhookEndpoint $webhookEndpoint): bool
    {
        return $user->id === $webhookEndpoint->user_id;
    }

    public function create(): bool
    {
        return true;
    }

    public function update(User $user, WebhookEndpoint $webhookEndpoint): bool
    {
        return $user->id === $webhookEndpoint->user_id;
    }

    public function delete(User $user, WebhookEndpoint $webhookEndpoint): bool
    {
        return $user->id === $webhookEndpoint->user_id;
    }
}
