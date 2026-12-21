# icphp front end

The Astro + Vue template that `icphp add ui` copies into an app's `frontend/` folder. Pages are static HTML; Vue islands call the app's actions through the generated client.

## Commands

- `npm run dev`: Astro dev server; `/rest` is proxied to the PHP app (`ICPHP_API`, default `http://localhost:8000`).
- `npm run build`: builds into `../public/` (or `ICPHP_PUBLIC_DIR`) next to `index.php`. Only `public/assets/` is cleared first.
- `npm run check`: `astro check`, `vue-tsc` and ESLint.
- `php bin/console client:generate frontend/src/client.ts`: regenerates `src/client.ts` after an action changes; `--check` fails when it is stale.

## Calling an action

```vue
<script setup lang="ts">
import { billingRefundPayment, useAction } from '../client';

const { form, pending, errors, formError, submit } = useAction(billingRefundPayment, { paymentId: 1, amountCents: 500 });
</script>
```

- `errors.<field>` holds the first server message for that field; `formError` holds the rest.
- Pass `optimistic: (input) => undo` to show the change at once; a failure calls `undo` and shows an error toast.
- Effects from the server (redirect, toast, reload, emit) run on their own; `ToastRegion` shows toasts.

## Public data at build time

A page reads public data while `astro build` runs, by calling a `#[Reads]` action through the generated client. The result is plain HTML; no JavaScript fetches it.

```astro
---
import { buildTimeValue } from '../build-data';
import { billingListPayments } from '../client';

const paymentIds = await buildTimeValue(billingListPayments, {});
---
```

- `ICPHP_API` is the running PHP app to read from (default `http://localhost:8000`). A failed call fails the build.
- Only public actions work: the build has no session. Per-user data loads in an island after the page shows.
