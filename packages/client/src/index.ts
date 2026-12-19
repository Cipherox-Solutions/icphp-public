/**
 * The runtime of an icphp typed client: calls an action over REST with the same-origin session cookie and the
 * CSRF token, reads the envelope, and carries out its effects. Generated clients call defineAction once per action.
 */

export type Method = 'GET' | 'POST';

/** The codes the REST surface itself can answer with, on top of an action's own error codes. */
export type TransportErrorCode = 'invalid_input' | 'unauthenticated' | 'forbidden' | 'malformed_request' | 'not_found';

export type ToastLevel = 'info' | 'success' | 'warning' | 'error';

export type Effect =
  | { readonly type: 'redirect'; readonly url: string }
  | { readonly type: 'toast'; readonly message: string; readonly level: ToastLevel }
  | { readonly type: 'reload' }
  | { readonly type: 'emit'; readonly event: string; readonly detail: unknown };

/** Field path → messages, from a failed validation. */
export type FieldErrors = Readonly<Record<string, readonly string[]>>;

export interface Success<O> {
  readonly ok: true;
  readonly status: number;
  readonly value: O;
  readonly effects: readonly Effect[];
}

export interface Failure<E extends string> {
  readonly ok: false;
  readonly status: number;
  readonly error: { readonly code: E | TransportErrorCode; readonly details: unknown };
  readonly errors: FieldErrors;
  readonly effects: readonly Effect[];
}

export type Outcome<O, E extends string> = Success<O> | Failure<E>;

export interface Action<I, O, E extends string> {
  (input: I): Promise<Outcome<O, E>>;
  readonly method: Method;
  readonly path: string;
  readonly id: string;
}

export interface EffectHandlers {
  redirect(url: string): void;
  reload(): void;
  toast(message: string, level: ToastLevel): void;
  emit(event: string, detail: unknown): void;
}

export interface ClientConfig {
  /** Prepended to every action path; '' for the same origin. */
  readonly baseUrl: string;
  /** The CSRF token sent as the X-CSRF-Token header; null sends none. */
  readonly csrfToken: () => string | null;
  readonly fetch: typeof fetch;
  readonly effects: EffectHandlers;
  /** The message shown for an error code; a code without one gets a sentence made from the code. */
  readonly messages: Readonly<Record<string, string>>;
}

/** Thrown when the server's reply is not an icphp envelope, or a request cannot be built. */
export class ClientError extends Error {
  public constructor(message: string, public readonly status: number | null = null) {
    super(message);
    this.name = 'ClientError';
  }
}

export const TOAST_EVENT = 'icphp:toast';

export interface ToastDetail {
  readonly message: string;
  readonly level: ToastLevel;
}

const defaultMessages: Readonly<Record<string, string>> = {
  invalid_input: 'Check the highlighted fields.',
  unauthenticated: 'Sign in to do that.',
  forbidden: 'You do not have permission to do that.',
  malformed_request: 'The request could not be read.',
  not_found: 'That could not be found.',
};

function defaultCsrfToken(): string | null {
  if (typeof document === 'undefined') {
    return null;
  }
  const meta = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]');
  if (meta !== null && meta.content !== '') {
    return meta.content;
  }
  for (const part of document.cookie.split(';')) {
    const [name, ...value] = part.trim().split('=');
    if (name === 'XSRF-TOKEN') {
      return decodeURIComponent(value.join('='));
    }
  }

  return null;
}

/** The default effects: the page navigates, and toasts and emitted events are dispatched on window. */
export const browserEffects: EffectHandlers = {
  redirect: (url) => {
    window.location.assign(url);
  },
  reload: () => {
    window.location.reload();
  },
  toast: (message, level) => window.dispatchEvent(new CustomEvent<ToastDetail>(TOAST_EVENT, { detail: { message, level } })),
  emit: (event, detail) => window.dispatchEvent(new CustomEvent(event, { detail })),
};

let config: ClientConfig = {
  baseUrl: '',
  csrfToken: defaultCsrfToken,
  fetch: (input, init) => globalThis.fetch(input, init),
  effects: browserEffects,
  messages: defaultMessages,
};

/** Changes how every action is called; unset fields keep their value. Effect handlers and messages merge. */
export function configureClient(changes: Partial<Omit<ClientConfig, 'effects' | 'messages'>> & {
  readonly effects?: Partial<EffectHandlers>;
  readonly messages?: Readonly<Record<string, string>>;
}): void {
  config = {
    ...config,
    ...changes,
    effects: { ...config.effects, ...changes.effects },
    messages: { ...config.messages, ...changes.messages },
  };
}

/** Puts a message in the page's toast region. */
export function toast(message: string, level: ToastLevel = 'info'): void {
  config.effects.toast(message, level);
}

/** The message for a failure: the configured one for its code, else a sentence made from the code. */
export function describeError(failure: Failure<string>): string {
  const code = failure.error.code;
  const message = config.messages[code];
  if (message !== undefined) {
    return message;
  }
  const words = code.replaceAll('_', ' ');

  return words.charAt(0).toUpperCase() + words.slice(1) + '.';
}

/** The typed function for one action; generated clients call this once per action exposed to REST. */
export function defineAction<I, O, E extends string>(method: Method, path: string, id: string): Action<I, O, E> {
  const call = async (input: I): Promise<Outcome<O, E>> => {
    const outcome = await send<O, E>(method, path, input);
    runEffects(outcome.effects);

    return outcome;
  };

  return Object.assign(call, { method, path, id });
}

