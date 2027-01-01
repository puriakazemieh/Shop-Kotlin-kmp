#!/bin/sh
set -eu
cd /var/www/html
test "$CARMILLA_009B_DISPOSABLE" = yes
test ! -e wp-content/mu-plugins/qa019.php
test ! -e wp-content/mu-plugins/qa019-records.php
mkdir -m 700 /tmp/qa019
chown www-data /tmp/qa019
cleanup(){
 rm -f wp-content/mu-plugins/qa019.php wp-content/mu-plugins/qa019-records.php
 rm -f /tmp/qa019/events /tmp/qa019/php.log
 rmdir /tmp/qa019
 php /tmp/switch.php both on off
}
trap cleanup EXIT
cp /tmp/monitor.php wp-content/mu-plugins/qa019.php
php -r 'require "wp-load.php";wp_mail("qa@example.invalid","QA","QA");wp_remote_get("https://example.invalid");as_enqueue_async_action("qa019_empty",[]);'
for item in mail http queued;do grep -qx "$item" /tmp/qa019/events;done
echo 'Positive controls OK'
for mode in theme plugin both;do
 php /tmp/switch.php "$mode" on off
 for case in messages review records;do
  if test "$case" = records;then
   if test "$mode" = theme;then continue;fi
   echo '<?php add_filter("carmilla_bridge_enable_health_lms","__return_true");' >wp-content/mu-plugins/qa019-records.php
  fi
  rm -f /tmp/qa019/events /tmp/qa019/php.log
  printf '%s %s ' "$mode" "$case"
  result=$(php "/tmp/tls-$case.php")
  echo "$result"
  expected=$(echo "$result" | awk 'NR==1 {print $1}')
  sort /tmp/qa019/events | uniq -c
  test "$(grep -cx rest /tmp/qa019/events)" -eq "$expected"
  test "$(grep -vcx poll /tmp/qa019/events)" -eq "$expected"
  test ! -s /tmp/qa019/php.log
 done
 rm -f wp-content/mu-plugins/qa019-records.php
done
