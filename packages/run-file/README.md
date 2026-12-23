# icphp run-file

Run files are YAML or JSON files that list action calls, the way a CloudFormation template lists resources. They are one
more interface over the same actions. Each step becomes the exact call the CLI makes (locally) or the REST surface
receives (remotely), so a run file has no logic of its own.

## Example

```yaml
# yaml-language-server: $schema=./run.schema.json
version: 1
vars:
  payment: 1
  reason: duplicate charge
defaults:
  billing.refund-payment:          # deep-merged under every step of this action
    reason: ${reason}
steps:
  - name: Refund part of the payment
    action: billing.refund-payment
    input:
      paymentId: ${payment}        # a whole-value placeholder keeps the variable's type (int here)
      amountCents: 500
  - action: billing.refund-payment
    input: { paymentId: "${payment}", amountCents: 200 }
```

```sh
bin/console file:run run/refunds.yaml                     # run as the console's caller
bin/console file:run run/refunds.yaml --var payment=2     # set a declared variable (read as YAML: 2 is an int)
bin/console file:run run/refunds.yaml --plan              # dry run
ICPHP_REMOTE_TOKEN=... bin/console file:run run/refunds.yaml --remote=https://app.example.com --prefix=/rest
bin/console file:schema --out=run.schema.json             # the run file's JSON Schema, for editors
bin/console file:schema billing.refund-payment            # one action's input schema
```

- Wire it into an app's console: `new RunFiles($registry, $pipeline, $caller)->addTo($application);`.
- The output is JSON: `{"ok": true, "steps": [{"path", "name", "action", "status", "outcome"}]}`, where `outcome` is
  the action's envelope. The exit code is 0 only when every step is ok.

## Format

- `version: 1` (required), `vars` (name → scalar), `defaults` (action id → partial input), `steps` (required, at
  least one).
- A step is `{action, name?, input?}`. Its input is the action's defaults with the step's input deep-merged over them.
- `${name}` as a whole value is replaced by the variable with its type. Inside a longer string the value is
  interpolated as text. `$${` writes a literal `${`.
- In YAML flow style (`{ ... }`) quote a placeholder: `"${payment}"`. Unquoted, `{` starts a nested mapping. Block
  style needs no quotes.
- Only declared `vars` can be set with `--var`, and every placeholder must name a declared variable.

## Validation and running

- The whole file is checked before anything runs. Problems come with paths such as `steps[1].input.amountCents`:
  - its structure and the schema;
  - unknown actions and undeclared variables;
  - every step's input, through the same mapper as the CLI and REST;
  - locally, every step's permission.
- One problem or refusal means nothing runs.
- Steps run in order and stop at the first that is not ok; the rest are reported as `skipped`.
- Local runs use the actions exposed to the CLI. Remote runs use the actions exposed to REST and send them with
  `Icphp\Client\RestClient`. The bearer token comes only from `ICPHP_REMOTE_TOKEN`.
- `--plan` checks every step and, for an action with a public `plan()` method, calls it instead of `__invoke()`.
  `plan()` takes the same input and returns the same result type, with no effects. Steps of other actions are
  reported as `checked`. A remote plan only validates, and reports the request each step would send.
