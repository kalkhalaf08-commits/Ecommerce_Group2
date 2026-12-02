#!/bin/sh
# الشرح بالعربي: تشغيل خادم النسخة للقراءة فقط.
# إن كان مجلد البيانات فارغاً ينسخ نسخة كاملة من الأساسي (pg_basebackup)،
# ثم يشغّل PostgreSQL عادياً وهو يتلقى التغييرات باستمرار (streaming replication).
# -R يكتب إعدادات النسخ تلقائياً (standby.signal و primary_conninfo).
set -eu

: "${PGDATA:?PGDATA is required}"
: "${REPLICATION_PASSWORD:?REPLICATION_PASSWORD is required}"

if [ ! -s "$PGDATA/PG_VERSION" ]; then
  echo "[replica] empty data directory: taking a base backup from the primary..."
  mkdir -p "$PGDATA"
  until pg_isready -h primary-main-db -p 5432 -U replicator >/dev/null 2>&1; do
    echo "[replica] waiting for primary-main-db..."
    sleep 2
  done
  rm -rf "${PGDATA:?}"/*
  PGPASSWORD="$REPLICATION_PASSWORD" pg_basebackup \
    -h primary-main-db -p 5432 -U replicator \
    -D "$PGDATA" -Fp -Xs -P -R
  chown -R postgres:postgres "$PGDATA"
  chmod 700 "$PGDATA"
  echo "[replica] base backup complete."
fi

exec docker-entrypoint.sh postgres
