# icphp client

The typed TypeScript client of an icphp app, in two halves that ship from this folder:

- `icphp/client` (Composer): `client:generate <file> [--check]` writes one typed function per action exposed to REST, with
  its input, value and error types. `--check` fails when the file is missing or stale; run it in CI.
- `@icphp/client` (npm): the runtime the generated file imports, and the Vue composable `useAction`.

## Generated file

```ts
// frontend/src/client.ts, written by client:generate
export interface RefundRequest { paymentId: number; amountCents: number; reason?: string | null; }
export type RefundError = 'invalid_amount' | 'unknown_payment' | 'exceeds_payment';
export const billingRefundPayment = defineAction<RefundRequest, Refund, RefundError>('POST', '/rest/billing/refund-payment', 'billing.refund-payment');
```

- Names are the action's space and slug in camel case, so two spaces never collide.
- DTOs become interfaces named after their class; two classes with one short name fail the generation.
- Enums become unions of their values, `<X>List` arrays, `<X>Map` records, dates strings.
- The file re-exports the runtime and `useAction`, so islands import from it alone.

## Runtime

- `await billingRefundPayment(input)` returns an `Outcome`: `{ok: true, value}` or
  `{ok: false, error: {code, details}, errors}`. `code` is the action's error union or a transport code
  (`invalid_input`, `unauthenticated`, `forbidden`, `malformed_request`, `not_found`).
- Requests carry the same-origin cookie and the `X-CSRF-Token` header, read from `<meta name="csrf-token">` or the
  `XSRF-TOKEN` cookie. `#[Reads]` actions are sent as GET with a query string.
- Effects run on success and failure: redirect and reload navigate, toast dispatches `icphp:toast` on `window`, emit
  dispatches its event on `window`. `configureClient({ baseUrl, csrfToken, fetch, effects, messages })` changes any of it.
- A reply that is not an envelope throws a `ClientError`.
- `optimistic(apply, request, rollback)` applies a change at once and rolls it back, with an error toast, on a failure.

## Vue

```ts
const { form, pending, errors, formError, result, submit } = useAction(billingRefundPayment, { paymentId: 1, amountCents: 0 }, {
  optimistic: (input) => { rows.push(input); return () => rows.pop(); },
});
```

`errors` holds the first message per field; errors for keys outside the form, and failures that are not about a field,
land in `formError`. A submit while one is pending returns the pending one.

## PHP client

`Icphp\Client\RestClient` calls another icphp app's REST surface from PHP, with symfony/http-client:
`new RestClient($http, 'https://app.example.com', '/rest')->withBearer($token)->call($action, $input)` returns the
action's `Outcome`. A reply that is not an envelope throws `RestCallFailed`. Run files use it for `--remote`.

## Tests

`composer test` (generator, snapshot in `php/tests/snapshots/client.ts`) and `npm test` (tsc, eslint, vitest, build); the
npm checks type the snapshot against the runtime.
