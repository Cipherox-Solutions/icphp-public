import { beforeEach, describe, expect, expectTypeOf, it, vi } from 'vitest';
import { browserEffects, ClientError, configureClient, defineAction, describeError, optimistic, TOAST_EVENT, type Failure, type ToastDetail } from '../src/index.js';
import { shopListProducts, shopPing, shopPlaceOrder, type Order, type OrderError, type ProductFilter } from '../php/tests/snapshots/client.js';
import { FakeServer } from './server.js';

let server: FakeServer;
const effects = { redirect: vi.fn<(url: string) => void>(), reload: vi.fn<() => void>(), toast: vi.fn(), emit: vi.fn() };

beforeEach(() => {
  server = new FakeServer();
  for (const handler of Object.values(effects)) {
    handler.mockReset();
  }
  document.head.innerHTML = '';
  document.cookie = 'XSRF-TOKEN=; expires=Thu, 01 Jan 1970 00:00:00 GMT';
  configureClient({ baseUrl: '', fetch: server.fetch, effects });
});

const order = { customer: { name: 'Ada', email: 'ada@example.com' }, lines: [{ productId: 1, quantity: 2 }] };

describe('calling an action', () => {
  it('posts JSON with the session cookie and the CSRF token from the meta tag', async () => {
    document.head.innerHTML = '<meta name="csrf-token" content="meta-token">';
    server.ok({ id: 7, lines: [], totals: { EUR: 1250 }, paid: false });

    const outcome = await shopPlaceOrder(order);

    const sent = server.last();
    expect(sent.method).toBe('POST');
    expect(sent.url).toBe('/rest/shop/place-order');
    expect(sent.credentials).toBe('same-origin');
    expect(sent.headers['X-CSRF-Token']).toBe('meta-token');
    expect(sent.headers['Content-Type']).toBe('application/json');
    expect(JSON.parse(sent.body ?? '')).toEqual(order);
    expect(outcome).toEqual({ ok: true, status: 200, value: { id: 7, lines: [], totals: { EUR: 1250 }, paid: false }, effects: [] });
  });

  it('reads the CSRF token from the XSRF-TOKEN cookie when there is no meta tag', async () => {
    document.cookie = 'XSRF-TOKEN=' + encodeURIComponent('a b=c');
    server.ok(null);

    await shopPing({});

    expect(server.last().headers['X-CSRF-Token']).toBe('a b=c');
    expect(server.last().body).toBe('{}');
  });

  it('sends a reading action as GET with a query string, leaving out empty values', async () => {
    configureClient({ baseUrl: 'https://shop.test' });
    server.ok([]);

    const filter: ProductFilter = { search: 'atlas & co', category: null, page: 2 };
    await shopListProducts(filter);

    expect(server.last().method).toBe('GET');
    expect(server.last().url).toBe('https://shop.test/rest/shop/list-products?search=atlas+%26+co&page=2');
    expect(server.last().body).toBeNull();
  });

  it('refuses a nested value in a query string', async () => {
    const list = defineAction<{ ids: number[] }, null, never>('GET', '/rest/list', 'list');

    await expect(list({ ids: [1] })).rejects.toThrow('Query parameter "ids" must be a single value');
  });

  it('returns field errors and the error code of a failure', async () => {
    server.fail(422, 'invalid_input', { 'customer.email': ['Not an email.'] });

    const outcome = await shopPlaceOrder(order);

    expect(outcome.ok).toBe(false);
    if (outcome.ok) {
      return;
    }
    expectTypeOf(outcome.error.code).toEqualTypeOf<OrderError | 'invalid_input' | 'unauthenticated' | 'forbidden' | 'malformed_request' | 'not_found'>();
    expect(outcome.error.code).toBe('invalid_input');
    expect(outcome.errors).toEqual({ 'customer.email': ['Not an email.'] });
  });

  it('throws a clear error when the reply is not JSON', async () => {
    server.raw(502, '<html>Bad gateway</html>');

    const call = shopPing({});

    await expect(call).rejects.toBeInstanceOf(ClientError);
    server.raw(502, '<html>Bad gateway</html>');
    await expect(shopPing({})).rejects.toThrow('POST /rest/shop/ping answered 502 with no JSON envelope: <html>Bad gateway</html>');
  });

  it('throws when the reply is JSON but not an envelope', async () => {
    server.raw(200, '{"ok":true,"status":200,"value":1,"effects":[{"type":"confetti"}]}');

    await expect(shopPing({})).rejects.toThrow('unknown effect {"type":"confetti"}');
  });

  it('types each generated action from its PHP signature', () => {
    expectTypeOf(shopPlaceOrder).parameter(0).toHaveProperty('customer');
    expectTypeOf(shopPlaceOrder).returns.resolves.toExtend<{ ok: true; value: Order } | { ok: false }>();
    expect(shopPlaceOrder.method).toBe('POST');
    expect(shopListProducts.method).toBe('GET');
    expect(shopPlaceOrder.id).toBe('shop.place-order');
  });
});