/**
 * Optimistic UI: applies the change at once, then sends the request. On a failure, or when the request throws,
 * the change is rolled back and the error toasted; a throw is rethrown.
 */
export async function optimistic<O, E extends string>(
  apply: () => void,
  request: () => Promise<Outcome<O, E>>,
  rollback: () => void,
): Promise<Outcome<O, E>> {
  apply();
  let outcome: Outcome<O, E>;
  try {
    outcome = await request();
  } catch (error) {
    rollback();
    toast(error instanceof Error ? error.message : 'The request failed.', 'error');
    throw error;
  }
  if (!outcome.ok) {
    rollback();
    toast(describeError(outcome), 'error');
  }

  return outcome;
}

async function send<O, E extends string>(method: Method, path: string, input: unknown): Promise<Outcome<O, E>> {
  const headers: Record<string, string> = { Accept: 'application/json' };
  const token = config.csrfToken();
  if (token !== null) {
    headers['X-CSRF-Token'] = token;
  }
  let url = config.baseUrl + path;
  const init: RequestInit = { method, headers, credentials: 'same-origin' };
  if (method === 'GET') {
    const query = toQuery(input);
    url += query === '' ? '' : '?' + query;
  } else {
    headers['Content-Type'] = 'application/json';
    init.body = JSON.stringify(input ?? {});
  }
  const response = await config.fetch(url, init);
  const text = await response.text();
  let body: unknown;
  try {
    body = JSON.parse(text);
  } catch {
    throw new ClientError(`${method} ${path} answered ${response.status} with no JSON envelope: ${text.slice(0, 200)}`, response.status);
  }

  return toOutcome<O, E>(body, method, path, response.status);
}

function toQuery(input: unknown): string {
  if (input === null || input === undefined) {
    return '';
  }
  if (typeof input !== 'object' || Array.isArray(input)) {
    throw new ClientError('A GET action takes an object of single values as its input.');
  }
  const query = new URLSearchParams();
  for (const [name, value] of Object.entries(input)) {
    if (value === null || value === undefined) {
      continue;
    }
    if (typeof value === 'object') {
      throw new ClientError(`Query parameter "${name}" must be a single value; send lists to a POST action.`);
    }
    query.append(name, String(value));
  }

  return query.toString();
}

function isRecord(value: unknown): value is Record<string, unknown> {
  return typeof value === 'object' && value !== null && !Array.isArray(value);
}

function toOutcome<O, E extends string>(body: unknown, method: Method, path: string, status: number): Outcome<O, E> {
  const broken = (what: string): ClientError =>
    new ClientError(`${method} ${path} answered ${status} with a reply that is not an icphp envelope: ${what}.`, status);
  if (!isRecord(body) || typeof body['ok'] !== 'boolean' || typeof body['status'] !== 'number') {
    throw broken('no ok or status');
  }
  const effects = toEffects(body['effects'], broken);
  if (body['ok']) {
    return { ok: true, status: body['status'], value: body['value'] as O, effects };
  }
  const error = body['error'];
  if (!isRecord(error) || typeof error['code'] !== 'string') {
    throw broken('a failure with no error code');
  }

  return {
    ok: false,
    status: body['status'],
    error: { code: error['code'] as E | TransportErrorCode, details: error['details'] ?? null },
    errors: toFieldErrors(body['errors'], broken),
    effects,
  };
}

function toFieldErrors(value: unknown, broken: (what: string) => ClientError): FieldErrors {
  if (value === undefined || value === null) {
    return {};
  }
  if (!isRecord(value)) {
    throw broken('errors is not an object');
  }
  const errors: Record<string, readonly string[]> = {};
  for (const [field, messages] of Object.entries(value)) {
    if (!Array.isArray(messages) || !messages.every((message): message is string => typeof message === 'string')) {
      throw broken(`errors.${field} is not a list of messages`);
    }
    errors[field] = messages;
  }

  return errors;
}

function toEffects(value: unknown, broken: (what: string) => ClientError): readonly Effect[] {
  if (!Array.isArray(value)) {
    throw broken('effects is not a list');
  }

  return value.map((effect: unknown): Effect => {
    if (!isRecord(effect)) {
      throw broken('an effect is not an object');
    }
    switch (effect['type']) {
      case 'redirect':
        if (typeof effect['url'] === 'string') {
          return { type: 'redirect', url: effect['url'] };
        }
        break;
      case 'toast': {
        const level = effect['level'];
        if (typeof effect['message'] === 'string' && (level === 'info' || level === 'success' || level === 'warning' || level === 'error')) {
          return { type: 'toast', message: effect['message'], level };
        }
        break;
      }
      case 'reload':
        return { type: 'reload' };
      case 'emit':
        if (typeof effect['event'] === 'string') {
          return { type: 'emit', event: effect['event'], detail: effect['detail'] ?? null };
        }
        break;
    }
    throw broken(`unknown effect ${JSON.stringify(effect)}`);
  });
}

/** Carries out effects in order; a redirect or reload ends the list, since the page is leaving. */
export function runEffects(effects: readonly Effect[]): void {
  for (const effect of effects) {
    switch (effect.type) {
      case 'toast':
        config.effects.toast(effect.message, effect.level);
        break;
      case 'emit':
        config.effects.emit(effect.event, effect.detail);
        break;
      case 'redirect':
        config.effects.redirect(effect.url);
        return;
      case 'reload':
        config.effects.reload();
        return;
    }
  }
}
