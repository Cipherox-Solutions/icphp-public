import { configureClient, type Action } from '@icphp/client';

/**
 * Calls a public #[Reads] action while `astro build` runs and returns its value.
 * ICPHP_API is the PHP app to read from (default http://localhost:8000); a failed call fails the build.
 */
export async function buildTimeValue<I, O, E extends string>(action: Action<I, O, E>, input: I): Promise<O> {
  const api: unknown = import.meta.env['ICPHP_API'];
  configureClient({ baseUrl: typeof api === 'string' && api !== '' ? api : 'http://localhost:8000' });
  const outcome = await action(input);
  if (!outcome.ok) {
    throw new Error(`Build-time call to ${action.id} failed: ${JSON.stringify(outcome)}`);
  }

  return outcome.value;
}
