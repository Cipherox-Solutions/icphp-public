# icphp e2e

A sample app with one action, `billing.refund-payment` (`src/Billing/RefundPayment.php`), exposed to every surface:

- HTTP: `public/index.php` serves `Rest`; `Authorization: Bearer admin-token` may refund, `viewer-token` may not.
- CLI: `bin/console billing:refund-payment --payment-id=1 --amount-cents=500`, run as `APP_CALLER=admin|viewer`.
- MCP: `bin/mcp` serves the tool `billing_refund_payment` over stdio.
- Jobs: `bin/console jobs:dispatch billing.refund-payment --input='{...}'` queues it on Redis; `bin/console jobs:work default` runs it.

`tests/EndToEndTest.php` drives all four as child processes and checks success, the refusal of a caller without
`billing.refund` (403) and the mapping of `RefundError::ExceedsPayment` to 409. It needs Redis at `REDIS_HOST`:

```sh
docker compose -f compose.test.yaml run --rm --build e2e-php84
docker compose -f compose.test.yaml down --rmi local -v
```
