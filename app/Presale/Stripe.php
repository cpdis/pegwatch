<?php

namespace App\Presale;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * The Stripe calls the pre-sale needs, over plain HTTP: create a Checkout
 * Session, read one back, and verify a webhook's signature. No SDK, no stored
 * card data.
 */
class Stripe
{
    /**
     * Pre-order goes to Stripe only when all three settings are there (without the
     * webhook secret no payment would ever be recorded), and test keys never open
     * checkout on the production site: sandbox testing happens on a preview
     * environment, or where STRIPE_ALLOW_TEST_CHECKOUT is set on purpose.
     */
    public static function enabled(): bool
    {
        $secret = (string) config('services.stripe.secret');
        if ($secret === '' || config('services.stripe.presale_price') === '' || config('services.stripe.webhook_secret') === '') {
            return false;
        }

        return str_starts_with($secret, 'sk_live_') || ! app()->isProduction() || (bool) config('services.stripe.allow_test_checkout');
    }

    /** True for a test-mode key (sk_test_ or a restricted rk_test_). */
    public static function testMode(): bool
    {
        return str_contains((string) config('services.stripe.secret'), '_test_');
    }

    /** The pre-sale price as Stripe holds it, or null when Stripe cannot say. */
    public function price(): ?array
    {
        $res = Http::withToken(config('services.stripe.secret'))->get('https://api.stripe.com/v1/prices/'.config('services.stripe.presale_price'));

        return $res->successful() ? $res->json() : null;
    }

    /**
     * $successUrl gets `session_id={CHECKOUT_SESSION_ID}` added, which Stripe fills in,
     * so the thank-you page can check the payment itself.
     *
     * @return array{id: string, url: string}
     */
    public function checkout(int $presaleId, string $email, string $successUrl, string $cancelUrl): array
    {
        $res = Http::asForm()->withToken(config('services.stripe.secret'))
            ->post('https://api.stripe.com/v1/checkout/sessions', [
                'mode' => 'payment',
                'line_items' => [['price' => config('services.stripe.presale_price'), 'quantity' => 1]],
                'customer_email' => $email,
                'client_reference_id' => (string) $presaleId,
                'metadata' => ['presale_id' => (string) $presaleId, 'plan' => 'prospector'],
                'success_url' => $successUrl.(str_contains($successUrl, '?') ? '&' : '?').'session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => $cancelUrl,
            ]);
        if (! $res->successful() || ! $res->json('url')) {
            throw new RuntimeException('Stripe checkout failed: '.$res->status().' '.$res->json('error.message'));
        }

        return ['id' => $res->json('id'), 'url' => $res->json('url')];
    }

    /** A Checkout Session as Stripe holds it, or null when Stripe cannot say. */
    public function session(string $id): ?array
    {
        if (! preg_match('/^cs_[A-Za-z0-9_]{1,250}$/', $id)) {
            return null;
        }
        $res = Http::withToken(config('services.stripe.secret'))->get('https://api.stripe.com/v1/checkout/sessions/'.$id);

        return $res->successful() ? $res->json() : null;
    }

    /** Stripe-Signature: t=<unix>,v1=<hex hmac of "t.payload">. Rejects anything over 5 minutes old. */
    public static function verify(string $payload, string $header, string $secret, int $tolerance = 300): bool
    {
        if ($secret === '') {
            return false;
        }
        $parts = [];
        foreach (explode(',', $header) as $kv) {
            [$k, $v] = array_pad(explode('=', trim($kv), 2), 2, '');
            $parts[$k][] = $v;
        }
        $t = (int) ($parts['t'][0] ?? 0);
        if ($t === 0 || abs(time() - $t) > $tolerance) {
            return false;
        }
        $expected = hash_hmac('sha256', $t.'.'.$payload, $secret);
        foreach ($parts['v1'] ?? [] as $sig) {
            if (hash_equals($expected, $sig)) {
                return true;
            }
        }

        return false;
    }
}
