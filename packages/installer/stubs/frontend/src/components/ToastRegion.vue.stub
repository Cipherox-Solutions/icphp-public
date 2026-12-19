<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { TOAST_EVENT, type ToastDetail, type ToastLevel } from '../client';

interface Shown {
  readonly id: number;
  readonly message: string;
  readonly level: ToastLevel;
}

const LIFETIME_MS = 6000;
const toasts = ref<Shown[]>([]);
let nextId = 0;

const dismiss = (id: number): void => {
  toasts.value = toasts.value.filter((toast) => toast.id !== id);
};

const show = (event: Event): void => {
  const { message, level } = (event as CustomEvent<ToastDetail>).detail;
  const id = nextId++;
  toasts.value = [...toasts.value, { id, message, level }];
  window.setTimeout(() => {
    dismiss(id);
  }, LIFETIME_MS);
};

const urgent = (level: ToastLevel): boolean => level === 'error' || level === 'warning';

onMounted(() => {
  window.addEventListener(TOAST_EVENT, show);
});
onBeforeUnmount(() => {
  window.removeEventListener(TOAST_EVENT, show);
});
</script>

<template>
  <div class="toast-region">
    <div role="status" aria-live="polite" class="stack">
      <p v-for="toast in toasts.filter((t) => !urgent(t.level))" :key="toast.id" class="toast" :data-level="toast.level">
        <span>{{ toast.message }}</span>
        <button type="button" class="dismiss" aria-label="Dismiss" @click="dismiss(toast.id)">
          <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" /></svg>
        </button>
      </p>
    </div>
    <div role="alert" aria-live="assertive" class="stack">
      <p v-for="toast in toasts.filter((t) => urgent(t.level))" :key="toast.id" class="toast" :data-level="toast.level">
        <span>{{ toast.message }}</span>
        <button type="button" class="dismiss" aria-label="Dismiss" @click="dismiss(toast.id)">
          <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" /></svg>
        </button>
      </p>
    </div>
  </div>
</template>

<style scoped>
.toast-region {
  position: fixed;
  inset: auto 0 0 0;
  z-index: 10;
  display: grid;
  gap: 8px;
  padding: 0 16px calc(env(safe-area-inset-bottom) + 16px);
  pointer-events: none;
}

.stack {
  display: grid;
  gap: 8px;
  max-width: 560px;
  width: 100%;
  margin: 0 auto;
}

.toast {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  margin: 0;
  padding: 4px 4px 4px 16px;
  border-radius: var(--radius);
  background: var(--text);
  color: var(--bg);
  box-shadow: 0 8px 24px rgb(0 0 0 / 0.2);
  pointer-events: auto;
}

.toast[data-level='error'] { background: var(--danger); color: #fff; }
.toast[data-level='success'] { background: var(--success); color: #fff; }

@media (prefers-color-scheme: dark) {
  .toast[data-level='error'], .toast[data-level='success'] { color: #10130f; }
}

.dismiss {
  display: grid;
  place-items: center;
  min-width: 44px;
  min-height: 44px;
  border: 0;
  border-radius: 50%;
  background: transparent;
  color: inherit;
  cursor: pointer;
}

.dismiss path { stroke: currentColor; stroke-width: 2; stroke-linecap: round; }
</style>
