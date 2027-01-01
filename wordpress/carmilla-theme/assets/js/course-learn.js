/* Persist the furthest position. Completion follows the media ended event. */
( function () {
	'use strict';
	var cfg = window.CarmillaData || {};
	var enroll = document.getElementById( 'cl-enroll' );
	if ( enroll && cfg.loggedIn ) {
		var feedback = document.createElement( 'span' );
		feedback.setAttribute( 'role', 'status' );
		enroll.after( feedback );
		enroll.addEventListener( 'click', async function () {
			enroll.disabled = true;
			feedback.textContent = 'در حال ثبت‌نام…';
			try {
				var response = await fetch( cfg.restUrl + 'api/academy/courses/' + enroll.dataset.course + '/enroll', {
					method: 'POST', credentials: 'same-origin', headers: { 'X-WP-Nonce': cfg.nonce }
				} );
				if ( ! response.ok ) { throw new Error(); }
				window.location.reload();
			} catch ( error ) {
				feedback.textContent = 'ثبت‌نام انجام نشد. اتصال و دسترسی خود را بررسی کنید.';
				enroll.disabled = false;
			}
		} );
	}
	var wrap = document.getElementById( 'cl' );
	var video = document.getElementById( 'cl-video' );
	if ( ! wrap || ! video ) { return; }
	var percent = document.getElementById( 'cl-percent' );
	var status = document.createElement( 'span' );
	status.setAttribute( 'role', 'status' );
	wrap.before( status );
	var pending = new Map();
	var current = null;
	var saving = false;

	async function flush() {
		if ( saving || ! pending.size ) { return; }
		saving = true;
		try {
			while ( pending.size ) {
				var [ row, body ] = pending.entries().next().value;
				var response = await fetch( cfg.restUrl + 'api/academy/lessons/' + row.dataset.lesson + '/progress', {
					method: 'POST', credentials: 'same-origin', keepalive: true,
					headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce },
					body: JSON.stringify( body )
				} );
				if ( ! response.ok ) {
					if ( [ 400, 401, 403, 404 ].includes( response.status ) ) {
						pending.delete( row );
					}
					throw new Error();
				}
				var state = await response.json();
				if ( typeof state.progressPercent !== 'number' ) { throw new Error(); }
				if ( pending.get( row ) === body ) { pending.delete( row ); }
				if ( percent ) { percent.textContent = state.progressPercent.toLocaleString( 'fa-IR' ); }
				if ( body.completed ) {
					row.classList.add( 'cl-done' );
					if ( ! row.querySelector( '.cl-complete' ) ) {
						var label = document.createElement( 'span' );
						label.className = 'cl-complete';
						label.textContent = ' تکمیل شد';
						row.append( label );
					}
					row.dataset.resume = '0';
					status.textContent = 'درس تکمیل شد.';
					if ( document.activeElement === row ) { keepVisible( row ); }
				} else {
					status.textContent = '';
				}
			}
		} catch ( error ) {
			status.textContent = 'پیشرفت ذخیره نشد. اتصال و دسترسی خود را بررسی کنید.';
		} finally {
			saving = false;
		}
	}

	function save( ended ) {
		var row = current;
		if ( ! row || ! cfg.loggedIn || row.dataset.track !== '1' || row.classList.contains( 'cl-done' ) ) { return; }
		var position = Math.floor( video.currentTime );
		if ( ! Number.isFinite( position ) || pending.get( row )?.completed ) { return; }
		if ( ! ended && position <= Number( row.dataset.resume ) ) { return; }
		row.dataset.resume = String( position );
		pending.set( row, ended ? { completed: true } : { lastPositionSeconds: position } );
		flush();
	}

	function select( event ) {
		var row = event.target.closest( '.cl-lesson' );
		if ( ! row || row.dataset.playable !== '1' || ! row.dataset.url ) { return; }
		save( false );
		current = row;
		video.querySelectorAll( 'track' ).forEach( function ( track ) { track.remove(); } );
		video.src = row.dataset.url;
		var tracks = JSON.parse( row.dataset.captions || '{}' );
		Object.keys( tracks ).forEach( function ( lang ) {
			var url;
			try { url = new URL( tracks[lang], location.href ); } catch ( error ) { return; }
			if ( url.origin !== location.origin ) { return; }
			var track = document.createElement( 'track' );
			track.kind = 'captions';
			track.srclang = lang;
			track.label = lang.toUpperCase();
			track.src = url.href;
			track.default = ! video.querySelector( 'track' );
			video.append( track );
		} );
		video.play().catch( function () {
			if ( current === row ) { status.textContent = 'پخش شروع نشد. صفحه را تازه کنید.'; }
		} );
	}
	// A sticky navigation bar can cover a keyboard-focused lesson after text reflows.
	function keepVisible( row ) {
		var rect = row.getBoundingClientRect();
		var nav = document.querySelector( '.bottom-nav' );
		var limit = nav && nav.offsetHeight ? nav.getBoundingClientRect().top : window.innerHeight;
		if ( rect.top < 0 || rect.bottom > limit ) {
			row.scrollIntoView( { block: 'center', inline: 'nearest', behavior: 'instant' } );
		}
	}
	wrap.addEventListener( 'focusin', function ( event ) {
		var row = event.target.closest( '.cl-lesson' );
		if ( row && row.matches( ':focus-visible' ) ) { keepVisible( row ); }
	} );
	wrap.addEventListener( 'click', select );
	wrap.addEventListener( 'keydown', function ( event ) {
		if ( event.key === 'Enter' || event.key === ' ' ) { event.preventDefault(); select( event ); }
	} );
	video.addEventListener( 'loadedmetadata', function () {
		if ( ! current ) { return; }
		var start = Number( current.dataset.resume );
		if ( start > 0 && start < video.duration ) { video.currentTime = start; }
	} );
	video.addEventListener( 'pause', function () { if ( ! video.ended ) { save( false ); } } );
	video.addEventListener( 'timeupdate', function () {
		if ( current && video.currentTime >= Number( current.dataset.resume ) + 10 ) { save( false ); }
	} );
	video.addEventListener( 'ended', function () { save( true ); } );
	window.addEventListener( 'online', flush );
	window.addEventListener( 'pagehide', function () { save( false ); } );
} )();
