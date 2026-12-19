import type { Effect } from '../src/index.js';

export interface SentRequest {
  readonly url: string;
  readonly method: string;
  readonly headers: Readonly<Record<string, string>>;
  readonly body: string | null;
  readonly credentials: RequestCredentials | null;
}

/** A fetch that records each request and answers with the next queued reply. */
export class FakeServer {
  public readonly sent: SentRequest[] = [];
  private readonly replies: { status: number; body: string }[] = [];

  public readonly fetch = (input: RequestInfo | URL, init?: RequestInit): Promise<Response> => {
    const headers = init?.headers;
    if (headers !== undefined && (headers instanceof Headers || Array.isArray(headers))) {
      throw new Error('The client sends headers as a plain object.');
    }
    this.sent.push({
      url: input instanceof Request ? input.url : input.toString(),
      method: init?.method ?? 'GET',
      headers: headers ?? {},
      body: typeof init?.body === 'string' ? init.body : null,
      credentials: init?.credentials ?? null,
    });
    const reply = this.replies.shift();
    if (reply === undefined) {
      throw new Error('No reply queued.');
    }

    return Promise.resolve(new Response(reply.body, { status: reply.status, headers: { 'Content-Type': 'application/json' } }));
  };

  public ok(value: unknown, effects: Effect[] = [], status = 200): this {
    return this.raw(status, JSON.stringify({ ok: true, status, value, effects }));
  }

  public fail(status: number, code: string, errors: Record<string, string[]> | null = null, effects: Effect[] = []): this {
    const body: Record<string, unknown> = { ok: false, status, error: { code, details: null }, effects };
    if (errors !== null) {
      body['errors'] = errors;
    }

    return this.raw(status, JSON.stringify(body));
  }

  public raw(status: number, body: string): this {
    this.replies.push({ status, body });

    return this;
  }

  public last(): SentRequest {
    const request = this.sent.at(-1);
    if (request === undefined) {
      throw new Error('Nothing was sent.');
    }

    return request;
  }
}
