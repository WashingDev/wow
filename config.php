<?php
// Basic configuration loader. Set environment variables or update this file locally.
// Do NOT commit real API keys to source control.

return [
    // Paystack API secret key (server-side)
    'paystack_secret' => getenv('PAYSTACK_SECRET_KEY') ?: '',
    // Base URL for callbacks (adjust if your site is not at http://localhost/wow)
    'base_url' => getenv('APP_BASE_URL') ?: 'http://localhost/wow'
];
