#!/usr/bin/env bash
# =============================================================================
# run_req5_tests.sh - Requirement 5 proof: Scalability & Load Distribution
# Run from the project root (next to docker-compose.yml) with Git Bash or WSL:
#
#   bash run_req5_tests.sh proof       # BEFORE vs AFTER proof of the hidden local-state problems (recommended)
#   bash run_req5_tests.sh all         # pre + lb + hidden + workers + failover + wfailover
#   bash run_req5_tests.sh <one of>    # pre | lb | state | hidden | workers | failover | wfailover
#
# Evidence is saved to req5-evidence/<timestamp>/ (report.txt + raw result files).
# =============================================================================
set -u

BASE="${BASE:-http://localhost:8000}"
RMQ="${RMQ:-http://localhost:15672}"
CUST_PHONE="${CUST_PHONE:-0985804221}"; CUST_PASS="${CUST_PASS:-12345678}"
ADMIN_PHONE="${ADMIN_PHONE:-0985804229}"; ADMIN_PASS="${ADMIN_PASS:-12345678}"
REQS="${REQS:-500}"      # requests in the load-distribution test
CONC="${CONC:-20}"       # concurrency
JOBS="${JOBS:-300}"      # queue jobs in the workers test
MODE="${1:-all}"
BEFORE_FILE="docker-compose.before.yml"

OUT="req5-evidence/$(date +%Y%m%d-%H%M%S)"
mkdir -p "$OUT"
exec > >(tee "$OUT/report.txt") 2>&1

PASS=0; FAIL=0; SKIP=0; CONFIRMED=0; NOTREPRO=0
PHASE="normal"   # "before" = we EXPECT the problem to appear (a failing check proves the problem)

# Checks whose result depends on the phase (used for the local-state problems)
ok()  { if [ "$PHASE" = before ]; then echo "  [NOT REPRODUCED] $*"; NOTREPRO=$((NOTREPRO+1)); else echo "  [PASS] $*"; PASS=$((PASS+1)); fi; }
bad() { if [ "$PHASE" = before ]; then echo "  [PROBLEM CONFIRMED] $*"; CONFIRMED=$((CONFIRMED+1)); else echo "  [FAIL] $*"; FAIL=$((FAIL+1)); fi; }
# Sanity checks that must always pass in every phase
chk_ok()  { echo "  [OK] $*"; }
chk_bad() { echo "  [FAIL] $*"; FAIL=$((FAIL+1)); }
skip()  { echo "  [SKIP] $*"; SKIP=$((SKIP+1)); }
info()  { echo "  $*"; }
title() { echo; echo "=== $* ==="; }
now()   { date -u +%Y-%m-%dT%H:%M:%SZ; }

# One request: prints "<http_code> <upstream that served it> <time_seconds>"
probe() { # $1=url  $2=token (optional)
  local auth=()
  [ -n "${2:-}" ] && auth=(-H "Authorization: Bearer $2")
  curl -s -o /dev/null -D - -w "TIME %{time_total}\n" -H "Accept: application/json" "${auth[@]}" "$1" 2>/dev/null \
    | tr -d '\r' \
    | awk 'NR==1{c=$2} tolower($1)=="x-upstream-addr:"{u=$2} /^TIME /{t=$2} END{print (c==""?"000":c), (u==""?"-":u), t}'
}
export -f probe

load() { # $1=url $2=number of requests $3=concurrency $4=token
  seq 1 "$2" | xargs -P "$3" -I{} bash -c 'probe "$0" "$1"' "$1" "${4:-}"
}

tally() { # reads probe results from stdin and prints the distribution
  awk '{c[$1]++; u[$2]++; n++; if($3>m)m=$3}
       END{for(k in c) printf "    HTTP %s : %d\n",k,c[k];
           for(k in u) printf "    upstream %-22s : %d (%.1f%%)\n",k,u[k],100*u[k]/n;
           printf "    total=%d  slowest=%.2fs\n",n,m}'
}

