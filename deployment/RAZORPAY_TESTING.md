# Private Razorpay test checkout

Public visitors stay on Coming Soon on minitz.in and minitz.shop. This test mode needs an authenticated admin session, the private preview marker, test API keys, a webhook secret, and explicit STORE_TEST_CHECKOUT_ENABLED=true. STORE_CHECKOUT_ENABLED remains false; test keys cannot enable public ordering. STORE_DEMO=false uses actual Razorpay sandbox orders rather than simulated local preview orders.

From local Windows PowerShell:

```powershell
& "D:\Next JS apps\minitz-website\deployment\hostinger-razorpay-setup.ps1" -EnableTestCheckout
```

The script reads only the Razorpay fields from the ignored local application/.env, buffers them privately over SSH, backs up and deploys the source with the private gate, validates test API authentication, updates private server configuration, and tests signed/invalid webhook requests. No secrets are printed or committed. It never creates a payment while configuring the gateway. A failed webhook probe closes test checkout.

Use https://minitz.in/admin/login, then https://minitz.in/shop in the same browser. Use your own email when testing messages. No shipment should be dispatched for test orders. Keep the order-worker cron enabled.

Manual sandbox acceptance checks:

1. Successful payment: a test order progresses from awaiting_payment to paid; one confirmation email is queued/sent, including when callback and webhook both arrive.
2. Failed payment: order remains unpaid and retryable; failure message is queued. No confirmation or fulfilment follows a failure.
3. Closed payment window: provider reconciliation runs before stock/coupon reservations release. Authorised or uncertain payments are deferred.
4. Paid cancellation: customer requests cancellation, admin approves, stock restores once, full test refund queues. Cron submits/reconciles it; refund status follows provider confirmation.
5. Return: delivered order request is approved, receipt/inspection confirmed by admin, refund queues. Restock is an explicit inspection choice.
6. Emails: verify order confirmation, payment failure, cancellation and refund emails in the actual recipient inbox; automated MIME tests do not establish delivery.
7. Razorpay dashboard webhook deliveries should show HTTP 200 for subscribed events. Installation's signed probe verifies routing/signature handling but is not evidence of a Razorpay-origin event delivery.

Webhook URL: https://minitz.in/payments/webhook
Events: payment.captured, payment.failed, refund.created, refund.processed, refund.failed.
The webhook secret is separate from the API secret. Ensure captured payments are available with the merchant's capture settings before testing fulfilment.

Official test-card reference: https://razorpay.com/docs/payments/payments/test-card-details/
A supported domestic test Visa is 4111 1111 1111 1111, any future expiry and random CVV; follow the test bank page's Success/Failure controls. Never enter real payment details for these checks.

Latest automated checks: private_test_checkout.php, production_mode.php, payment.php, order_lifecycle.php, private_preview.php and mail_transport.php passed. These used transaction rollback and fake/in-memory transports except the separate read-only test API authentication probe.
