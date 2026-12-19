<script setup lang="ts">
import { ref } from 'vue';
import { billingRefundPayment, useAction, type RefundState } from '../client';

interface Row {
  readonly key: number;
  readonly paymentId: number;
  readonly refundedCents: number;
  state: RefundState;
}

const rows = ref<Row[]>([]);
let nextKey = 0;
let shown: Row | null = null;

const { form, pending, errors, formError, submit } = useAction(
  billingRefundPayment,
  { paymentId: 1, amountCents: 500, reason: '' },
  {
    // The refund shows at once as pending; a failure takes it away again.
    optimistic: (input) => {
      const row: Row = { key: nextKey++, paymentId: input.paymentId, refundedCents: input.amountCents, state: 'pending' };
      rows.value = [row, ...rows.value];
      shown = row;

      return () => {
        rows.value = rows.value.filter((other) => other.key !== row.key);
      };
    },
    onSuccess: (refund) => {
      const row = rows.value.find((other) => other.key === shown?.key);
      if (row !== undefined) {
        row.state = refund.state;
      }
    },
  },
);

const money = (cents: number): string => (cents / 100).toLocaleString(undefined, { style: 'currency', currency: 'EUR' });

const onSubmit = (): void => {
  void submit();
};
</script>

<template>
  <form class="card" novalidate :aria-busy="pending" @submit.prevent="onSubmit">
    <h2>New refund</h2>

    <div class="field">
      <label for="payment-id">Payment</label>
      <input
        id="payment-id"
        v-model.number="form.paymentId"
        type="number"
        inputmode="numeric"
        min="1"
        aria-required="true"
        :aria-invalid="errors.paymentId !== undefined"
        :aria-describedby="errors.paymentId === undefined ? undefined : 'payment-id-error'"
      >
      <p v-if="errors.paymentId !== undefined" id="payment-id-error" class="field-error">{{ errors.paymentId }}</p>
    </div>

    <div class="field">
      <label for="amount-cents">Amount in cents</label>
      <input
        id="amount-cents"
        v-model.number="form.amountCents"
        type="number"
        inputmode="numeric"
        min="1"
        aria-required="true"
        :aria-invalid="errors.amountCents !== undefined"
        :aria-describedby="errors.amountCents === undefined ? undefined : 'amount-cents-error'"
      >
      <p v-if="errors.amountCents !== undefined" id="amount-cents-error" class="field-error">{{ errors.amountCents }}</p>
    </div>

    <div class="field">
      <label for="reason">Reason <span class="optional">(optional)</span></label>
      <input
        id="reason"
        v-model="form.reason"
        type="text"
        autocomplete="off"
        enterkeyhint="send"
        :aria-invalid="errors.reason !== undefined"
        :aria-describedby="errors.reason === undefined ? undefined : 'reason-error'"
      >
      <p v-if="errors.reason !== undefined" id="reason-error" class="field-error">{{ errors.reason }}</p>
    </div>

    <p v-if="formError !== null" class="form-error" role="alert">{{ formError }}</p>

    <button type="submit" class="primary">Refund</button>
  </form>

  <section class="card" aria-labelledby="recent-title">
    <h2 id="recent-title">Refunds</h2>
    <p v-if="rows.length === 0" class="empty">No refunds yet.</p>
    <ul v-else class="rows" data-testid="refunds">
      <li v-for="row in rows" :key="row.key" :data-state="row.state">
        <span>Payment {{ row.paymentId }}</span>
        <span>{{ money(row.refundedCents) }}</span>
        <span class="state">{{ row.state === 'pending' ? 'Sending…' : 'Refunded' }}</span>
      </li>
    </ul>
  </section>
</template>

<style scoped>
.card {
  display: grid;
  gap: 16px;
  margin-bottom: 16px;
  padding: 16px;
  border: 1px solid var(--line);
  border-radius: var(--radius);
  background: var(--surface);
}

h2 { margin: 0; font-size: 1rem; }

.field { display: grid; gap: 4px; }

label { font-weight: 600; }

.optional { color: var(--muted); font-weight: 400; }

input {
  min-height: 44px;
  padding: 8px 12px;
  border: 1px solid var(--line);
  border-radius: 8px;
  background: var(--bg);
  color: var(--text);
  font: inherit;
  font-size: 16px;
}

input[aria-invalid='true'] { border-color: var(--danger); }

.field-error, .form-error { margin: 0; color: var(--danger); font-size: 0.9375rem; }

.primary {
  min-height: 48px;
  border: 0;
  border-radius: 8px;
  background: var(--accent);
  color: var(--accent-text);
  font: inherit;
  font-weight: 600;
  cursor: pointer;
}

.primary:active { filter: brightness(0.9); }

.empty { margin: 0; color: var(--muted); }

.rows { display: grid; gap: 8px; margin: 0; padding: 0; list-style: none; }

.rows li {
  display: grid;
  grid-template-columns: 1fr auto auto;
  gap: 12px;
  align-items: center;
  min-height: 44px;
}

.rows li[data-state='pending'] { color: var(--muted); }

.state { font-size: 0.875rem; }
</style>