login() { # $1=phone $2=password -> prints the access token (empty on failure)
  local resp tok
  resp=$(curl -s -X POST "$BASE/api/v1/auth/login" -H 'Content-Type: application/json' -H 'Accept: application/json' \
    -d "{\"phone\":\"$1\",\"password\":\"$2\",\"fcm_token\":\"req5-test-device\"}")
  tok=$(echo "$resp" | grep -o '"access_token":"[^"]*"' | head -1 | cut -d'"' -f4)
  [ -z "$tok" ] && echo "    login failed for $1. Server said: $(echo "$resp" | head -c 220)" >&2
  echo "$tok"
}

queue_msgs() { # messages (ready + unacked) in the "notifications" queue
  curl -s -u guest:guest "$RMQ/api/queues/%2F/notifications" | grep -o '"messages":[0-9]*' | head -1 | cut -d: -f2
}

wait_queue_empty() { # $1=max seconds
  local i m
  for i in $(seq 1 "$1"); do
    m=$(queue_msgs); [ "${m:-x}" = "0" ] && return 0; sleep 1
  done
  return 1
}

dispatch_jobs() { # $1=count - publishes real notification jobs to RabbitMQ from inside one replica
  docker compose exec -T shop-app php artisan tinker --execute="
\$u = App\\Modules\\Users\\Models\\User::first();
for (\$i = 0; \$i < $1; \$i++) {
  App\\Modules\\Notifications\\Jobs\\SendOrderPlacedNotificationJob::dispatch([
    'order_id' => (string) Illuminate\\Support\\Str::uuid(), 'user_id' => \$u->id,
    'customer_name' => 'Req5 test', 'customer_email' => 'req5@example.test', 'total_amount' => '10.00',
    'item_count' => 1, 'placed_at' => now()->toIso8601String(),
  ]);
}
echo 'dispatched $1';"
  echo
}

done_per_worker() { # $1=since - number of finished jobs per worker container (from the worker logs)
  docker compose logs --since "$1" notification-worker 2>/dev/null \
    | grep "SendOrderPlacedNotificationJob" | grep "DONE" | awk '{print $1}' | sort | uniq -c
}

wait_healthy() { # $1=container id, $2=seconds
  local i
  for i in $(seq 1 "$2"); do
    [ "$(docker inspect -f '{{.State.Health.Status}}' "$1" 2>/dev/null)" = "healthy" ] && return 0; sleep 1
  done
  return 1
}

refresh_apps() {
  APPS=($(docker compose ps -q shop-app 2>/dev/null))
  WORKERS=($(docker compose ps -q notification-worker 2>/dev/null))
}

wait_ready() { # waits until the 3 app replicas are healthy (+ nginx DNS refresh)
  local i c all=0
  info "Waiting for the 3 app replicas to become healthy..."
  for i in $(seq 1 90); do
    refresh_apps; all=1
    [ "${#APPS[@]}" -eq 3 ] || all=0
    for c in "${APPS[@]}"; do
      [ "$(docker inspect -f '{{.State.Health.Status}}' "$c" 2>/dev/null)" = "healthy" ] || all=0
    done
    [ "$all" -eq 1 ] && break
    sleep 1
  done
  sleep 6   # nginx resolver cache (valid=5s) must pick up the new container addresses
  if [ "$all" -eq 1 ]; then info "Replicas are healthy."; else info "WARNING: replicas not healthy after 90s."; fi
}

show_ipmap() { # maps each upstream IP to its container name (proof the traffic goes to different real containers)
  local c
  info "Upstream address -> container:"
  for c in "${APPS[@]}"; do
    docker inspect -f '    {{range .NetworkSettings.Networks}}{{.IPAddress}}{{end}}:9000  =  {{.Name}}' "$c"
  done | tee -a "$OUT/ipmap.txt"
}

