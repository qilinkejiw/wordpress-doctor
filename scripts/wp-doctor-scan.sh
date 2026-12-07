#!/usr/bin/env bash
# Read-only WordPress host/site inventory. No writes, no secrets.
set -uo pipefail

usage() {
  cat <<'EOF'
Usage: wp-doctor-scan.sh [wordpress-root]

Read-only host/site inventory. No writes.

Environment:
  WP_CLI=wp              WP-CLI binary
  WP_CLI_FLAGS=...       Extra WP-CLI flags (default: --allow-root when root)
  CURL_INSECURE=1        Skip TLS verification for local/self-signed sites
  WP_DOCTOR_DEEP=1       Include slower checks such as `wp db check`
EOF
}

case "${1:-}" in
  -h|--help) usage; exit 0 ;;
esac

ROOT="${1:-$PWD}"
WP_CLI="${WP_CLI:-wp}"
WP_CLI_FLAGS="${WP_CLI_FLAGS:-}"
CURL_INSECURE="${CURL_INSECURE:-0}"
DEEP="${WP_DOCTOR_DEEP:-0}"
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

if [ "$(id -u)" -eq 0 ] && [ -z "$WP_CLI_FLAGS" ]; then
  WP_CLI_FLAGS="--allow-root"
fi

find_root() {
  local d="$1"
  while [ "$d" != "/" ] && [ -n "$d" ]; do
    [ -f "$d/wp-config.php" ] && { printf '%s\n' "$d"; return 0; }
    d="$(dirname "$d")"
  done
  return 1
}

ROOT="$(cd "$ROOT" 2>/dev/null && pwd || true)"
if [ -z "$ROOT" ] || [ ! -f "$ROOT/wp-config.php" ]; then
  ROOT="$(find_root "$ROOT" || true)"
fi

section() { printf '\n== %s ==\n' "$*"; }
have() { command -v "$1" >/dev/null 2>&1; }

wpq() {
  if have timeout; then
    timeout 45 "$WP_CLI" $WP_CLI_FLAGS --path="$ROOT" "$@" 2>/dev/null
  else
    "$WP_CLI" $WP_CLI_FLAGS --path="$ROOT" "$@" 2>/dev/null
  fi
}

section "WordPress Doctor scan"
printf 'time: %s\n' "$(date -Is 2>/dev/null || date)"
printf 'root: %s\n' "${ROOT:-not found}"
printf 'wp-cli: %s\n' "$(command -v "$WP_CLI" 2>/dev/null || echo missing)"
printf 'php: %s\n' "$(php -r 'echo PHP_VERSION;' 2>/dev/null || echo missing)"

if [ -z "$ROOT" ]; then
  printf 'result: cannot locate wp-config.php; pass the WordPress root as argv[1]\n'
  exit 2
fi

COLLECT="$(wpq eval-file "$SCRIPT_DIR/wp-doctor-collect.php" 2>/dev/null || true)"
jget() {
  printf '%s' "$COLLECT" | php -r '
    $d = json_decode(stream_get_contents(STDIN), true);
    $p = explode(".", $argv[1]);
    foreach ($p as $k) {
      if (!is_array($d) || !array_key_exists($k, $d)) { echo "unknown"; exit; }
      $d = $d[$k];
    }
    if (is_bool($d)) { echo $d ? "yes" : "no"; }
    elseif (is_array($d)) { echo json_encode($d); }
    elseif ($d === null || $d === "") { echo "unknown"; }
    else { echo $d; }
  ' "$1" 2>/dev/null || echo unknown
}

section "Core"
printf 'wp_version: %s\n' "$(jget core.version)"
printf 'installed: %s\n' "$([ "$(jget core.version)" != "unknown" ] && echo yes || echo unknown)"
printf 'home: %s\n' "$(jget environment.home)"
printf 'siteurl: %s\n' "$(jget environment.site_url)"
printf 'multisite: %s\n' "$(jget environment.is_multisite)"
printf 'blog_public: %s\n' "$(jget core.blog_public)"
printf 'permalink: %s\n' "$(jget core.permalink_structure)"
printf 'timezone: %s\n' "$(jget core.timezone)"

