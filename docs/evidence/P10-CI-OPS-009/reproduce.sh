#!/usr/bin/env bash
set -euo pipefail
out=$(mktemp -d)
trap 'rm -rf "$out"' EXIT
node tools/wordpress-packaging/assemble-sku-zip.cjs --verify-matrix >/dev/null
node tools/wordpress-packaging/test-sku-packager.cjs >/dev/null
for pass in a b; do
 mkdir "$out/$pass"
 for host in plugin theme; do
  for variant in base commerce;do
   skus=sku_${host}_base
   if [[ "$variant" = commerce ]];then skus="$skus,sku_commerce";fi
   node tools/wordpress-packaging/assemble-sku-zip.cjs --host "$host" --skus "$skus" --out "$out/$pass/$host-$variant.zip" >/dev/null
  done
 done
 python3 tools/wordpress-packaging/inventory.py "$out/$pass/"*.zip
done
for file in "$out/a/"*; do cmp "$file" "$out/b/$(basename "$file")";done
echo 'Two builds: archives, inventories and SBOMs identical'
