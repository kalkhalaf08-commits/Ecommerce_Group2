#!/usr/bin/env bash
# تشغيل اختبار JMeter (بدون واجهة) + تحليل النتائج. شغّله من Git Bash أو Linux/macOS.
#   JMETER_HOME=/c/apache-jmeter-5.6.3 ./run_test.sh
#   ./run_test.sh -Jread_threads=50 -Jread_loops=10 -Jwrite_threads=10   # تعديل الحمل
set -euo pipefail
JMETER="${JMETER_HOME:+$JMETER_HOME/bin/}jmeter"
OUT="report_$(date +%Y%m%d_%H%M%S)"
mkdir -p "$OUT"                       # مجلد html يُنشأ بواسطة JMeter (يجب ألا يكون موجوداً)
"$JMETER" -n -t plan.jmx \
  -l "$OUT/results.jtl" -e -o "$OUT/html" \
  -Jsample_variables=upstream -Joutdir="$OUT" "$@"
python analyze_jtl.py "$OUT/results.jtl" --md "$OUT/summary.md"
echo; echo "تقرير HTML:  $OUT/html/index.html"
echo "توزيع النسخ: $OUT/upstream_distribution.csv"
