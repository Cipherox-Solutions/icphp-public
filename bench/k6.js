// One endpoint per run, picked by ENDPOINT; bench/run.sh runs each in turn and collects the JSON summaries.
// Any non-2xx answer (or a 422 that is not the expected validation error) fails the run, so a refusal is never benchmarked.
import http from 'k6/http';
import { check } from 'k6';

const base = __ENV.BASE_URL || 'http://app:8000';
const auth = { Authorization: `Bearer ${__ENV.APP_API_TOKEN}` };
const json = { ...auth, 'Content-Type': 'application/json' };

const endpoints = {
    healthz: () => [http.get(`${base}/healthz`), 200],
    hello: () => [http.get(`${base}/bench/hello`, { headers: auth }), 200],
    read: () => [http.get(`${base}/bench/show-payment?id=${1 + Math.floor(Math.random() * 1000)}`, { headers: auth }), 200],
    post: () => [http.post(`${base}/billing/refund-payment`, JSON.stringify({ paymentId: 1 + Math.floor(Math.random() * 1000), amountCents: 100 }), { headers: json }), 200],
    'post-invalid': () => [http.post(`${base}/billing/refund-payment`, '{"paymentId":"x"}', { headers: json }), 422],
};

const endpoint = endpoints[__ENV.ENDPOINT];
if (endpoint === undefined) {
    throw new Error(`ENDPOINT must be one of ${Object.keys(endpoints).join(', ')}; got "${__ENV.ENDPOINT}".`);
}

export const options = {
    vus: Number(__ENV.VUS || 32),
    duration: __ENV.DURATION || '20s',
    summaryTrendStats: ['avg', 'p(50)', 'p(90)', 'p(99)', 'max'],
    thresholds: { checks: ['rate==1'] },
    discardResponseBodies: false,
};

export default function () {
    const [response, status] = endpoint();
    check(response, { [`status is ${status}`]: (r) => r.status === status });
}

export function handleSummary(data) {
    const d = data.metrics.http_req_duration.values;
    const out = {
        endpoint: __ENV.ENDPOINT,
        variant: __ENV.VARIANT,
        rps: data.metrics.http_reqs.values.rate,
        p50: d['p(50)'],
        p90: d['p(90)'],
        p99: d['p(99)'],
        max: d.max,
        requests: data.metrics.http_reqs.values.count,
        failed: data.metrics.checks.values.fails,
    };
    return { stdout: JSON.stringify(out) + '\n' };
}