describe('effects', () => {
  it('carries out toast and emit, in order, on a success', async () => {
    server.ok(null, [
      { type: 'toast', message: 'Saved.', level: 'success' },
      { type: 'emit', event: 'order.placed', detail: { id: 7 } },
    ]);

    await shopPing({});

    expect(effects.toast).toHaveBeenCalledWith('Saved.', 'success');
    expect(effects.emit).toHaveBeenCalledWith('order.placed', { id: 7 });
  });

  it('carries out the effects of a failure too, and stops at a redirect', async () => {
    server.fail(409, 'out_of_stock', null, [
      { type: 'redirect', url: '/cart' },
      { type: 'toast', message: 'never shown', level: 'info' },
    ]);

    await shopPlaceOrder(order);

    expect(effects.redirect).toHaveBeenCalledWith('/cart');
    expect(effects.toast).not.toHaveBeenCalled();
  });

  it('reloads the page', async () => {
    server.ok(null, [{ type: 'reload' }]);

    await shopPing({});

    expect(effects.reload).toHaveBeenCalledOnce();
  });

  it('dispatches toasts and emitted events on window by default', async () => {
    configureClient({ effects: browserEffects });
    const toasts: ToastDetail[] = [];
    const placed: unknown[] = [];
    window.addEventListener(TOAST_EVENT, (event) => toasts.push((event as CustomEvent<ToastDetail>).detail));
    window.addEventListener('order.placed', (event) => placed.push((event as CustomEvent).detail));
    server.ok(null, [
      { type: 'toast', message: 'Placed.', level: 'success' },
      { type: 'emit', event: 'order.placed', detail: { id: 7 } },
    ]);

    await shopPing({});

    expect(toasts).toEqual([{ message: 'Placed.', level: 'success' }]);
    expect(placed).toEqual([{ id: 7 }]);
  });
});

describe('optimistic', () => {
  it('keeps the change on a success', async () => {
    const rows: string[] = [];
    server.ok(null);

    await optimistic(() => rows.push('new'), () => shopPing({}), () => rows.pop());

    expect(rows).toEqual(['new']);
    expect(effects.toast).not.toHaveBeenCalled();
  });

  it('applies before the request, rolls back on a failure and toasts the error', async () => {
    const rows: string[] = [];
    let seenDuringRequest: string[] = [];
    server.fail(403, 'forbidden');

    const outcome = await optimistic(
      () => rows.push('new'),
      () => {
        seenDuringRequest = [...rows];

        return shopPing({});
      },
      () => rows.pop(),
    );

    expect(seenDuringRequest).toEqual(['new']);
    expect(rows).toEqual([]);
    expect(outcome.ok).toBe(false);
    expect(effects.toast).toHaveBeenCalledWith('You do not have permission to do that.', 'error');
  });

  it('rolls back and rethrows when the request throws', async () => {
    const rows = ['old'];
    server.raw(500, 'Fatal error');

    await expect(optimistic(() => rows.push('new'), () => shopPing({}), () => rows.pop())).rejects.toBeInstanceOf(ClientError);

    expect(rows).toEqual(['old']);
    expect(effects.toast).toHaveBeenCalledWith(expect.stringContaining('answered 500'), 'error');
  });
});

describe('describeError', () => {
  const failure = (code: string): Failure<string> => ({ ok: false, status: 409, error: { code, details: null }, errors: {}, effects: [] });

  it('uses a configured message, else a sentence made from the code', () => {
    configureClient({ messages: { out_of_stock: 'That is sold out.' } });

    expect(describeError(failure('out_of_stock'))).toBe('That is sold out.');
    expect(describeError(failure('shop_closed'))).toBe('Shop closed.');
    expect(describeError(failure('forbidden'))).toBe('You do not have permission to do that.');
  });
});
