package com.kazemieh.details

import androidx.compose.runtime.Composable
import androidx.compose.runtime.key
import androidx.compose.ui.ExperimentalComposeUiApi
import androidx.compose.ui.Modifier
import androidx.compose.ui.viewinterop.WebElementView
import org.w3c.dom.HTMLElement

@Composable
actual fun VideoPlayer(url: String, modifier: Modifier) {
    BrowserVideo(url, modifier, 0, {}, {}, null)
}

@OptIn(ExperimentalComposeUiApi::class)
@Composable
fun BrowserVideo(
    url: String,
    modifier: Modifier,
    resume: Int,
    save: (Int) -> Unit,
    ended: () -> Unit,
    refresh: (() -> Unit)?
) {
    key(url) {
        WebElementView(
            factory = { createPlayer(url, resume, save, ended, refresh) },
            modifier = modifier,
            onRelease = { element -> element.asDynamic().releasePlayer() }
        )
    }
}

private fun createPlayer(
    source: String,
    resume: Int,
    save: (Int) -> Unit,
    ended: () -> Unit,
    refresh: (() -> Unit)?
): HTMLElement {
    val mount: dynamic = js("""
    (function(source, resume, save, ended, refresh) {
        var box = document.createElement('div');
        box.style.cssText = 'width:100%;height:100%;background:black;position:relative;overflow:hidden';
        var video = document.createElement('video');
        video.style.cssText = 'display:block;width:100%;height:100%;object-fit:contain';
        video.setAttribute('aria-label','پخش ویدئو');
        video.controls = true;
        video.playsInline = true;
        video.preload = 'metadata';
        video.disablePictureInPicture = true;
        video.setAttribute('controlsList','nodownload');
        box.appendChild(video);
        var action = document.createElement('button');
        action.type = 'button';
        action.hidden = true;
        action.style.cssText = 'position:absolute;top:35%;left:15%;width:70%;padding:12px;border-radius:8px';
        box.appendChild(action);
        var disposed = false, timer = null, last = resume;
        var parsed;
        try { parsed = new URL(source, document.baseURI); } catch (error) { parsed = null; }
        var valid = parsed && !parsed.username && !parsed.password &&
            (parsed.protocol === 'https:' ||
             (parsed.protocol === 'http:' && parsed.origin === location.origin &&
              (parsed.hostname === 'localhost' || parsed.hostname === '127.0.0.1')));
        var until = parsed && parsed.searchParams.get('until');
        var signed = parsed && parsed.searchParams.get('action') === 'carmilla_lesson';
        var expiry = until ? Number(until) * 1000 : 0;
        function checkpoint(force) {
            var position = Math.floor(video.currentTime);
            if (!disposed && !video.ended && position > last && (force || position-last >= 10)) {
                last = position;
                save(position);
            }
        }
        function stop() {
            clearTimeout(timer);
            video.onerror = video.onpause = video.ontimeupdate = video.onended = video.onloadedmetadata = null;
            video.pause();
            video.removeAttribute('src');
            video.load();
        }
        function unavailable() {
            if (disposed) return;
            checkpoint(true);
            stop();
            action.hidden = false;
            action.textContent = refresh ? 'بررسی دسترسی و تلاش دوباره' : 'تلاش دوباره برای پخش';
        }
        function start() {
            if (!valid || (signed && !until) || (until && (!Number.isFinite(expiry) || expiry <= Date.now()))) {
                unavailable();
                return;
            }
            action.hidden = true;
            video.onloadedmetadata = function() {
                if (last > 0 && last < video.duration) video.currentTime = last;
            };
            video.onpause = function() { checkpoint(true); };
            video.ontimeupdate = function() { checkpoint(false); };
            video.onended = function() { last = 0; ended(); };
            video.onerror = unavailable;
            if (until && expiry-Date.now() < 2147483647) timer = setTimeout(unavailable, expiry-Date.now());
            video.src = parsed.href;
        }
        action.onclick = function() {
            if (refresh) refresh(); else start();
        };
        box.releasePlayer = function() {
            checkpoint(true);
            disposed = true;
            action.onclick = null;
            stop();
        };
        start();
        return box;
    })
    """)
    return mount(source, resume, save, ended, refresh).unsafeCast<HTMLElement>()
}
