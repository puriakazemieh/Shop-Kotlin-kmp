#!/bin/sh
# Run in an isolated test site, with /tmp copies of the three CLI scenarios.
set -eu
test "$CARMILLA_009B_DISPOSABLE" = yes
test -f /tmp/qa020tls/server.crt
for test in messages review records;do
 sed -E 's@http://127.0.0.1:(8190|80)/@https://127.0.0.1/@; /curl_setopt_array\( \$c, \[$/a\
        CURLOPT_CAINFO => "/tmp/qa020tls/server.crt",
' "/tmp/$test.php" >"/tmp/tls-$test.php"
 grep -q CURLOPT_CAINFO "/tmp/tls-$test.php"
 grep -q 'https://127.0.0.1/wp-json/' "/tmp/tls-$test.php"
 php -l "/tmp/tls-$test.php"
done
