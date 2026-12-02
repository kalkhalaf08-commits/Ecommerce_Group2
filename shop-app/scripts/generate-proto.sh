#!/usr/bin/env bash
# Regenerates the PHP protobuf message classes from proto/inventory.proto.
# Requires: protoc (>= 3.21). The client stub (InventoryServiceClient) is hand-maintained.
set -euo pipefail
cd "$(dirname "$0")/.."
TMP="$(mktemp -d)"
protoc -I proto --php_out="$TMP" proto/inventory.proto
cp -r "$TMP/App/Shared/Inventory/Grpc/Generated/." app/Shared/Inventory/Grpc/Generated/
rm -rf "$TMP"
echo "Generated classes updated in app/Shared/Inventory/Grpc/Generated"
