# icphp/cli

The CLI surface of `icphp/actions`: every action exposed to `Icphp\Cli\Cli::class` becomes a symfony/console
command named `<space>:<action>` (`billing:refund-payment`).

```php
// bin/console
$registry = ActionRegistry::discover(__DIR__ . '/../src', 'App\\', __DIR__ . '/../var/actions.php');
$application = new Application('app');
new Cli($registry, new Pipeline($container), GrantedCaller::of('console', '*'))->addTo($application);
exit($application->run());
```

```sh
bin/console billing:refund-payment --payment-id=1 --amount-cents=250
bin/console billing:refund-payment --input='{"paymentId": 1, "amountCents": 250}'
```

## Public API (namespace `Icphp\Cli`)

- `Cli implements Surface`: `new Cli(ActionRegistry, Pipeline, Caller)`; `id()` is `cli`;
  `addTo(Application)` adds a command per exposed action; `command(ActionDefinition): ActionCommand`.
- `ActionCommand extends Command`: scalar and enum input fields are options in kebab case (`amountCents` →
  `--amount-cents`, booleans `--flag` / `--no-flag`); `--input=<json>` gives the whole input instead (nested
  DTOs, Lists and Maps need it). Option values are text, cast to the field's type.
- Output: the envelope of `icphp/actions` as pretty JSON on stdout. Exit code 0 when `ok`, 1 otherwise.
- Every command runs as the one `Caller` given to `Cli` (whoever runs the console); permissions still apply.

Requires symfony/console 7.4 or 8.
