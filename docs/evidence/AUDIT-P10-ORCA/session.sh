#!/usr/bin/env bash
# Only in the network-disconnected disposable container, as www-data.
set -eu
cd /tmp/qa
export HOME=/tmp/qa DISPLAY=:99 XDG_RUNTIME_DIR=/tmp/qa/runtime LANG=C.UTF-8 NO_AT_BRIDGE=0
env |grep -E '^(DISPLAY|XDG_RUNTIME_DIR|DBUS_SESSION_BUS_ADDRESS|HOME|LANG|NO_AT_BRIDGE)=' |sed 's/^/export /' >session.env
python3 -m http.server 18771 --directory /var/www/html --bind 127.0.0.1 >http.log 2>&1 &
python3 /tmp/reader/backend.py >app.log 2>&1 &
Xvfb :99 -screen 0 1280x960x24 >x.log 2>&1 &
sleep 1
openbox >box.log 2>&1 &
gsettings set org.gnome.desktop.interface toolkit-accessibility true
speech-dispatcher -d -t 0 >dispatcher.log 2>&1
gdbus call --session --dest org.a11y.Bus --object-path /org/a11y/bus --method org.freedesktop.DBus.Properties.Set org.a11y.Status ScreenReaderEnabled "<true>"
orca --debug --debug-file /tmp/qa/orca.log --enable speech --disable braille >reader.log 2>&1 &
sleep 4
chromium --user-data-dir=/tmp/qa/profile --no-sandbox --disable-dev-shm-usage --no-first-run --disable-background-networking --disable-sync --disable-default-apps --no-default-browser-check --force-renderer-accessibility=complete --enable-unsafe-swiftshader --use-angle=swiftshader --window-size=1100,840 http://127.0.0.1:18771/offline.html >browser.log 2>&1 &
wait