ensure_before_file() {
  [ -f "$BEFORE_FILE" ] && return 0
  cat > "$BEFORE_FILE" <<'YML'
# "BEFORE the fix" state: cache and sessions are stored in local files inside each replica
services:
  shop-app:
    environment:
      CACHE_STORE: file
      SESSION_DRIVER: file
YML
  info "Created $BEFORE_FILE"
}

switch_before() {
  ensure_before_file
  info "Recreating shop-app replicas with LOCAL cache/session (the state before the fix)..."
  docker compose -f docker-compose.yml -f "$BEFORE_FILE" up -d --force-recreate shop-app > "$OUT/switch-before.log" 2>&1 \
    || { info "Could not start the BEFORE configuration. See $OUT/switch-before.log"; tail -5 "$OUT/switch-before.log"; }
  wait_ready
}

switch_after() {
  info "Recreating shop-app replicas with the SHARED Redis state (the fixed configuration)..."
  docker compose up -d --force-recreate shop-app > "$OUT/switch-after.log" 2>&1 \
    || { info "Could not start the normal configuration. See $OUT/switch-after.log"; tail -5 "$OUT/switch-after.log"; }
  wait_ready
}

refresh_apps

# ---------------------------------------------------------------- Mail safety for load tests
# The workers in docker-compose.yml use REAL SMTP (Gmail). Sending hundreds of test emails there hits Gmail's daily
# sending limit (550 5.4.5) and blocks the sender account. For load tests we temporarily point the workers to Mailpit.
MAIL_TEST_FILE="docker-compose.test-mail.yml"
WORKERS_SWITCHED=0

ensure_safe_mail() {
  local host
  host=$(docker compose exec -T notification-worker printenv MAIL_HOST 2>/dev/null | tr -d '\r')
  if [ "$host" = "mailpit" ]; then info "Workers already send to Mailpit (safe for load tests)."; return 0; fi
  info "Workers use REAL SMTP (MAIL_HOST=${host:-unknown}). Switching them to Mailpit for this test (no real emails)..."
  if [ ! -f "$MAIL_TEST_FILE" ]; then
    cat > "$MAIL_TEST_FILE" <<'YML'
# Load-test mail override: workers send to Mailpit (http://localhost:8025) instead of the real SMTP server
services:
  notification-worker:
    environment:
      MAIL_HOST: mailpit
      MAIL_PORT: "1025"
      MAIL_USERNAME: ""
      MAIL_PASSWORD: ""
      MAIL_ENCRYPTION: ""
YML
  fi
  docker compose -f docker-compose.yml -f "$MAIL_TEST_FILE" up -d --force-recreate notification-worker > "$OUT/switch-workers-mailpit.log" 2>&1 \
    || { info "Could not switch the workers to Mailpit. See $OUT/switch-workers-mailpit.log"; tail -5 "$OUT/switch-workers-mailpit.log"; }
  WORKERS_SWITCHED=1
  sleep 12
  refresh_apps
}

restore_mail() {
  if [ "$WORKERS_SWITCHED" -eq 1 ]; then
    echo; echo "Restoring the workers to the normal (real SMTP) configuration..."
    docker compose up -d --force-recreate notification-worker > /dev/null 2>&1
  fi
}
trap restore_mail EXIT

# ---------------------------------------------------------------- 0) Setup check
t_pre() {
  title "0) Setup: 3 app replicas + 3 workers"
  [ "${#APPS[@]}" -eq 3 ] && chk_ok "shop-app replicas = 3" || chk_bad "shop-app replicas = ${#APPS[@]} (expected 3)"
  local c unhealthy=0
  for c in "${APPS[@]}"; do
    [ "$(docker inspect -f '{{.State.Health.Status}}' "$c")" = "healthy" ] || unhealthy=1
  done
  [ "$unhealthy" -eq 0 ] && chk_ok "all 3 replicas are healthy" || chk_bad "at least one replica is not healthy"
  [ "${#WORKERS[@]}" -eq 3 ] && chk_ok "notification-worker replicas = 3" || chk_bad "notification-worker replicas = ${#WORKERS[@]} (expected 3)"
  show_ipmap
  for c in "${WORKERS[@]}"; do
    info "$(docker inspect -f '{{.Name}} running={{.State.Running}} restarts={{.RestartCount}}' "$c")"
  done
}

