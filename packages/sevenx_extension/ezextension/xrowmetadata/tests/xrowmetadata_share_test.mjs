/**
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 *
 * Behaviour of design/standard/javascript/xrowmetadata_share.js. Skipped when happy-dom is not installed
 * (npm i happy-dom in a scratch directory and set NODE_PATH to its node_modules).
 */
import test from 'node:test';
import assert from 'node:assert/strict';
import { createRequire } from 'node:module';
import { readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';

const require = createRequire( import.meta.url );
let Window = null;
try { ( { Window } = require( 'happy-dom' ) ); } catch ( e ) { /* skipped below */ }
const skip = Window ? false : 'happy-dom not installed';
const source = readFileSync( fileURLToPath( new URL( '../design/standard/javascript/xrowmetadata_share.js', import.meta.url ) ), 'utf8' );

function page( stored ) {
    const win = new Window( { url: 'https://site.test/' } );
    if ( stored ) { win.localStorage.setItem( 'xrowmetadataShareMastodon', stored ); }
    win.document.body.innerHTML = '<div data-share-links>'
        + '<button data-share-network="mastodon" data-share-title="T" data-share-url="https://site.test/a" hidden>M</button>'
        + '<form data-share-mastodon-form hidden><input type="text"><button type="submit">ok</button></form>'
        + '<span data-share-status data-text-invalid="bad"></span></div>';
    const opened = [];
    win.open = ( ...args ) => { opened.push( args ); };
    win.eval( source );
    return { win, opened, button: win.document.querySelector( 'button[data-share-network]' ), form: win.document.querySelector( 'form' ) };
}

test( 'stored instance opens the share address directly', { skip }, () => {
    const p = page( 'mastodon.social' );
    p.button.dispatchEvent( new p.win.MouseEvent( 'click', { bubbles: true } ) );
    assert.deepEqual( p.opened, [ [ 'https://mastodon.social/share?text=' + encodeURIComponent( 'T https://site.test/a' ), '_blank', 'noopener' ] ] );
    assert.equal( p.form.hidden, true );
} );

test( 'without a stored instance the form appears', { skip }, () => {
    const p = page( '' );
    p.button.dispatchEvent( new p.win.MouseEvent( 'click', { bubbles: true } ) );
    assert.equal( p.opened.length, 0 );
    assert.equal( p.form.hidden, false );
} );

test( 'shift-click shows the form filled with the stored instance', { skip }, () => {
    const p = page( 'mastodon.social' );
    p.button.dispatchEvent( new p.win.MouseEvent( 'click', { bubbles: true, shiftKey: true } ) );
    assert.equal( p.opened.length, 0 );
    assert.equal( p.form.hidden, false );
    assert.equal( p.form.querySelector( 'input' ).value, 'mastodon.social' );
} );

test( 'an invalid host gives the invalid status and opens nothing', { skip }, async () => {
    const p = page( '' );
    p.form.querySelector( 'input' ).value = 'not a host';
    p.form.dispatchEvent( new p.win.Event( 'submit', { bubbles: true, cancelable: true } ) );
    await new Promise( ( r ) => setTimeout( r, 60 ) );
    assert.equal( p.opened.length, 0 );
    assert.equal( p.win.document.querySelector( '[data-share-status]' ).textContent, 'bad' );
} );
