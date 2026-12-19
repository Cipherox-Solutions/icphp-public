import { reactive, readonly, ref, toRaw, type DeepReadonly, type Reactive, type Ref } from 'vue';
import { describeError, optimistic, toast, type Action, type Failure, type Outcome, type TransportErrorCode } from './index.js';

type FieldKey<I> = Extract<keyof I, string>;

/** Field path → its first message; nested fields keep their full path, such as "customer.email". */
export type FormErrors<I> = Readonly<Partial<Record<FieldKey<I> | `${FieldKey<I>}.${string}`, string>>>;

export interface UseActionOptions<I, O> {
  /** Applies the change the user expects at once and returns how to undo it; undone when the action fails. */
  readonly optimistic?: (form: I) => () => void;
  /** Runs after a success, for example to reset the form. */
  readonly onSuccess?: (value: O, form: Reactive<I>) => void;
}

export interface UseAction<I, O, E extends string> {
  /** The input, bound to the form's fields. */
  readonly form: Reactive<I>;
  readonly pending: Readonly<Ref<boolean>>;
  /** Field → its first message, from the last failed validation. */
  readonly errors: Readonly<Ref<FormErrors<I>>>;
  /** The message for the last failure that is not about one field, or null. */
  readonly formError: Readonly<Ref<string | null>>;
  /** The value of the last success, or null. */
  readonly result: Readonly<Ref<O | null>>;
  /** The error of the last failure, or null. */
  readonly error: DeepReadonly<Ref<{ readonly code: E | TransportErrorCode; readonly details: unknown } | null>>;
  /** Sends the form; a submit while one is pending gets the pending one's outcome. */
  readonly submit: () => Promise<Outcome<O, E>>;
}

/** Binds an action to a reactive form, with its pending state, field errors and result. */
export function useAction<I extends object, O, E extends string>(
  action: Action<I, O, E>,
  initial: I,
  options: UseActionOptions<I, O> = {},
): UseAction<I, O, E> {
  const form = reactive(structuredClone(initial));
  const pending = ref(false);
  const noErrors = {} as FormErrors<I>;
  const errors = ref(noErrors) as Ref<FormErrors<I>>;
  const formError = ref<string | null>(null);
  const result = ref<O | null>(null) as Ref<O | null>;
  const error = ref<Failure<E>['error'] | null>(null) as Ref<Failure<E>['error'] | null>;
  let inFlight: Promise<Outcome<O, E>> | null = null;

  const settle = (outcome: Outcome<O, E>): Outcome<O, E> => {
    if (outcome.ok) {
      result.value = outcome.value;
      options.onSuccess?.(outcome.value, form);

      return outcome;
    }
    error.value = outcome.error;
    const fields: Record<string, string> = {};
    const elsewhere: string[] = [];
    for (const [field, messages] of Object.entries(outcome.errors)) {
      const first = messages[0];
      if (first === undefined) {
        continue;
      }
      if ((field.split(/[.[]/)[0] ?? '') in form) {
        fields[field] = first;
      } else {
        elsewhere.push(first);
      }
    }
    errors.value = fields as FormErrors<I>;
    formError.value = elsewhere.length > 0 ? elsewhere.join(' ') : describeError(outcome);

    return outcome;
  };

  const run = async (): Promise<Outcome<O, E>> => {
    errors.value = noErrors;
    formError.value = null;
    error.value = null;
    pending.value = true;
    const input = structuredClone(toRaw(form)) as I;
    try {
      const apply = options.optimistic;
      if (apply === undefined) {
        const outcome = await action(input);
        if (!outcome.ok && outcome.error.code !== 'invalid_input') {
          toast(describeError(outcome), 'error');
        }

        return settle(outcome);
      }
      let undo: () => void = () => undefined;

      return settle(await optimistic(() => { undo = apply(input); }, () => action(input), () => {
        undo();
      }));
    } catch (thrown) {
      formError.value = thrown instanceof Error ? thrown.message : 'The request failed.';
      throw thrown;
    } finally {
      pending.value = false;
      inFlight = null;
    }
  };

  return {
    form,
    pending: readonly(pending),
    errors: readonly(errors) as Readonly<Ref<FormErrors<I>>>,
    formError: readonly(formError),
    result: readonly(result) as Readonly<Ref<O | null>>,
    error: readonly(error),
    submit: () => (inFlight ??= run()),
  };
}
