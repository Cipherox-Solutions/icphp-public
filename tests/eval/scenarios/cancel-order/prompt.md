Add a "cancel order" action to this app.

- It belongs to a new space `orders`; the action class is `CancelOrder`.
- Input: `orderId` (int). A cancellation succeeds for any order id of 1 or more and returns that id as `orderId`; an id below 1 fails with the expected error `UnknownOrder`.
- Only callers holding the permission `orders.cancel-order` may call it. It is not public.
- Expose it on every surface the app has.
- Add a test for the success and the failure case.

Follow the repository's AGENTS.md. You are done when `./eval check` and `./eval test` both pass.
