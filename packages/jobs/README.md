# icphp/jobs

The jobs surface of `icphp/actions`: an action exposed to `Icphp\Jobs\Job::class` runs in the background on
Symfony Messenger, Redis (phpredis) by default.

```php
$jobs = new Jobs($registry, new Pipeline($container), new RedisQueues('redis://redis:6379'), $logger);
$jobs->job()->dispatch('reports.build-report', ['name' => 'q1'], $caller);   // Outcome
$console->addCommand($jobs->workCommand());                                    // jobs:work reports --limit=10
```

- **Dispatch checks first.** `Job::dispatch` runs the permission check and input validation now; a refused or
  invalid job returns its envelope and never reaches the queue. The ok value is `{action, queue}`.
- **The worker checks again.** The message carries the input as JSON and a caller snapshot (id plus the one
  permission the action needs); the worker runs it through the shared pipeline.
- **An error envelope is final** (`JobFailed`, unrecoverable). Exceptions thrown by the action are retried only
  as `#[Retry]` says; without it, never.
- Core attributes on the action:
  - `#[Queue('reports')]`: one transport per queue (Redis stream `icphp.jobs.reports`); `default` otherwise.
  - `#[Retry(times: 3, backoff: Backoff::Exponential, delaySeconds: 1)]`.
  - `#[Timeout(minutes: 30)]`: SIGALRM stops the job (`JobTimedOut`), needs `ext-pcntl`.
  - `#[Schedule('0 3 * * *')]`: `jobs:work schedule` runs the scheduler, which queues the job as caller
    `schedule`, granted only that action's permission. A scheduled action must run without input.
- The outcome log: info `Job <id> done: <envelope>`, error `Job <id> failed: <envelope>`, warning when it threw.

## Public API

- `Job` (implements `Surface`, `id()` = `jobs`): `dispatch(action, values, caller): Outcome`.
- `Jobs`: `__construct(registry, pipeline, QueueTransports, logger, clock)`, `job()`, `queues()`, `transport(name)`,
  `bus()`, `events()`, `worker(name, ...names)`, `workCommand()`, `dispatchCommand(caller)`; `Jobs::SCHEDULER` = `schedule`.
- `DispatchCommand`: `jobs:dispatch <action> --input=<json>`.
- `QueueTransports` (`forQueue(queue): TransportInterface`), `RedisQueues(dsn)`.
- `JobPolicy::of(action)`, `JobMessage`, `ScheduledJob`, `JobFailed`, `JobTimedOut`.
- Messenger parts: `JobHandler`, `ScheduledJobHandler`, `RetryStrategy`, `TimeoutMiddleware`, `JobSchedule`,
  `ReportOutcomes`, `Transports`, `RetryStrategies`, `NoBuses`.