# ---------------------------------------------------------------- 1) Load distribution
t_lb() {
  title "1) Load distribution: $REQS requests, concurrency $CONC"
  local T0; T0=$(now)
  load "$BASE/up" "$REQS" "$CONC" > "$OUT/lb-up.txt"
  tally < "$OUT/lb-up.txt"
  show_ipmap
  local non200 nup minshare
  non200=$(awk '$1!=200' "$OUT/lb-up.txt" | wc -l)
  nup=$(awk '{print $2}' "$OUT/lb-up.txt" | sort -u | wc -l)
  minshare=$(awk '{u[$2]++;n++} END{m=1; for(k in u){s=u[k]/n; if(s<m)m=s}; print m}' "$OUT/lb-up.txt")
  [ "$non200" -eq 0 ] && ok "all $REQS requests returned HTTP 200" || bad "$non200 requests did not return 200"
  [ "$nup" -eq 3 ] && ok "requests were served by 3 different replicas" || bad "served by $nup replicas (expected 3)"
  awk -v m="$minshare" 'BEGIN{exit !(m>=0.25)}' \
    && ok "distribution is even (least-used replica got $(awk -v m="$minshare" 'BEGIN{printf "%.0f", m*100}')%)" \
    || bad "distribution is uneven (a replica got less than 25%)"
  sleep 2
  docker compose logs --no-log-prefix --since "$T0" nginx 2>/dev/null | grep -o 'upstream=[^ ]*' | sort | uniq -c > "$OUT/nginx-upstreams.txt"
  info "Independent evidence from the nginx access log (upstream=...):"; sed 's/^/    /' "$OUT/nginx-upstreams.txt"

  info "-- Same test on an authenticated endpoint that hits the database and Redis (GET /api/v1/orders)"
  local tok; tok=$(login "$CUST_PHONE" "$CUST_PASS")
  if [ -z "$tok" ]; then skip "could not log in as the customer"; return; fi
  load "$BASE/api/v1/orders" 200 "$CONC" "$tok" > "$OUT/lb-orders.txt"
  tally < "$OUT/lb-orders.txt"
  [ "$(awk '$1!=200' "$OUT/lb-orders.txt" | wc -l)" -eq 0 ] && ok "200 authenticated requests all returned 200" || bad "some authenticated requests failed"
  [ "$(awk '{print $2}' "$OUT/lb-orders.txt" | sort -u | wc -l)" -eq 3 ] && ok "authenticated requests were spread over 3 replicas" || bad "authenticated requests were not spread over 3 replicas"
}

