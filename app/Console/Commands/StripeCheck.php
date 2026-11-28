<?php

namespace App\Console\Commands;

use App\Presale\Stripe;
use Illuminate\Console\Command;

/**
 * Before opening the pre-sale: is checkout on, in which mode, and does the
 * Stripe price match the price the plans page shows (PEGWATCH_PRESALE_PRICE_LABEL)?
 */
class StripeCheck extends Command
{
    protected $signature = 'pegwatch:stripe-check';

    protected $description = 'Check the Stripe pre-sale settings and that the Stripe price matches the plans page';

    public function handle(): int
    {
        $set = fn (string $key) => config("services.stripe.$key") !== '' ? 'set' : 'MISSING';
        $this->line('Secret key: '.$set('secret').(Stripe::testMode() ? ' (test mode)' : ''));
        $this->line('Price: '.$set('presale_price'));
        $this->line('Webhook secret: '.$set('webhook_secret'));
        $this->line('Checkout on /pro: '.(Stripe::enabled() ? 'ON' : 'off (free reservations)'));

        if (config('services.stripe.secret') === '' || config('services.stripe.presale_price') === '') {
            return self::FAILURE;
        }
        $price = app(Stripe::class)->price();
        if (! $price) {
            $this->error('Stripe did not return the price. Check the key and the price ID.');

            return self::FAILURE;
        }
        // The plans page shows the label; Stripe charges unit_amount. They must agree.
        $amount = ($price['unit_amount'] ?? 0) / 100;
        $currency = strtoupper($price['currency'] ?? '');
        $charged = ($currency === 'AUD' ? 'A$' : "$currency ").(fmod($amount, 1.0) == 0.0 ? number_format($amount) : number_format($amount, 2));
        $shown = (string) config('pegwatch.presale.price_label');
        $this->line("Stripe charges: $charged ({$price['type']}, ".($price['active'] ? 'active' : 'INACTIVE').')');
        $this->line("Plans page shows: $shown");
        if ($charged !== $shown || $currency !== 'AUD' || ! $price['active'] || $price['type'] !== 'one_time') {
            $this->error('Mismatch: fix the Stripe price or PEGWATCH_PRESALE_PRICE_LABEL before opening the pre-sale.');

            return self::FAILURE;
        }
        $this->info('The Stripe price matches the plans page.');

        return self::SUCCESS;
    }
}
