/**
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 *
 * xrowmetadata: share links (design:xrowmetadata/share_links.tpl).
 *
 * Un-hides the Mastodon and copy buttons, which stay hidden without JavaScript. The Mastodon instance is kept in
 * this browser only (localStorage), nothing is sent anywhere before the visitor chooses a share target.
 */
(function () {
    if ( window.xrowMetadataShareReady ) { return; }
    window.xrowMetadataShareReady = true;

    var STORAGE_KEY = 'xrowmetadataShareMastodon';
    var HOST = /^[a-z0-9.-]+\.[a-z]{2,}$/;

    function normalizeHost( value ) {
        var host = String( value || '' ).trim().toLowerCase();
        return HOST.test( host ) ? host : '';
    }

    function readStored() {
        try { return normalizeHost( window.localStorage.getItem( STORAGE_KEY ) ); }
        catch ( e ) { return ''; }
    }

    function store( host ) {
        try { window.localStorage.setItem( STORAGE_KEY, host ); }
        catch ( e ) { /* private mode: the instance is asked again next time */ }
    }

    function say( root, text ) {
        var status = root.nextElementSibling;
        if ( !status || !status.hasAttribute( 'data-share-status' ) ) { status = document.querySelector( '[data-share-status]' ); }
        if ( !status ) { return; }
        var message = status.getAttribute( 'data-text-' + text ) || '';
        status.textContent = '';
        window.setTimeout( function () { status.textContent = message; }, 20 );
    }

    function openMastodon( host, title, url ) {
        var target = 'https://' + host + '/share?text=' + encodeURIComponent( title + ' ' + url );
        window.open( target, '_blank', 'noopener' );
    }

    function copyFallback( url ) {
        var input = document.createElement( 'input' );
        input.type = 'text';
        input.readOnly = true;
        input.value = url;
        document.body.appendChild( input );
        input.select();
        var ok = false;
        try { ok = document.execCommand( 'copy' ); } catch ( e ) { ok = false; }
        document.body.removeChild( input );
        return ok;
    }

    function copyLink( root, url ) {
        var done = function () { say( root, 'copied' ); };
        var fail = function () { say( root, copyFallback( url ) ? 'copied' : 'failed' ); };
        if ( navigator.clipboard && navigator.clipboard.writeText ) {
            navigator.clipboard.writeText( url ).then( done, fail );
        } else {
            fail();
        }
    }

    function init( root ) {
        var buttons = root.querySelectorAll( 'button[data-share-network]' );
        Array.prototype.forEach.call( buttons, function ( button ) { button.hidden = false; } );
    }

    document.addEventListener( 'click', function ( e ) {
        var button = e.target && e.target.closest ? e.target.closest( 'button[data-share-network]' ) : null;
        if ( !button ) { return; }
        var root = button.closest( '[data-share-links]' ) || document;
        var network = button.getAttribute( 'data-share-network' );
        var title = button.getAttribute( 'data-share-title' ) || '';
        var url = button.getAttribute( 'data-share-url' ) || '';
        if ( network === 'copy' ) {
            copyLink( root, url );
        } else if ( network === 'mastodon' ) {
            // a stored instance opens directly; Shift-click (or no stored instance) shows the form
            var stored = readStored();
            if ( stored && !e.shiftKey ) {
                openMastodon( stored, title, url );
                return;
            }
            var form = button.parentNode.querySelector( '[data-share-mastodon-form]' );
            if ( form ) {
                var input = form.querySelector( 'input' );
                if ( !input.value ) { input.value = stored; }
                form.hidden = false;
                input.focus();
            }
        }
    } );

    document.addEventListener( 'submit', function ( e ) {
        var form = e.target;
        if ( !form || !form.hasAttribute || !form.hasAttribute( 'data-share-mastodon-form' ) ) { return; }
        e.preventDefault();
        var root = form.closest( '[data-share-links]' ) || document;
        var host = normalizeHost( form.querySelector( 'input' ).value );
        if ( !host ) { say( root, 'invalid' ); return; }
        store( host );
        var button = form.parentNode.querySelector( 'button[data-share-network="mastodon"]' );
        form.hidden = true;
        openMastodon( host, button.getAttribute( 'data-share-title' ) || '', button.getAttribute( 'data-share-url' ) || '' );
    } );

    function ready() {
        Array.prototype.forEach.call( document.querySelectorAll( '[data-share-links]' ), init );
    }
    if ( document.readyState === 'loading' ) { document.addEventListener( 'DOMContentLoaded', ready ); }
    else { ready(); }
}());
