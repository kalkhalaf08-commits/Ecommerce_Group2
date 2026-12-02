#!/bin/sh
# الشرح بالعربي: يُنفَّذ مرة واحدة عند إنشاء قاعدة الأساسي فارغة.
# 1) ينشئ مستخدم النسخ replicator بصلاحية REPLICATION فقط.
# 2) يسمح له بالاتصال من أي عنوان داخل شبكة Docker بكلمة مرور مشفّرة.
set -eu

psql -v ON_ERROR_STOP=1 --username "$POSTGRES_USER" --dbname "$POSTGRES_DB" <<SQL
CREATE ROLE replicator WITH REPLICATION LOGIN PASSWORD '${REPLICATION_PASSWORD}';
SQL

echo "host replication replicator all scram-sha-256" >> "$PGDATA/pg_hba.conf"
echo "[primary] replication role and pg_hba rule are ready."