section "Theme and plugins"
printf 'active_theme: %s %s\n' "$(jget theme.name)" "$(jget theme.version)"
printf 'active_plugins: %s\n' "$(jget plugins.active)"
printf 'must_use: %s\n' "$(jget plugins.must_use)"
printf 'updates_available: %s\n' "$(jget plugins.updates)"

section "Runtime and database"
if [ "$DEEP" = "1" ]; then
  printf 'db_check: %s\n' "$(wpq db check 2>/dev/null | tail -n 1 || echo unknown)"
else
  printf 'db_check: skipped (set WP_DOCTOR_DEEP=1 to run)\n'
fi
printf 'object_cache: %s\n' "$(jget cache.external_object_cache)"
printf 'cron_due: %s\n' "$(jget content.cron_due)"
printf 'rewrite_rules: %s\n' "$(jget content.rewrite_rules)"

section "Processes"
if ps -eo comm >/dev/null 2>&1; then
  printf 'php_fpm: %s\n' "$(ps -eo comm 2>/dev/null | grep -c 'php-fpm' || true)"
  printf 'wp_cron: %s\n' "$(ps -eo args 2>/dev/null | grep -c '[w]p-cron.php' || true)"
else
  printf 'php_fpm: %s\n' "$(ps aux 2>/dev/null | grep -c '[p]hp-fpm' || true)"
  printf 'wp_cron: %s\n' "$(ps aux 2>/dev/null | grep -c '[w]p-cron.php' || true)"
fi
printf 'load: %s\n' "$(uptime 2>/dev/null | sed 's/.*load averages*: //' || echo unknown)"
if have free; then
  printf 'memory: %s\n' "$(free -m 2>/dev/null | awk '/Mem:/{print $3"MiB used / "$2"MiB total"}' || echo unknown)"
else
  printf 'memory: unknown (free not available)\n'
fi
printf 'disk: %s\n' "$(df -h "$ROOT" 2>/dev/null | awk 'NR==2{print $5" used on "$6}' || echo unknown)"

section "HTTP"
SITE_URL="$(wpq option get home || true)"
if [ -n "$SITE_URL" ] && have curl; then
  CURL_OPTS=(-sS -o /dev/null --max-time 15 -A 'WordPress-Doctor/1.0')
  [ "$CURL_INSECURE" = "1" ] && CURL_OPTS+=(-k)
  printf 'note: set CURL_INSECURE=1 for self-signed/local TLS\n'
  curl "${CURL_OPTS[@]}" -w 'code=%{http_code} ttfb=%{time_starttransfer}s total=%{time_total}s size=%{size_download}\n' "$SITE_URL" || true
  printf 'headers:\n'
  curl "${CURL_OPTS[@]}" -D - "$SITE_URL" 2>/dev/null | grep -Ei '^(server|cache-control|age|vary|x-cache|cf-cache-status|content-type):' | head -n 8 || true
else
  printf 'skipped: missing site URL or curl\n'
fi

section "Recent error signals"
SEEN_LOGS=" "
for f in /var/log/nginx/error.log /var/log/nginx/*error*.log /var/log/apache2/error.log /var/log/php*-fpm.log; do
  [ -f "$f" ] || continue
  case "$SEEN_LOGS" in *" $f "*) continue ;; esac
  SEEN_LOGS="$SEEN_LOGS$f "
  n="$(tail -n 2000 "$f" 2>/dev/null | grep -Eic 'fatal|exception|timed out| 500 | 502 | 503 | 504 |redis|mysql|disk' || true)"
  [ "${n:-0}" -gt 0 ] && printf '%s: %s matching lines in last 2000\n' "$f" "$n"
done

section "Result"
printf 'scan complete; no changes were made\n'
