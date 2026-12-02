#!/usr/bin/env bash
# =============================================================================
# demo_req5.sh - Interview demo for Requirement 5 (Scalability & Load Distribution)
# Run from the project root with Git Bash:   bash demo_req5.sh <command>
#
#   status                     replicas + workers: state, health, IP
#   stop  app|worker <1|2|3>   graceful stop of one replica/worker
#   kill  app|worker <1|2|3>   sudden stop (docker kill)
#   start app|worker <1|2|3>   start it again
#   up                         start stopped containers (does not recreate them)
#   lb [N]                     scenario 1: N requests (default 30; try 300 for the percentages)
#   load500 [replica]          scenario 2: 500 requests; replica (1-3) is stopped automatically mid-test
#   orders [N]                 scenario 3: N real orders -> workers split the jobs, each email once
#   mail mailpit|real          workers send to Mailpit (safe for demos) or to the real SMTP server
#   dlq [clear]                scenario 4: stop Mailpit, order -> retries -> message lands in notifications.dlq
#   rebuild                    rebuild images (API + workers) after code changes, run workers in Mailpit mode
# =============================================================================
export MSYS_NO_PATHCONV=1
BASE="${BASE:-http://localhost:8000}"
RMQ="${RMQ:-http://localhost:15672}"
MAILPIT="${MAILPIT:-http://localhost:8025}"
CUST_PHONE="${CUST_PHONE:-0985804221}"; CUST_PASS="${CUST_PASS:-12345678}"
ENDPOINT="${ENDPOINT:-/api/v1/products}"
MAIL_TEST_FILE="docker-compose.test-mail.yml"

now() { date -u +%Y-%m-%dT%H:%M:%SZ; }
line() { echo "------------------------------------------------------------"; }

probe() { # prints: <http_code> <upstream> <time_seconds>
  curl -s -o /dev/null -D - -w "TIME %{time_total}\n" -H "Accept: application/json" "$1" 2>/dev/null \
    | tr -d '\r' \
    | awk 'NR==1{c=$2} tolower($1)=="x-upstream-addr:"{u=$2} /^TIME /{t=$2} END{print (c==""?"000":c), (u==""?"-":u), t}'
}
export -f probe

declare -A IPNAME
build_ipmap() {
  local c ip nm
  IPNAME=()
  for c in $(docker compose ps -q shop-app 2>/dev/null); do
    ip=$(docker inspect -f '{{range .NetworkSettings.Networks}}{{.IPAddress}}{{end}}' "$c" | tr -d '\r')
    nm=$(docker inspect -f '{{.Name}}' "$c" | tr -d '\r' | sed 's#^/##')
    [ -n "$ip" ] && IPNAME["$ip"]="$nm"
  done
}
who() { echo "${IPNAME[${1%%:*}]:-unknown}"; }

svc_of() { case "$1" in app) echo shop-app ;; worker) echo notification-worker ;; *) echo "" ;; esac; }
cname() { docker compose ps -a --format '{{.Name}}' "$1" 2>/dev/null | tr -d '\r' | grep -E -- "-$2\$" | head -1; }

login() {
  local resp tok
  resp=$(curl -s -X POST "$BASE/api/v1/auth/login" -H 'Content-Type: application/json' -H 'Accept: application/json' \
    -d "{\"phone\":\"$1\",\"password\":\"$2\",\"fcm_token\":\"demo-device\"}")
  tok=$(echo "$resp" | grep -o '"access_token":"[^"]*"' | head -1 | cut -d'"' -f4)
  [ -z "$tok" ] && echo "login failed: $(echo "$resp" | head -c 200)" >&2
  echo "$tok"
}

queue_msgs() { curl -s -u guest:guest "$RMQ/api/queues/%2F/notifications" | grep -o '"messages":[0-9]*' | head -1 | cut -d: -f2; }

wait_healthy() {
  local i
  for i in $(seq 1 "$2"); do
    [ "$(docker inspect -f '{{.State.Health.Status}}' "$1" 2>/dev/null)" = "healthy" ] && return 0; sleep 1
  done
  return 1
}

