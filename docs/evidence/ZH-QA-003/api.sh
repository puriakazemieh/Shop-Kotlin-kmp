set -eu
for h in theme plugin;do
 name=$1$h
 for route in products blogs admin/products;do
  file=${route##*/}
  if [ "$route" = admin/products ];then file=admin;fi
  docker exec "$name" curl -sS --cacert /tmp/qa.crt "https://127.0.0.1/?rest_route=/carmilla/v1/api/$route" -o "/tmp/$file" -w "$name $route %{http_code}\n"
  docker cp "$name:/tmp/$file" "$name-$file"
 done
done