# ---------------------------------------------------------------- 2) Hidden problems: local state
t_state() {
  title "2a) Logout is honoured by ALL replicas (JWT blacklist must be shared)"
  local tok; tok=$(login "$CUST_PHONE" "$CUST_PASS")
  if [ -z "$tok" ]; then skip "could not log in as the customer"; return; fi
  load "$BASE/api/v1/orders" 30 1 "$tok" > "$OUT/logout-before-$PHASE.txt"
  [ "$(awk '$1==200' "$OUT/logout-before-$PHASE.txt" | wc -l)" -eq 30 ] \
    && chk_ok "before logout: 30/30 requests accepted" || chk_bad "before logout: not all requests returned 200"
  curl -s -o /dev/null -X POST "$BASE/api/v1/auth/logout" -H "Authorization: Bearer $tok" -H 'Accept: application/json'
  load "$BASE/api/v1/orders" 30 1 "$tok" > "$OUT/logout-after-$PHASE.txt"
  tally < "$OUT/logout-after-$PHASE.txt"
  local accepted; accepted=$(awk '$1==200' "$OUT/logout-after-$PHASE.txt" | wc -l)
  [ "$accepted" -eq 0 ] && ok "after logout: every replica rejects the token (30/30 = 401)" \
    || bad "after logout: $accepted of 30 requests were STILL accepted (some replicas do not see the revocation)"

  title "2b) Rate-limit counter is shared by all replicas"
  local p; p="09$(printf '%08d' $(( (RANDOM * RANDOM) % 100000000 )))" i
  for i in $(seq 1 20); do
    curl -s -o /dev/null -w "%{http_code}\n" -X POST "$BASE/api/v1/auth/resend-otp" \
      -H 'Content-Type: application/json' -H 'Accept: application/json' -d "{\"phone\":\"$p\"}"
  done | sort | uniq -c > "$OUT/ratelimit-$PHASE.txt"
  sed 's/^/    /' "$OUT/ratelimit-$PHASE.txt"
  local blocked allowed
  blocked=$(awk '$2==429{print $1}' "$OUT/ratelimit-$PHASE.txt"); blocked=${blocked:-0}
  allowed=$((20 - blocked))
  info "Configured limit: 5 attempts / 30 min per (phone + IP). Requests that got through: $allowed of 20"
  [ "$allowed" -le 5 ] && ok "limit is enforced globally (not multiplied by the number of replicas)" \
    || bad "$allowed requests got through (> 5): each replica counts separately"
}