# ---------------------------------------------------------------- status / stop / start
cmd_status() {
  local svc c
  printf "%-44s %-10s %-10s %s\n" NAME STATE HEALTH IP
  for svc in shop-app notification-worker; do
    for c in $(docker compose ps -a -q "$svc"); do
      docker inspect -f '{{.Name}}|{{.State.Status}}|{{if .State.Health}}{{.State.Health.Status}}{{else}}-{{end}}|{{range .NetworkSettings.Networks}}{{.IPAddress}}{{end}}' "$c" \
        | tr -d '\r' | sed 's#^/##' | awk -F'|' '{printf "%-44s %-10s %-10s %s\n",$1,$2,$3,$4}'
    done
  done
}

cmd_ctl() { # $1=action(stop|kill|start) $2=app|worker $3=index
  local svc name
  svc=$(svc_of "${2:-}")
  if [ -z "$svc" ] || [ -z "${3:-}" ]; then echo "usage: bash demo_req5.sh $1 app|worker 1|2|3"; return 1; fi
  name=$(cname "$svc" "$3")
  [ -z "$name" ] && { echo "container $svc #$3 not found"; return 1; }
  case "$1" in
    stop)  docker stop -t 2 "$name" > /dev/null && echo "stopped:  $name" ;;
    kill)  docker kill "$name" > /dev/null && echo "killed:   $name" ;;
    start) docker start "$name" > /dev/null && echo "started:  $name" ;;
  esac
}

cmd_up() { docker compose start; }   # starts stopped containers only; does NOT recreate them (keeps the Mailpit mode)

# ---------------------------------------------------------------- scenario 1
cmd_lb() {
  local N="${1:-30}" i c u t
  build_ipmap
  line; echo "SCENARIO 1: $N requests to $BASE/up  (who served each request)"; line
  : > /tmp/demo_lb.txt
  for i in $(seq 1 "$N"); do
    read -r c u t <<< "$(probe "$BASE/up")"
    [ "$i" -le 30 ] && printf "  #%02d  HTTP %s  upstream=%-18s ->  %s\n" "$i" "$c" "$u" "$(who "$u")"
    echo "$c $u $t" >> /tmp/demo_lb.txt
  done
  line; echo "Summary:"
  awk '{c[$1]++; u[$2]++; n++} END{for(k in c) printf "  HTTP %s : %d\n",k,c[k]; for(k in u) printf "  upstream %-18s : %d (%.1f%%)\n",k,u[k],100*u[k]/n}' /tmp/demo_lb.txt
  line; echo "Response header added by nginx (one real response):"
  curl -sI "$BASE/up" | tr -d '\r' | grep -i -E "^HTTP|x-upstream-addr"
  line; echo "nginx access log (last 6 lines, upstream= is the replica that served it):"
  docker compose logs --no-log-prefix --tail=6 nginx 2>/dev/null | sed 's/^/  /'
  echo; echo "Address -> container map:"
  local k; for k in "${!IPNAME[@]}"; do echo "  $k:9000 = ${IPNAME[$k]}"; done
}

# ---------------------------------------------------------------- scenario 2
cmd_load500() {
  local victim="${1:-}" N="${REQS:-500}" P="${CONC:-10}" PAUSE="${PAUSE:-0.5}" STOP_AFTER="${STOP_AFTER:-8}"
  local out=/tmp/demo_load500.txt vname=""
  build_ipmap
  : > "$out"
  line; echo "SCENARIO 2: $N requests (concurrency $P) to $BASE$ENDPOINT"; line
  if [ -n "$victim" ]; then
    vname=$(cname shop-app "$victim")
    echo "Replica $victim ($vname) will be STOPPED automatically after ${STOP_AFTER}s, while the load is running."
    ( sleep "$STOP_AFTER"; echo ">>> $(date +%T)  STOPPING $vname"; docker stop -t 2 "$vname" > /dev/null ) &
  else
    echo "Stop a replica yourself now, from ANOTHER terminal:   bash demo_req5.sh stop app 2"
  fi
  echo "Load running (about $(awk -v n="$N" -v p="$P" -v s="$PAUSE" 'BEGIN{printf "%d", n/p*(s+0.05)}') seconds)..."
  local start=$SECONDS
  seq 1 "$N" | xargs -P "$P" -I{} bash -c 'probe "$0"; sleep "$1"' "$BASE$ENDPOINT" "$PAUSE" >> "$out"
  wait
  echo "Finished in $((SECONDS-start))s."
  line; echo "RESULT"; line
  awk '{c[$1]++; n++; if($3>m)m=$3; if($3>1.5)s++}
       END{for(k in c) printf "  HTTP %s : %d\n",k,c[k];
           e=0; for(k in c) if(k!=200) e+=c[k];
           printf "  total=%d  errors=%d  error_rate=%.2f%%\n",n,e,100*e/n;
           printf "  slowest request: %.2fs   requests slower than 1.5s: %d (they waited for the dead replica, then nginx retried another one)\n",m,s}' "$out"
  echo
  echo "Who served the FIRST 100 requests:"
  head -100 "$out" | awk '{print $2}' | sort | uniq -c | while read -r n u; do printf "  %4d  %s (%s)\n" "$n" "$u" "$(who "$u")"; done
  echo "Who served the LAST 100 requests (the stopped replica should be gone):"
  tail -100 "$out" | awk '{print $2}' | sort | uniq -c | while read -r n u; do printf "  %4d  %s (%s)\n" "$n" "$u" "$(who "$u")"; done
  if [ -n "$victim" ] && [ "${KEEP_STOPPED:-0}" != "1" ]; then
    echo; echo "Restarting $vname ..."
    docker start "$vname" > /dev/null && wait_healthy "$vname" 60 && echo "  $vname is healthy again."
  fi
}

