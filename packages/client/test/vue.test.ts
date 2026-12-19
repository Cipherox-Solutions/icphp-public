import { beforeEach, describe, expect, it, vi } from 'vitest';
import { nextTick } from 'vue';
import { configureClient } from '../src/index.js';
import { useAction } from '../src/vue.js';
import { shopPlaceOrder } from '../php/tests/snapshots/client.js';
import { FakeServer } from './server.js';

let server: FakeServer;
const toast = vi.fn();

beforeEach(() => {
  server = new FakeServer();
  toast.mockReset();
  configureClient({ fetch: server.fetch, effects: { toast } });
});

const initial = () => ({ customer: { name: 'Ada', email: '' }, lines: [{ productId: 1, quantity: 1 }] });
const placed = { id: 7, lines: [], totals: {}, paid: false };

describe('useAction', () => {
  it('sends the form and keeps the result', async () => {
    const start = initial();
    const action = useAction(shopPlaceOrder, start);
    action.form.customer.email = 'ada@example.com';
    server.ok(placed);

    const pending = action.submit();
    expect(action.pending.value).toBe(true);
    await pending;

    expect(action.pending.value).toBe(false);
    expect(JSON.parse(server.last().body ?? '')).toEqual({ ...start, customer: { name: 'Ada', email: 'ada@example.com' } });
    expect(start.customer.email).toBe('');
    expect(action.result.value).toEqual(placed);
    expect(action.error.value).toBeNull();
  });

  it('maps validation failures to the first message of each field', async () => {
    const action = useAction(shopPlaceOrder, initial());
    server.fail(422, 'invalid_input', {
      customer: ['Missing name.', 'Second.'],
      'customer.email': ['Not an email.'],
      coupon: ['Unexpected key `coupon`.'],
    });

    await action.submit();

    expect(action.errors.value).toEqual({ customer: 'Missing name.', 'customer.email': 'Not an email.' });
    expect(action.errors.value.customer).toBe('Missing name.');
    expect(action.formError.value).toBe('Unexpected key `coupon`.');
    expect(action.error.value?.code).toBe('invalid_input');
    expect(toast).not.toHaveBeenCalled();
  });

  it('clears old errors on the next submit', async () => {
    const action = useAction(shopPlaceOrder, initial());
    server.fail(422, 'invalid_input', { customer: ['Missing email.'] }).ok(placed);

    await action.submit();
    const second = action.submit();
    await nextTick();
    expect(action.errors.value).toEqual({});
    await second;

    expect(action.result.value).toEqual(placed);
    expect(action.formError.value).toBeNull();
  });

  it('shows and toasts a failure that is not about a field', async () => {
    const action = useAction(shopPlaceOrder, initial());
    server.fail(409, 'out_of_stock');

    await action.submit();

    expect(action.formError.value).toBe('Out of stock.');
    expect(toast).toHaveBeenCalledWith('Out of stock.', 'error');
  });

  it('applies an optimistic change and undoes it on a failure', async () => {
    const rows: number[] = [];
    const action = useAction(shopPlaceOrder, initial(), {
      optimistic: (form) => {
        rows.push(form.lines.length);

        return () => rows.pop();
      },
    });
    server.fail(403, 'forbidden');

    const pending = action.submit();
    expect(rows).toEqual([1]);
    await pending;

    expect(rows).toEqual([]);
    expect(action.formError.value).toBe('You do not have permission to do that.');
    expect(toast).toHaveBeenCalledWith('You do not have permission to do that.', 'error');
  });

  it('runs onSuccess with the value and the form', async () => {
    const action = useAction(shopPlaceOrder, initial(), {
      onSuccess: (value, form) => {
        form.customer.email = `done-${value.id}`;
      },
    });
    server.ok(placed);

    await action.submit();

    expect(action.form.customer.email).toBe('done-7');
  });

  it('sends once while a submit is pending', async () => {
    const action = useAction(shopPlaceOrder, initial());
    server.ok(placed);

    const [first, second] = await Promise.all([action.submit(), action.submit()]);

    expect(first).toBe(second);
    expect(server.sent).toHaveLength(1);
  });

  it('shows a request that throws and rethrows it', async () => {
    const action = useAction(shopPlaceOrder, initial());
    server.raw(500, 'Fatal error');

    await expect(action.submit()).rejects.toThrow('answered 500');

    expect(action.formError.value).toContain('answered 500');
    expect(action.pending.value).toBe(false);
  });
});
