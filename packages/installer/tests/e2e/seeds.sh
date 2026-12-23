#!/bin/sh
# Generates one app per store against this checkout (--core-path), installs it, migrates, and runs the seed and
# integrations commands against real Postgres, MySQL and MongoDB. Runs in compose.test.yaml's installer-e2e service.
set -eu

PACKAGES=/app/packages
WORK=$(mktemp -d)
trap 'rm -rf "$WORK"' EXIT

fail() { echo "FAIL [$CONFIG]: $*" >&2; exit 1; }

# expect <text> <command...>: runs the command and fails unless it exits 0 and prints <text>.
expect() {
  text=$1
  shift
  output=$("$@" 2>&1) || fail "\"$*\" exited non-zero:
$output"
  case $output in
    *"$text"*) ;;
    *) fail "\"$*\" did not print \"$text\":
$output" ;;
  esac
}

composer install -d "$PACKAGES/installer" --no-progress --quiet

# agent_hooks <app> <name>: pipes Claude Code hook input into the generated hooks, as the agent would.
agent_hooks() {
  hook_app=$1
  hook_name=$2
  edit() {
    printf '{"hook_event_name":"PostToolUse","tool_name":"Edit","tool_input":{"file_path":"%s"}}' "$1" |
      CLAUDE_PROJECT_DIR="$hook_app" bash "$hook_app/.claude/hooks/after-edit.sh" 2>&1
  }

  clean="$hook_app/src/Spaces/Billing/Actions/RefundPayment.php"
  for run_label in cold warm; do
    started=$(php -r 'echo hrtime(true);')
    output=$(edit "$clean") || fail "after-edit hook failed on a clean file:
$output"
    finished=$(php -r 'echo hrtime(true);')
    [ -z "$output" ] || fail "after-edit hook printed on a clean file: $output"
    echo "single-file check ($run_label): $(( (finished - started) / 1000000 )) ms"
  done

  output=$(edit "$hook_app/README.md") || fail "after-edit hook failed on a non-PHP file: $output"
  printf '<?php\n\ndeclare(strict_types=1);\n\nnamespace App;\n\nclass Bad\n{\n}\n' >"$hook_app/src/Bad.php"
  status=0
  output=$(edit "$hook_app/src/Bad.php") || status=$?
  [ "$status" -eq 2 ] || fail "after-edit hook exited $status on a bad file, expected 2:
$output"
  case $output in *icphp.classNotFinal*) ;; *) fail "after-edit hook did not name icphp.classNotFinal:
$output" ;; esac
  rm "$hook_app/src/Bad.php"
  echo "hooks ok $hook_name"
}

run() {
  CONFIG=$1
  shift
  echo "== $CONFIG"
  app="$WORK/$CONFIG"
  php "$PACKAGES/installer/bin/icphp" new "$app" --kit=light --app-cli --tests=phpunit --core-path="$PACKAGES/core" --no-interaction "$@" >/dev/null
  composer install -d "$app" --no-progress --quiet
  composer install -d "$app/.cli" --no-progress --quiet
  cd "$app"
  php .cli/console generate >/dev/null || fail 'generate failed'

  if [ -f config/migrations.php ]; then
    php bin/console migrations:migrate --no-interaction >/dev/null || fail 'migrations:migrate failed'
  fi

  expect 'pending' php bin/console seed:status
  expect 'would run billing.reference-payment' php bin/console seed --dry-run
  expect '1 ran, 0 had run before.' php bin/console seed
  expect '0 ran, 1 had run before.' php bin/console seed
  expect 'ran billing.sample-payments' php bin/console seed --context=sample
  status=$(php bin/console seed:status)
  case $status in *pending*) fail "seeders still pending: $status" ;; esac
  expect 'Unknown seed context "demo"' sh -c '! php bin/console seed --context=demo'

  expect 'missing' php bin/console integrations:list
  expect 'configured' env MAIL_HOST=smtp.example.test MAIL_PORT=587 MAIL_FROM=app@example.test MAIL_API_KEY=e2e-key php bin/console integrations:list
  expect 'MAIL_PORT' sh -c '! env MAIL_HOST=smtp.example.test MAIL_PORT=not-a-port MAIL_FROM=a@example.test MAIL_API_KEY=k php bin/console integrations:list'

  output=$(php .cli/console check 2>&1) || fail "check failed on the generated app:
$output"
  agent_hooks "$app" "$CONFIG"
  cd /
  echo "ok $CONFIG"
}

DATABASE_URL="postgresql://icphp:icphp@$POSTGRES_HOST:5432/icphp?serverVersion=17&charset=utf8" \
  run doctrine-postgres --database=relational --orm=doctrine --engine=postgres
DATABASE_URL="mysql://icphp:icphp@$MYSQL_HOST:3306/icphp?serverVersion=8.4&charset=utf8mb4" \
  run dbal-mysql --database=relational --orm=dbal --engine=mysql
DATABASE_URL="sqlite:///cycle.db" \
  run cycle-sqlite --database=relational --orm=cycle --engine=sqlite
MONGODB_URL="mongodb://$MONGO_HOST:27017" MONGODB_DB=e2e_seeds \
  run document-mongo --database=document

echo 'All seed e2e configs passed.'