t_hidden() {
  t_state

  title "2c) Product edit is visible immediately on ALL replicas (shared catalogue cache)"
  local at pid slug orig new body n=0 i code
  at=$(login "$ADMIN_PHONE" "$ADMIN_PASS")
  if [ -z "$at" ]; then skip "could not log in as the admin"
  else
    body=$(curl -s -H 'Accept: application/json' "$BASE/api/v1/products?per_page=1")
    pid="${PRODUCT_ID:-$(echo "$body" | grep -o '"id":"[^"]*"' | head -1 | cut -d'"' -f4)}"
    slug="${PRODUCT_SLUG:-$(echo "$body" | grep -o '"slug":"[^"]*"' | head -1 | cut -d'"' -f4)}"
    if [ -z "$pid" ] || [ -z "$slug" ]; then skip "no product found (set PRODUCT_ID and PRODUCT_SLUG)"
    else
      orig=$(curl -s -H 'Accept: application/json' "$BASE/api/v1/products/$slug" | grep -o '"name":"[^"]*"' | head -1 | cut -d'"' -f4)
      for i in 1 2 3 4 5 6; do curl -s -o /dev/null "$BASE/api/v1/products/$slug"; done   # warm the cache on every replica
      new="REQ5-$(date +%s)"
      code=$(curl -s -o /dev/null -w "%{http_code}" -X PUT "$BASE/api/v1/admin/products/$pid" \
        -H "Authorization: Bearer $at" -H 'Content-Type: application/json' -H 'Accept: application/json' \
        -d "{\"id\":\"$pid\",\"name\":\"$new\"}")
      if [ "$code" != "200" ]; then skip "product update returned HTTP $code (check the request fields)"
      else
        for i in $(seq 1 30); do
          curl -s -H 'Accept: application/json' "$BASE/api/v1/products/$slug" | grep -q "$new" && n=$((n+1))
        done
        [ "$n" -eq 30 ] && ok "30/30 reads returned the new name immediately" \
          || bad "only $n/30 reads returned the new name (the slug may change with the name, or the cache is local)"
        curl -s -o /dev/null -X PUT "$BASE/api/v1/admin/products/$pid" -H "Authorization: Bearer $at" \
          -H 'Content-Type: application/json' -H 'Accept: application/json' -d "{\"id\":\"$pid\",\"name\":\"${orig:-Product}\"}"
        info "Original product name restored"
      fi
    fi
  fi

  title "2d) Files stored locally: shared volumes (product images + logs)"
  if [ "${#APPS[@]}" -lt 3 ]; then skip "need 3 replicas"
  else
    local m="req5-marker-$(date +%s)" good=1 c
    docker exec "${APPS[0]}" sh -c "echo ok > /var/www/storage/app/public/$m.txt && echo ok > /var/www/storage/logs/$m.log" 2>/dev/null
    for c in "${APPS[1]}" "${APPS[2]}"; do
      docker exec "$c" sh -c "test -f /var/www/storage/app/public/$m.txt && test -f /var/www/storage/logs/$m.log" 2>/dev/null || good=0
    done
    [ "$good" -eq 1 ] && ok "a file written by replica 1 is visible in replicas 2 and 3 (storage/app/public and storage/logs)" \
      || bad "the file is not visible on all replicas: storage is local"
    [ "$(curl -s -o /dev/null -w '%{http_code}' "$BASE/storage/$m.txt")" = "200" ] \
      && ok "nginx serves the file from the same shared volume" || bad "nginx cannot see the file"
    docker exec "${APPS[0]}" sh -c "rm -f /var/www/storage/app/public/$m.txt /var/www/storage/logs/$m.log" 2>/dev/null
  fi

  title "2e) Database connections: replicas x pm.max_children must stay below max_connections"
  local maxc children conns
  children=$(grep -E '^pm.max_children' shop-app/www.conf 2>/dev/null | awk -F= '{gsub(/ /,"",$2); print $2}')
  maxc=$(docker compose exec -T primary-main-db psql -U main-service-db-un -d main-service-db -tAc "show max_connections" 2>/dev/null | tr -d '\r ')
  conns=$(docker compose exec -T primary-main-db psql -U main-service-db-un -d main-service-db -tAc "select count(*) from pg_stat_activity" 2>/dev/null | tr -d '\r ')
  if [ -z "$children" ] || [ -z "$maxc" ]; then skip "could not read the values"
  else
    info "3 replicas x $children = $((3*children)) max connections | max_connections=$maxc | current connections=$conns"
    [ $((3*children)) -lt "$maxc" ] && ok "theoretical maximum is below max_connections" || bad "PostgreSQL connections could be exhausted"
  fi
}

# ---------------------------------------------------------------- 3) Service continuity
t_failover() {
  title "3) Kill one app replica in the middle of a continuous load"
  [ "${#APPS[@]}" -eq 3 ] || { skip "need 3 replicas"; return; }
  local victim="${APPS[0]}" end=$((SECONDS+25))
  : > "$OUT/failover.txt"
  ( while [ $SECONDS -lt $end ]; do
      seq 1 10 | xargs -P 10 -I{} bash -c 'probe "$0"' "$BASE/up" >> "$OUT/failover.txt"
    done ) &
  local lp=$!
  sleep 5
  info "Killing replica: $(docker inspect -f '{{.Name}}' "$victim") (docker kill = sudden stop)"
  docker kill "$victim" > /dev/null
  wait "$lp"
  tally < "$OUT/failover.txt"
  local bad_codes slow
  bad_codes=$(awk '$1!=200' "$OUT/failover.txt" | wc -l)
  slow=$(awk '$3>1.5' "$OUT/failover.txt" | wc -l)
  [ "$bad_codes" -eq 0 ] && ok "zero failed requests while a replica was down (all HTTP 200)" || bad "$bad_codes requests failed while a replica was down"
  info "Requests slower than 1.5s: $slow (they waited fastcgi_connect_timeout=2s, then nginx retried another replica)"
  info "Replicas that served the most recent requests:"
  awk '{print $2}' "$OUT/failover.txt" | tail -60 | sort | uniq -c | sed 's/^/    /'

  info "-- Restarting the killed replica and checking it rejoins the rotation"
  docker start "$victim" > /dev/null
  wait_healthy "$victim" 60 && chk_ok "replica is healthy again" || chk_bad "replica did not become healthy within 60s"
  sleep 8   # nginx resolver valid=5s
  load "$BASE/up" 90 10 > "$OUT/failover-recovered.txt"
  [ "$(awk '{print $2}' "$OUT/failover-recovered.txt" | sort -u | wc -l)" -eq 3 ] \
    && ok "traffic is again spread over 3 replicas" || bad "traffic is not spread over 3 replicas again"
}

# ---------------------------------------------------------------- 4) Workers
t_workers() {
  title "4) Three workers share one queue ($JOBS jobs)"
  ensure_safe_mail
  local T0; T0=$(now)
  info "Queue before: $(queue_msgs) messages"
  dispatch_jobs "$JOBS" | tee "$OUT/dispatch.txt"
  info "Right after publishing: $(queue_msgs) messages in the queue"
  wait_queue_empty 120 && ok "the queue was drained completely" || bad "the queue did not drain within 120s"
  done_per_worker "$T0" | tee "$OUT/workers-distribution.txt" | sed 's/^/    /'
  local total nw
  total=$(awk '{s+=$1} END{print s+0}' "$OUT/workers-distribution.txt")
  nw=$(wc -l < "$OUT/workers-distribution.txt")
  [ "$total" -ge "$JOBS" ] && ok "$total jobs processed (expected $JOBS)" || bad "only $total of $JOBS jobs processed"
  [ "$nw" -eq 3 ] && ok "all 3 workers took part in the processing" \
    || bad "only $nw worker(s) took part (try a larger JOBS, or re-enable the sleep line in the job to see the split clearly)"
}

t_wfailover() {
  title "5) Kill a worker while it is processing: no message may be lost"
  ensure_safe_mail
  [ "${#WORKERS[@]}" -eq 3 ] || { skip "need 3 workers"; return; }
  local victim="${WORKERS[0]}" T0; T0=$(now)
  dispatch_jobs "$JOBS" > /dev/null
  sleep 1
  info "Killing worker: $(docker inspect -f '{{.Name}}' "$victim")"
  docker kill "$victim" > /dev/null
  wait_queue_empty 150 && ok "the two remaining workers drained the whole queue (nothing stuck)" || bad "messages are still in the queue"
  done_per_worker "$T0" | sed 's/^/    /'
  docker start "$victim" > /dev/null && info "Killed worker restarted"
  sleep 5
  info "Permanently failed jobs (if any) are in the notifications.dlq queue: $RMQ"
}

# ---------------------------------------------------------------- BEFORE vs AFTER
t_proof() {
  title "BEFORE the fix: cache + sessions stored LOCALLY inside each replica"
  PHASE="before"; switch_before; t_state
  title "AFTER the fix: cache + sessions in SHARED Redis (normal docker-compose.yml)"
  PHASE="normal"; switch_after; t_state
}

case "$MODE" in
  pre) t_pre ;;
  proof) wait_ready; t_proof ;;
  all) wait_ready; t_pre; t_lb; t_hidden; t_workers; t_failover; t_wfailover ;;
  lb|state|hidden|workers|failover|wfailover) wait_ready; "t_$MODE" ;;
  *) echo "Unknown mode: $MODE (use: proof | all | pre | lb | state | hidden | workers | failover | wfailover)"; exit 2 ;;
esac

echo
echo "================ SUMMARY: PASS=$PASS  FAIL=$FAIL  SKIP=$SKIP ================"
if [ "$MODE" = "proof" ]; then
  echo "BEFORE phase: problems confirmed=$CONFIRMED  not reproduced=$NOTREPRO"
  echo "AFTER phase : checks passed=$PASS  failed=$FAIL"
  [ "$CONFIRMED" -ge 1 ] && [ "$FAIL" -eq 0 ] && echo "RESULT: the problems appear BEFORE the fix and are gone AFTER it."
fi
echo "Evidence saved in: $OUT"
[ "$FAIL" -eq 0 ] && [ "$NOTREPRO" -eq 0 ]
