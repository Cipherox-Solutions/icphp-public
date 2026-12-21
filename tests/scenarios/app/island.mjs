// Calls the running app through the generated client the island imports, as the browser would.
import { billingRefundPayment, catalogShowProduct, configureClient } from './src/client.ts';

// Node has no cookie jar or document: take the XSRF-TOKEN cookie the way a browser would and send it back.
const csrf = await fetch(`${process.env.APP_URL}/rest/csrf`);
const xsrf = csrf.headers.getSetCookie().map((cookie) => cookie.split(';')[0]).find((pair) => pair.startsWith('XSRF-TOKEN='));
if (xsrf === undefined) {
  throw new Error(`/rest/csrf set no XSRF-TOKEN cookie (status ${csrf.status})`);
}

const toasts = [];
configureClient({
  baseUrl: process.env.APP_URL,
  csrfToken: () => decodeURIComponent(xsrf.slice('XSRF-TOKEN='.length)),
  fetch: (input, init) => fetch(input, { ...init, headers: { ...init?.headers, Cookie: xsrf } }),
  effects: { toast: (message) => toasts.push(message) },
});

const results = {
  refundWithoutLogin: await billingRefundPayment({ paymentId: 1, amountCents: 500 }),
  product: await catalogShowProduct({ sku: 'sku-1' }),
  discontinued: await catalogShowProduct({ sku: 'sku-old' }),
  toasts,
};
console.log(JSON.stringify(results));