# ---------------------------------------------------------------- scenario 3
# [تعديل] أُعيدت كتابة هذا السيناريو بالكامل لإصلاح 3 مشاكل ظهرت في الاختبار:
#   (1) عدّ الطلبات كان خاطئاً (26 بدل 30): 5 عمليات xargs متوازية كانت تكتب في نفس الملف فتتداخل الأسطر.
#       الحل: كل طلب يكتب في ملفاته الخاصة (/tmp/demo_orders/<i>.code و .body) ثم نجمعها بعد انتهاء الجميع.
#   (2) التحقق كان بعنوان الرسالة فقط، وكل العناوين كانت "Order #1 received" (صورة Docker قديمة للعامل).
#       الحل: نقرأ order_number الحقيقي من رد الـ API ونتحقق أن لكل طلب إيميلاً واحداً بالضبط بعنوانه هو.
#   (3) كان الانتظار 3 ثوانٍ ثابتة قبل قراءة Mailpit. الآن ننتظر حتى يصل عدد الإيميلات للمتوقع (حتى 30 ثانية).
mail_subjects() { # يطبع عنوان كل رسالة في Mailpit، سطر لكل رسالة
  curl -s "$MAILPIT/api/v1/messages?limit=1000" | grep -o '"Subject":"[^"]*"' | cut -d'"' -f4
}

