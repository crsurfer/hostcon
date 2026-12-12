# HOSTCON

Hosting subscriptions for sites built with EpicStudio.

```powershell
composer setup
composer dev
```

The local app listens on `http://127.0.0.1:8001`. Run `php artisan schedule:work` in a second terminal to retry status updates. Configure the same `HOSTCON_BRIDGE_SECRET` in both apps. Set `HOSTCON_SIMULATE_CHECKOUT=true` for local testing without Stripe charges.

Run the tests with `composer test`.
