<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Models\StripeWebhookLog;
use App\Models\User;
use App\Notifications\ProSubscriptionStarted;
use App\Notifications\SubscriptionDisputeAlert;
use App\Notifications\SubscriptionEnded;
use App\Notifications\SubscriptionPaymentFailed;
use App\Notifications\SubscriptionPlanChanged;
use App\Notifications\SubscriptionRefunded;
use App\Notifications\SubscriptionRenewed;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\QueryException;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Laravel\Cashier\Cashier;
use Laravel\Cashier\Events\WebhookReceived;
use Spatie\Permission\Exceptions\RoleDoesNotExist;
use Throwable;

class HandleStripeWebhook implements ShouldQueue
{
    use InteractsWithQueue;

    /**
     * @throws Throwable
     */
    public function handle(WebhookReceived $event): void
    {
        $payload = $event->payload;
        $eventId = $payload['id'] ?? null;
        $type = $payload['type'] ?? null;

        if ($eventId === null || $type === null) {
            return;
        }

        $rawData = $payload['data'] ?? null;
        $data = is_array($rawData) ? $rawData : [];
        /** @var array<string, mixed> $object */
        $object = is_array($data['object'] ?? null) ? $data['object'] : [];
        /** @var array<string, mixed> $previous */
        $previous = is_array($data['previous_attributes'] ?? null) ? $data['previous_attributes'] : [];
        $customerId = $this->extractCustomerId($object);
        $billable = $customerId !== null ? Cashier::findBillable($customerId) : null;
        $user = $billable instanceof User ? $billable : null;

        try {
            $log = StripeWebhookLog::create([
                'stripe_event_id' => $eventId,
                'type' => $type,
                'livemode' => (bool) ($payload['livemode'] ?? false),
                'user_id' => $user?->id,
                'stripe_customer_id' => $customerId,
                'payload' => $payload,
            ]);
        } catch (QueryException $e) {
            if ($this->isUniqueConstraintViolation($e)) {
                return;
            }

            throw $e;
        }

        try {
            match ($type) {
                'customer.subscription.created' => $this->handleSubscriptionCreated($user, $object),
                'customer.subscription.updated' => $this->handleSubscriptionUpdated($user, $object, $previous),
                'customer.subscription.deleted' => $this->handleSubscriptionDeleted($user),
                'invoice.payment_failed' => $this->handleInvoicePaymentFailed($user, $object),
                'invoice.payment_succeeded' => $this->handleInvoicePaymentSucceeded($user, $object),
                'charge.refunded' => $this->handleChargeRefunded($user, $object),
                'charge.dispute.created' => $this->handleChargeDisputeCreated($user, $object),
                default => null,
            };

            $log->update(['processed_at' => now()]);
        } catch (Throwable $e) {
            Log::error('Stripe webhook side-effect failed', [
                'event_id' => $eventId,
                'type' => $type,
                'exception' => $e->getMessage(),
            ]);

            $log->update(['error' => $e->getMessage()]);

            throw $e;
        }
    }

    /**
     * @param  array<string, mixed>  $object
     */
    private function handleSubscriptionCreated(?User $user, array $object): void
    {
        if ($user === null) {
            return;
        }

        $status = $object['status'] ?? null;

        if (! in_array($status, ['active', 'trialing'], true)) {
            return;
        }

        $user->notify(new ProSubscriptionStarted);
    }

    /**
     * @param  array<string, mixed>  $object
     * @param  array<string, mixed>  $previous
     */
    private function handleSubscriptionUpdated(?User $user, array $object, array $previous): void
    {
        if ($user === null) {
            return;
        }

        $previousPriceId = $this->extractPriceId($previous);
        $newPriceId = $this->extractPriceId($object);

        if ($previousPriceId === null || $newPriceId === null || $previousPriceId === $newPriceId) {
            return;
        }

        $user->notify(new SubscriptionPlanChanged(
            fromPlan: $this->planLabel($previousPriceId),
            toPlan: $this->planLabel($newPriceId),
        ));
    }

    private function handleSubscriptionDeleted(?User $user): void
    {
        if ($user === null) {
            return;
        }

        $user->notify(new SubscriptionEnded);
    }

