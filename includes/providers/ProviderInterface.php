<?php
namespace DQ\Providers;

/**
 * Gateway-agnostic interface for recurring payments.
 * IMPORTANT: Implementations must never touch raw PAN/CVV; only use tokens.
 */
interface ProviderInterface {
    public function createPlan(string $planKey, int $amountCents, string $interval, int $intervalCount, string $currency='USD'): array;
    public function createCustomerWithSource(int $wpUserId, string $token): array;
    public function createSubscription(string $planId, string $customerId, array $opts=[]): array;
    public function cancelSubscription(string $subscriptionId): array;
    public function listSubscriptionPayments(string $subscriptionId): array;

    /** Normalize incoming webhook payload to a unified shape */
    public function parseWebhook(array $payload, array $headers=[]): array;
}