cmd_orders() {
  local N="${1:-30}" host T0 tok pid i code num ok=0 nonum=0 D=/tmp/demo_orders
  host=$(docker compose exec -T notification-worker printenv MAIL_HOST 2>/dev/null | tr -d '\r')
  if [ "$host" != "mailpit" ] && [ "${ALLOW_REAL_MAIL:-0}" != "1" ]; then
    echo "The workers are configured for REAL SMTP (MAIL_HOST=${host:-unknown}). Sending $N emails there can get the sender blocked."
    echo "Run first:   bash demo_req5.sh mail mailpit"; return 1
  fi
  line; echo "SCENARIO 3: $N real orders -> RabbitMQ -> 3 workers -> email"; line
  curl -s -X DELETE "$MAILPIT/api/v1/messages" > /dev/null && echo "Mailpit inbox cleared."
  tok=$(login "$CUST_PHONE" "$CUST_PASS"); [ -z "$tok" ] && return 1
  pid="${PRODUCT_ID:-$(curl -s -H 'Accept: application/json' "$BASE/api/v1/products?per_page=1" | grep -o '"id":"[^"]*"' | head -1 | cut -d'"' -f4)}"
  [ -z "$pid" ] && { echo "no product found (set PRODUCT_ID=<uuid>)"; return 1; }
  echo "Product: $pid   Queue before: $(queue_msgs) messages"

  rm -rf "$D"; mkdir -p "$D"
  place_order() { # $1 = رقم الطلب. [تعديل] يكتب في ملفين خاصين به فلا يحدث تداخل بين العمليات المتوازية
    curl -s -o "$D/$1.body" -w "%{http_code}" -X POST "$BASE/api/v1/orders" -H "Authorization: Bearer $TOKEN" \
      -H 'Content-Type: application/json' -H 'Accept: application/json' \
      -d "{\"items\":[{\"product_id\":\"$PID\",\"quantity\":1}]}" > "$D/$1.code"
  }
  export -f place_order; export BASE TOKEN="$tok" PID="$pid" D
  T0=$(now)
  seq 1 "$N" | xargs -P 5 -I{} bash -c 'place_order {}'

  # [تعديل] نجمع النتائج بعد انتهاء كل الطلبات: سطر لكل طلب = "<HTTP code> <order_number>"
  : > /tmp/demo_orders.txt
  for i in $(seq 1 "$N"); do
    code=$(cat "$D/$i.code" 2>/dev/null); [ -z "$code" ] && code=000
    num=$(grep -o '"order_number":"\?[0-9]*' "$D/$i.body" 2>/dev/null | head -1 | grep -o '[0-9]*$')
    echo "$code ${num:--}" >> /tmp/demo_orders.txt
  done
  echo "Order API responses:"; awk '{print $1}' /tmp/demo_orders.txt | sort | uniq -c | awk '{printf "  HTTP %s : %d\n",$2,$1}'
  ok=$(awk '$1 ~ /^20[0-9]$/ {c++} END{print c+0}' /tmp/demo_orders.txt)
  if [ "$ok" -lt "$N" ]; then
    i=$(awk '$1 !~ /^20[0-9]$/ {print NR; exit}' /tmp/demo_orders.txt)
    echo "  first failing response (#$i): $(head -c 250 "$D/$i.body" 2>/dev/null)"
    echo "  (if it is 'insufficient stock', increase the product stock in the admin console and run again)"
  fi
  [ "$(awk '$1 ~ /^20[0-9]$/ && $2=="-"' /tmp/demo_orders.txt | wc -l)" -gt 0 ] && nonum=1

  echo -n "Waiting for the queue to drain"
  for i in $(seq 1 120); do [ "$(queue_msgs)" = "0" ] && break; echo -n "."; sleep 1; done; echo
  # [تعديل] ننتظر وصول كل الإيميلات (بدل sleep ثابت) ثم ثلاث ثوانٍ إضافية لالتقاط أي إيميل مكرر متأخر
  echo -n "Waiting for the emails to arrive in Mailpit"
  for i in $(seq 1 30); do [ "$(mail_subjects | wc -l)" -ge "$ok" ] && break; echo -n "."; sleep 1; done; echo
  sleep 3

  line; echo "Jobs finished PER WORKER (from the worker logs):"; line
  docker compose logs --since "$T0" notification-worker 2>/dev/null | grep "SendOrderPlacedNotificationJob" | grep "DONE" \
    | awk '{print $1}' | sort | uniq -c | sed 's/^/  /'
  echo; echo "Sample log lines:"
  docker compose logs --since "$T0" notification-worker 2>/dev/null | grep "SendOrderPlacedNotificationJob" | grep "DONE" | head -6 | sed 's/^/  /'

  line; echo "Emails in Mailpit (each order number must appear exactly once):"; line
  mail_subjects | sort > /tmp/demo_mail.txt
  local total missing=0 dups extra stale
  total=$(wc -l < /tmp/demo_mail.txt)
  dups=$(uniq -c < /tmp/demo_mail.txt | awk '$1>1' | wc -l)
  stale=$(grep -cFx "Order #1 received" /tmp/demo_mail.txt)
  if [ "$nonum" -eq 0 ]; then
    # لكل طلب مقبول: يجب أن يوجد إيميل واحد بعنوانه "Order #<order_number> received"
    while read -r code num; do
      [[ "$code" =~ ^20[0-9]$ ]] || continue
      [ "$(grep -cFx "Order #$num received" /tmp/demo_mail.txt)" -eq 0 ] && missing=$((missing+1))
    done < /tmp/demo_orders.txt
  fi
  extra=$(( total - ok )); [ "$extra" -lt 0 ] && extra=0
  echo "  orders accepted by the API : $ok / $N"
  echo "  emails received            : $total"
  echo "  orders WITHOUT an email    : $([ "$nonum" -eq 0 ] && echo "$missing" || echo "n/a (order_number not found in the API response)")"
  echo "  subjects received twice+   : $dups"
  [ "$dups" -gt 0 ] && uniq -c < /tmp/demo_mail.txt | awk '$1>1' | sed 's/^/    DUPLICATE: /'
  if [ "$stale" -gt 0 ]; then
    echo "  WARNING: $stale email(s) have the old subject 'Order #1 received' -> the worker image is OLD (before the subject fix)."
    echo "           Run:   bash demo_req5.sh rebuild     then run this scenario again."
  fi
  if [ "$total" -eq "$ok" ] && [ "$dups" -eq 0 ] && [ "$missing" -eq 0 ] && [ "$stale" -eq 0 ]; then
    echo "  RESULT: OK - every order produced exactly one email."
  else
    echo "  RESULT: mismatch - check the numbers above."
  fi
  echo "  Open $MAILPIT to show the inbox."
}

# ---------------------------------------------------------------- rebuild
# [جديد] يعيد بناء صورة الـ API والعمال (الكود مخبوز داخل الصورة، تعديل الملفات وحده لا يكفي) ثم يشغّلهم مع وضع Mailpit
cmd_rebuild() {
  [ -f "$MAIL_TEST_FILE" ] || cmd_mail mailpit > /dev/null 2>&1   # ينشئ ملف الـ override إن لم يوجد
  # [تعديل] البناء تسلسلي مع إعادة المحاولة: فشل سابق كان بسبب انقطاع الشبكة أثناء composer install (curl error 56)
  # وكانت صورتان تُبنيان معاً وتنزّلان نفس الحزم. الآن نبني shop-app أولاً (وتنجح طبقاته في الكاش)، ثم العامل يستعمل الكاش.
  local svc try ok
  for svc in shop-app notification-worker; do
    ok=0
    for try in 1 2 3 4; do
      echo ">>> build $svc (attempt $try/4)"
      if docker compose -f docker-compose.yml -f "$MAIL_TEST_FILE" build "$svc"; then ok=1; break; fi
      echo "build failed (usually a network drop while downloading packages) - retrying in 5s..."; sleep 5
    done
    [ "$ok" = 1 ] || { echo "build of $svc failed 4 times - check your internet connection, then run: bash demo_req5.sh rebuild"; return 1; }
  done
  docker compose -f docker-compose.yml -f "$MAIL_TEST_FILE" up -d --force-recreate shop-app notification-worker || return 1
  echo -n "Waiting for the 3 replicas to be healthy"
  local c
  for c in $(docker compose ps -q shop-app); do wait_healthy "$c" 90 || echo " (a replica is not healthy yet)"; echo -n "."; done; echo
  cmd_status
}

# ---------------------------------------------------------------- scenario 4 (DLQ)
# [جديد] اختبار الطابور الميت (DLQ): نوقف Mailpit فيفشل إرسال البريد، فتُعاد المحاولة (10ث, 10ث, 30ث ثم تفشل نهائياً)
# وبعدها تُنشر الرسالة إلى notifications.dlq وتبقى محفوظة. المدة المتوقعة نحو دقيقة. (آمن: لا يلمس الإنترنت ولا Gmail)
dlq_msgs() { curl -s -u guest:guest "$RMQ/api/queues/%2F/notifications.dlq" | grep -o '"messages":[0-9]*' | head -1 | cut -d: -f2; }

cmd_dlq() {
  if [ "${1:-}" = "clear" ]; then   # تفريغ الـ DLQ بعد الانتهاء من العرض
    curl -s -u guest:guest -X DELETE "$RMQ/api/queues/%2F/notifications.dlq/contents" > /dev/null && echo "notifications.dlq purged (now: $(dlq_msgs))"
    return
  fi
  local host T0 tok pid before after i resp
  host=$(docker compose exec -T notification-worker printenv MAIL_HOST 2>/dev/null | tr -d '\r')
  if [ "$host" != "mailpit" ]; then echo "Run first:   bash demo_req5.sh mail mailpit   (the DLQ test must run against Mailpit)"; return 1; fi
  line; echo "SCENARIO 4: dead-letter queue (mail server down -> retries -> notifications.dlq)"; line
  before=$(dlq_msgs); before=${before:-0}
  echo "Messages in notifications.dlq before: $before"
  tok=$(login "$CUST_PHONE" "$CUST_PASS"); [ -z "$tok" ] && return 1
  pid="${PRODUCT_ID:-$(curl -s -H 'Accept: application/json' "$BASE/api/v1/products?per_page=1" | grep -o '"id":"[^"]*"' | head -1 | cut -d'"' -f4)}"
  [ -z "$pid" ] && { echo "no product found (set PRODUCT_ID=<uuid>)"; return 1; }
  trap 'docker compose start mailpit > /dev/null 2>&1; echo; echo "interrupted - Mailpit started again"; return 1' INT TERM
  docker compose stop mailpit > /dev/null && echo "Mailpit STOPPED (simulates a dead mail server)"
  T0=$(now)
  resp=$(curl -s -o /dev/null -w "%{http_code}" -X POST "$BASE/api/v1/orders" -H "Authorization: Bearer $tok" \
    -H 'Content-Type: application/json' -H 'Accept: application/json' \
    -d "{\"items\":[{\"product_id\":\"$pid\",\"quantity\":1}]}")
  echo "Order placed: HTTP $resp  (the API answers immediately - it does not wait for the e-mail)"
  echo "Waiting for the retries to be exhausted (up to ~2 min):"
  for i in $(seq 1 24); do
    after=$(dlq_msgs); after=${after:-0}
    printf "  +%3ds   notifications=%s   notifications.dlq=%s\n" $((i*5)) "$(queue_msgs)" "$after"
    [ "$after" -gt "$before" ] && break
    sleep 5
  done
  line; echo "Worker log (attempts for this order):"; line
  docker compose logs --since "$T0" notification-worker 2>/dev/null | grep -E "SendOrderPlacedNotificationJob|notification.order_placed" | head -12 | cut -c1-170 | sed 's/^/  /'
  line; echo "What is stored in the DLQ (message is peeked and put back, not consumed):"; line
  curl -s -u guest:guest -H 'content-type: application/json' -X POST "$RMQ/api/queues/%2F/notifications.dlq/get" \
    -d '{"count":1,"ackmode":"ack_requeue_true","encoding":"auto"}' > /tmp/demo_dlq.json
  echo "  x-failure-reason: $(grep -o '"x-failure-reason":"[^"]*"' /tmp/demo_dlq.json | head -1 | cut -d'"' -f4 | head -c 200)"
  echo "  payload         : $(grep -o '"payload":"[^"]*"' /tmp/demo_dlq.json | head -1 | cut -d'"' -f4 | head -c 200)"
  docker compose start mailpit > /dev/null && echo && echo "Mailpit STARTED again."
  trap - INT TERM
  after=$(dlq_msgs)
  if [ "${after:-0}" -gt "$before" ]; then echo "RESULT: OK - the failed message was kept in notifications.dlq ($before -> $after)."
  else echo "RESULT: the DLQ did not grow yet - wait a little and run:  bash demo_req5.sh dlq   or check the worker logs."; fi
  echo "Show it in RabbitMQ: $RMQ  ->  Queues  ->  notifications.dlq  ->  Get messages.   Clean up:  bash demo_req5.sh dlq clear"
}

# ---------------------------------------------------------------- mail mode
cmd_mail() {
  case "${1:-}" in
    mailpit)
      if [ ! -f "$MAIL_TEST_FILE" ]; then
        cat > "$MAIL_TEST_FILE" <<'YML'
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
      docker compose -f docker-compose.yml -f "$MAIL_TEST_FILE" up -d --force-recreate notification-worker ;;
    real) docker compose up -d --force-recreate notification-worker ;;
    *) echo "usage: bash demo_req5.sh mail mailpit|real" ;;
  esac
}

case "${1:-help}" in
  status) cmd_status ;;
  stop|kill|start) cmd_ctl "$1" "${2:-}" "${3:-}" ;;
  up) cmd_up ;;
  lb) cmd_lb "${2:-30}" ;;
  load500) cmd_load500 "${2:-}" ;;
  orders) cmd_orders "${2:-30}" ;;
  mail) cmd_mail "${2:-}" ;;
  rebuild) cmd_rebuild ;;
  dlq) cmd_dlq "${2:-}" ;;
  *) sed -n 2,17p "$0" | sed 's/^# \{0,1\}//' ;;
esac
