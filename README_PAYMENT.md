# WOW Shop — Paystack Payment Setup

## Payment methods

* Cash on Delivery remains available.
* Paystack is the only online payment gateway.
* Card payments use Paystack-hosted Checkout.
* M-Pesa uses Paystack's Kenya Charge API to send an STK Push.

## Configuration

Set these server-side environment variables:

PAYSTACK\_SECRET\_KEY=your\_paystack\_test\_secret\_key
APP\_BASE\_URL=http://localhost/wow

Never expose the Paystack secret key in browser code or commit a live key.
PHP cURL and mysqli must be enabled.

## Persistent payment flow

1. The server validates the customer's session, cart, delivery details and CSRF token.
2. It creates the order, order\_items and pending payments row in one database transaction.
3. Card: the server initializes Paystack Checkout and redirects to its hosted authorization URL.
4. M-Pesa: the server sends a KES charge with mobile\_money.provider=mpesa and a normalized +254 phone number.
5. The callback or webhook confirms the payment against the stored reference, amount and currency.
6. Payment updates are idempotent; a successful payment is not applied twice.

## Webhook configuration

Configure this URL in the Paystack Dashboard webhook settings:

https://YOUR\_PUBLIC\_HTTPS\_DOMAIN/paystack\_webhook.php

The webhook verifies X-Paystack-Signature using HMAC-SHA512 and the secret key. For local development, expose the local site through an HTTPS tunnel (for example, ngrok) and use the tunnel URL. Paystack cannot call localhost directly.

## Testing checklist

* Use Paystack test keys first.
* Test card Checkout and verify the transaction returns to paystack\_callback.php.
* Test M-Pesa STK Push using a Paystack-supported test setup/account.
* Confirm the payment row changes from pending to success and paid\_at is populated.
* Confirm a duplicate webhook does not duplicate an order or payment.
* Do not treat an initial M-Pesa charge response as proof of payment; wait for charge.success or verify the reference.

## Notes

* M-Pesa authorization must be completed by the customer on the phone.
* Paystack's M-Pesa authorization window is limited; verify a transaction if webhook confirmation is delayed.
* A successful payment leaves the order in the store's existing Pending fulfilment status, with a payment-confirmed status note.
* This application stores the order before redirecting to Paystack so a missing browser return does not lose the order/payment association.