    /**
     * @param  array<string, mixed>  $object
     */
    private function handleInvoicePaymentFailed(?User $user, array $object): void
    {
        if ($user === null) {
            return;
        }

        if (($object['billing_reason'] ?? null) === 'subscription_create') {
            return;
        }

        $user->notify(new SubscriptionPaymentFailed(
            hostedInvoiceUrl: is_string($object['hosted_invoice_url'] ?? null) ? $object['hosted_invoice_url'] : null,
        ));
    }

    /**
     * @param  array<string, mixed>  $object
     */
    private function handleInvoicePaymentSucceeded(?User $user, array $object): void
    {
        if ($user === null) {
            return;
        }

        if (($object['billing_reason'] ?? null) !== 'subscription_cycle') {
            return;
        }

        $user->notify(new SubscriptionRenewed(
            amount: is_numeric($object['amount_paid'] ?? null) ? (int) $object['amount_paid'] : 0,
            currency: is_string($object['currency'] ?? null) ? $object['currency'] : 'usd',
            hostedInvoiceUrl: is_string($object['hosted_invoice_url'] ?? null) ? $object['hosted_invoice_url'] : null,
        ));
    }

    /**
     * @param  array<string, mixed>  $object
     */
    private function handleChargeRefunded(?User $user, array $object): void
    {
        if ($user === null) {
            return;
        }

        $amountRefunded = is_numeric($object['amount_refunded'] ?? null) ? (int) $object['amount_refunded'] : 0;

        if ($amountRefunded <= 0) {
            return;
        }

        $user->notify(new SubscriptionRefunded(
            amountRefunded: $amountRefunded,
            currency: is_string($object['currency'] ?? null) ? $object['currency'] : 'usd',
            fullRefund: (bool) ($object['refunded'] ?? false),
        ));
    }

    /**
     * @param  array<string, mixed>  $object
     */
    private function handleChargeDisputeCreated(?User $user, array $object): void
    {
        try {
            $admins = User::role('Admin')->get();
        } catch (RoleDoesNotExist) {
            return;
        }

        if ($admins->isEmpty()) {
            return;
        }

        $admins->each->notify(new SubscriptionDisputeAlert(
            disputeId: is_string($object['id'] ?? null) ? $object['id'] : '',
            amount: is_numeric($object['amount'] ?? null) ? (int) $object['amount'] : 0,
            currency: is_string($object['currency'] ?? null) ? $object['currency'] : 'usd',
            reason: is_string($object['reason'] ?? null) ? $object['reason'] : null,
            customerUserId: $user?->id,
            customerEmail: $user?->email,
        ));
    }

    /**
     * @param  array<string, mixed>  $object
     */
    private function extractCustomerId(array $object): ?string
    {
        $candidate = $object['customer'] ?? null;

        if (is_string($candidate)) {
            return $candidate;
        }

        if (is_array($candidate)) {
            return is_string($candidate['id'] ?? null) ? $candidate['id'] : null;
        }

        if (($object['object'] ?? null) === 'customer') {
            return is_string($object['id'] ?? null) ? $object['id'] : null;
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $subscriptionData
     */
    private function extractPriceId(array $subscriptionData): ?string
    {
        $itemsWrapper = $subscriptionData['items'] ?? null;
        $items = is_array($itemsWrapper) ? ($itemsWrapper['data'] ?? null) : null;

        if (! is_array($items) || $items === []) {
            return null;
        }

        $firstItem = is_array($items[0] ?? null) ? $items[0] : null;
        $price = is_array($firstItem['price'] ?? null) ? $firstItem['price'] : null;
        $priceId = $price['id'] ?? null;

        return is_string($priceId) ? $priceId : null;
    }

    private function planLabel(string $priceId): string
    {
        $monthlyPrice = config('services.stripe.pro_monthly_price');
        $yearlyPrice = config('services.stripe.pro_yearly_price');

        return match (true) {
            is_string($monthlyPrice) && $monthlyPrice !== '' && $priceId === $monthlyPrice => __('Pro Monthly'),
            is_string($yearlyPrice) && $yearlyPrice !== '' && $priceId === $yearlyPrice => __('Pro Yearly'),
            default => $priceId,
        };
    }

    private function isUniqueConstraintViolation(QueryException $e): bool
    {
        $sqlState = $e->errorInfo[0] ?? null;
        $driverCode = $e->errorInfo[1] ?? null;

        return $sqlState === '23000'
            || $driverCode === 1062
            || str_contains($e->getMessage(), 'UNIQUE constraint failed');
    }
}
