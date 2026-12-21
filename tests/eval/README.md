# Agent eval

Does a coding agent, given only a fresh Ironclad PHP app and a task, produce code that passes `check` and the tests?
The eval generates an app, hands the agent a task and asserts the result. It is not part of CI: it needs an agent,
takes minutes and costs tokens.

```bash
tests/eval/run.sh --reference
tests/eval/run.sh --agent 'claude -p "$(cat "$EVAL_PROMPT_FILE")" --permission-mode acceptEdits'
tests/eval/run.sh --agent 'codex exec "$(cat "$EVAL_PROMPT_FILE")"'
```

- `--reference` applies a scripted solution (`reference.sh`) and runs the assertions on it, with no agent. Run it after
  changing a scenario or the installer: it proves the assertions pass on a correct answer.
- `--agent '<command>'` runs any agent CLI with the generated app as its working directory. The command reads the task
  from `$EVAL_PROMPT_FILE`; `$EVAL_APP_DIR` is the app folder and `$EVAL_APP` its launcher name. The agent's exit code is
  ignored: only the assertions decide.
- `--scenario <name>` picks a folder in `scenarios/` (default `cancel-order`).
- Exit code 0 means every assertion passed. Needs Docker and bash; the agent runs on the host, so a Linux, macOS or WSL
  host with PHP 8.4+ lets it run `./eval check` and `./eval test` itself (without PHP they use Docker).
- Set `PHP_VERSION=8.5` for the other PHP, `KEEP_TOOLS=1` to reuse the toolbox image between runs.

## Scenario

A scenario is a folder under `scenarios/`:

| File | Role |
|---|---|
| `prompt.md` | The task, written as a user would. |
| `reference.sh` | A correct solution, run in the app folder (`--reference` only). |
| `assert.sh` | The checks, run in the app folder after the agent: `check` passes, tests pass, and what the task asked for exists. |

`cancel-order`: add an `orders.cancel-order` action with a permission and a test.
