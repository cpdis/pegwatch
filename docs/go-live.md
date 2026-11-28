# Go-live checklist

What Colin must set up before Pegwatch takes money. The code for each item is
on `main` once the "Gemini review fixes" PR is merged. Tick each item in order.

## 1. Stripe in test mode (sandbox, now)

The public site stays in free-reservation mode during this phase. Checkout
opens only when the secret key, the price and the webhook secret are all set,
and a test key (`sk_test_`) never opens it on production unless
`STRIPE_ALLOW_TEST_CHECKOUT=true`. Set that flag only on a private preview.

1. Create a Stripe sandbox account (test mode).
2. Create a product "Pegwatch Prospector (pre-sale)" with a one-off price of
   A$89.00, currency AUD. Copy the price ID (`price_...`).
3. In Laravel Cloud, create a private preview environment (or a second
   environment with its own URL and password protection) from this branch.
4. In Developers > Webhooks, add the endpoint `https://<preview host>/hooks/stripe`
   and subscribe it to these 4 events. Copy the signing secret (`whsec_...`).
   - `checkout.session.completed`
   - `checkout.session.async_payment_succeeded`
   - `checkout.session.expired`
   - `charge.refunded`
5. On the preview only, set these variables and redeploy:
   - `STRIPE_SECRET` = the test secret key (`sk_test_...`)
   - `STRIPE_PRESALE_PRICE` = the price ID
   - `STRIPE_WEBHOOK_SECRET` = the signing secret
   - `STRIPE_ALLOW_TEST_CHECKOUT=true` (only if the preview runs with
     `APP_ENV=production`)
6. On the preview, run `php artisan pegwatch:stripe-check`. It must say
   "The Stripe price matches the plans page" (Stripe charges A$89, the page
   shows A$89).
7. Test the whole flow on the preview's /pro with the card `4242 4242 4242 4242`:
   - The button reads "Pre-order Prospector" and goes to Stripe Checkout.
   - The Stripe Checkout screen shows **A$89.00 AUD**.
   - After payment you land on /pro with "Thank you, your pre-order is in".
   - The receipt email from Pegwatch arrives (and Stripe's own receipt).
   - In Stripe, refund the payment in full. The row's status becomes `refunded`.
   - Open a checkout and leave it. After 24 hours Stripe expires it and the row
     becomes `expired`.
   - Open `/pro?thanks=paid` with no `session_id`. It must say
     "We could not find that payment".
8. Check that pegwatch.com/pro still reads "Reserve Prospector".
9. Before launch, delete the review's test row in production
   (`pegwatch-review@example.com`).

## 2. Seller details (when the ABN arrives)

Set these in Laravel Cloud. Until they are set, the pages show no seller name.

- `PEGWATCH_BUSINESS_NAME`: the trading or legal name.
- `PEGWATCH_ABN`: the ABN.
- `PEGWATCH_GST_REGISTERED`: `true` only after you register for GST (required
  at A$75,000 turnover). While `false`, /pro, /terms and receipts say
  "No GST is charged". When `true`, they say the price includes GST; then
  make the Stripe price GST-inclusive and turn on tax invoices in Stripe.

## 3. Support mailbox

- `PEGWATCH_SUPPORT_EMAIL` defaults to `support@pegwatch.com`. Make that
  address receive mail (Cloudflare Email Routing to your inbox), or set the
  variable to an address you read. It is in the footer, /terms, /privacy, the
  /pro refund answer and the reply-to of receipts. Refund requests go there.
- From a second inbox (not the one it forwards to), send a message to
  `support@pegwatch.com` and confirm it arrives.
- Reply to a Pegwatch receipt from the preview test and confirm the reply
  reaches the support inbox.

## 4. Legal pages

- Read /terms and /privacy. They are plain-language drafts, not legal advice.
  Change anything that is not true for your business.
- Decide that you want to offer both refund promises in /terms: a full refund
  for any reason until Prospector goes live, and a full refund to everyone if
  it never launches. Change the wording if not.

## 5. Stripe live mode (after the ABN)

1. Activate the Stripe account (business details, ABN, bank account).
2. Create the same product and price in live mode, and the same webhook
   endpoint with the same 4 events.
3. In production, set the three `STRIPE_*` variables to the live values (the
   webhook endpoint is `https://pegwatch.com/hooks/stripe`). Do not set
   `STRIPE_ALLOW_TEST_CHECKOUT`. Redeploy.
4. Run `php artisan pegwatch:stripe-check` in production. It must match.
5. Buy one place yourself with a real card, confirm A$89.00 AUD on the
   Checkout screen, check both emails, then refund it.

## 6. Site settings

- `APP_URL=https://pegwatch.com` in Laravel Cloud. Production now forces every
  link and sitemap to this host and sends GET requests on any other host
  (such as `*.laravel.cloud`) there with a 301.
- After the deploy, check `https://pegwatch.com/sitemap.xml`: every `<loc>`
  must start with `https://pegwatch.com`. Resubmit it in Google Search Console.
- Make sure the deploy runs `php artisan migrate`: it adds
  `presales.stripe_payment_intent`.

## 7. Email delivery

- Confirm SPF, DKIM and DMARC for the sending domain in Resend.
- Send yourself each email once and check it reaches the inbox, not spam:
  register, sign-in link, watch confirmation, digest confirmation, pre-order
  receipt.

## Open items from the review that need you

- **Linking a paid pre-order to an account.** A paid row is stored by email.
  When Prospector features ship, match `presales.email` to `users.email` to
  turn them on.
