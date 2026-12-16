#!/usr/bin/env bash
# Checks the secret guard from the deploy workflow behaves correctly: it must
# fail with a clear message when a secret is missing, and pass when all three
# are present.

set -u

check_guard() {
  local host="$1" user="$2" key="$3" label="$4"
  local output code

  # The guard body, with the GitHub expressions replaced by shell variables,
  # exactly as the runner expands them.
  output=$(
    missing=""
    [ -z "$host" ] && missing="$missing VPS_HOST"
    [ -z "$user" ] && missing="$missing VPS_USER"
    [ -z "$key" ] && missing="$missing VPS_SSH_KEY"
    if [ -n "$missing" ]; then
      echo "::error::These secrets are not set:$missing. Add them under Settings -> Secrets and variables -> Actions. See notes/AUTO-DEPLOY-GITHUB.md for the full setup."
      exit 1
    fi
    echo "all three secrets are present"
  )
  code=$?

  echo "[$label] exit=$code"
  echo "    $output"
  echo
}

echo "Secret guard behaviour"
echo "======================="
echo

check_guard "" "" "" "all missing"
check_guard "1.2.3.4" "" "" "user and key missing"
check_guard "1.2.3.4" "tii" "" "only the key missing"
check_guard "1.2.3.4" "tii" "PRIVATE-KEY-CONTENT" "all present"
