// Screenshots + end-to-end checkout test against a running Playground server.
//
// Usage: node tools/shots.mjs http://127.0.0.1:9400 screenshots [--only=home,catalog] [--e2e]
// Requires playwright-core with a Chromium build (npx playwright-core install chromium-headless-shell).

import { chromium } from 'playwright-core';
import fs from 'node:fs';
import path from 'node:path';

const base = ( process.argv[ 2 ] || 'http://127.0.0.1:9400' ).replace( /\/$/, '' );
const outDir = process.argv[ 3 ] || 'screenshots';
const only = ( process.argv.find( ( a ) => a.startsWith( '--only=' ) ) || '' ).replace( '--only=', '' ).split( ',' ).filter( Boolean );
const runE2E = process.argv.includes( '--e2e' );
const widths = ( process.argv.find( ( a ) => a.startsWith( '--widths=' ) ) || '--widths=360,768,1440' ).replace( '--widths=', '' ).split( ',' ).map( Number );

fs.mkdirSync( outDir, { recursive: true } );

const report = { console: [], pageErrors: [], http: [], e2e: [] };

const browser = await chromium.launch();

async function newPage( width ) {
	const context = await browser.newContext( { viewport: { width, height: width < 500 ? 780 : 900 }, deviceScaleFactor: 1, locale: 'uk-UA' } );
	const page = await context.newPage();
	page.on( 'console', ( msg ) => {
		if ( msg.type() === 'error' ) {
			report.console.push( `${ page.url() } :: ${ msg.text() }` );
		}
	} );
	page.on( 'pageerror', ( err ) => report.pageErrors.push( `${ page.url() } :: ${ err.message }` ) );
	page.on( 'response', ( res ) => {
		if ( res.status() >= 400 && res.url().startsWith( base ) ) {
			report.http.push( `${ res.status() } ${ res.url() }` );
		}
	} );
	return { context, page };
}

async function settle( page ) {
	await page.waitForLoadState( 'networkidle', { timeout: 30000 } ).catch( () => {} );
	await page.evaluate( () => document.fonts && document.fonts.ready );
	await page.waitForTimeout( 400 );
}

// Scroll through the page so lazy images load, then return to the top.
async function prepareFullPage( page ) {
	await page.evaluate( async () => {
		for ( let y = 0; y < document.body.scrollHeight; y += 500 ) {
			window.scrollTo( 0, y );
			await new Promise( ( r ) => setTimeout( r, 80 ) );
		}
		window.scrollTo( 0, 0 );
	} );
	await page.waitForLoadState( 'networkidle', { timeout: 15000 } ).catch( () => {} );
	await page.waitForTimeout( 500 );
}

// Product list from the Store API (ids + permalinks), so the script does not depend on slugs.
const products = await ( await fetch( `${ base }/?rest_route=/wc/store/v1/products&per_page=20` ) ).json();
const simple = products.find( ( p ) => p.type === 'simple' && p.name.includes( 'Чайник' ) ) || products.find( ( p ) => p.type === 'simple' );
const variable = products.find( ( p ) => p.type === 'variable' ) || simple;
console.log( `products: ${ products.length }, product page: ${ variable.permalink }` );

const targets = [
	[ 'home', '/' ],
	[ 'catalog', '/catalog/' ],
	[ 'category', '/product-category/teaware/' ],
	[ 'product', new URL( variable.permalink ).pathname ],
	[ 'cart', '/cart/' ],
	[ 'checkout', '/checkout/' ],
].filter( ( [ name ] ) => ! only.length || only.includes( name ) );

for ( const width of widths ) {
	const { context, page } = await newPage( width );
	for ( const [ name, url ] of targets ) {
		if ( name === 'cart' || name === 'checkout' ) {
			// Fill the cart once per context.
			if ( ! context._filled ) {
				await page.goto( `${ base }/?add-to-cart=${ simple.id }`, { waitUntil: 'domcontentloaded' } );
				const pid = products.find( ( p ) => p.type === 'simple' && p.id !== simple.id ).id;
				await page.goto( `${ base }/?add-to-cart=${ pid }`, { waitUntil: 'domcontentloaded' } );
				// The catalog prints (and so consumes) the "added to cart" notices.
				await page.goto( `${ base }/catalog/`, { waitUntil: 'domcontentloaded' } );
				context._filled = true;
			}
		}
		await page.goto( base + url, { waitUntil: 'domcontentloaded' } );
		await settle( page );
		// Dismiss the demo store notice like a visitor would (it is a fixed bar).
		await page.locator( '.woocommerce-store-notice__dismiss-link' ).click( { timeout: 1500 } ).catch( () => {} );
		if ( name === 'cart' ) {
			await page.locator( '.wc-block-cart-item__product' ).first().waitFor( { timeout: 15000 } ).catch( () => {} );
		}
		if ( name === 'checkout' ) {
			await pickWarehouse( page );
		}
		await prepareFullPage( page );
		// The gallery zoom follows the pointer; hide it so it cannot cover the photo in a still image.
		await page.addStyleTag( { content: '.zoomImg{display:none!important}' } );
		await page.mouse.move( 1, 1 );
		const file = path.join( outDir, `${ name }-${ width }.png` );
		await page.screenshot( { path: file, fullPage: true } );
		console.log( 'saved', file );
	}
	await context.close();
}

async function pickWarehouse( page ) {
	const city = page.locator( '#uack-np-city' );
	if ( ! ( await city.isVisible().catch( () => false ) ) ) {
		report.e2e.push( 'WARN: NP picker not visible on checkout' );
		return;
	}
	await city.fill( '' );
	await city.pressSequentially( 'Ки', { delay: 60 } );
	await page.locator( '#uack-np-city-list [role="option"]' ).first().waitFor( { timeout: 8000 } );
	await page.locator( '#uack-np-city-list [role="option"]' ).first().dispatchEvent( 'mousedown' );
	await page.waitForTimeout( 300 );
	await page.locator( '#uack-np-warehouse' ).focus();
	await page.locator( '#uack-np-warehouse-list [role="option"]' ).nth( 1 ).waitFor( { timeout: 8000 } );
	await page.locator( '#uack-np-warehouse-list [role="option"]' ).nth( 1 ).dispatchEvent( 'mousedown' );
	await settle( page );
}

async function fillBilling( page ) {
	await page.fill( '#billing_first_name', 'Олена' );
	await page.fill( '#billing_last_name', 'Тестова' );
	await page.fill( '#billing_phone', '+380501234567' );
	await page.fill( '#billing_email', 'buyer@example.com' );
}

// End-to-end: validation, WayForPay emulated payment, cash on delivery.
if ( runE2E ) {
	const { context, page } = await newPage( 1280 );
	await page.goto( `${ base }/?add-to-cart=${ simple.id }`, { waitUntil: 'domcontentloaded' } );
	await page.goto( `${ base }/checkout/`, { waitUntil: 'domcontentloaded' } );
	await settle( page );

	// 1) Submitting without a warehouse must fail validation.
	await fillBilling( page );
	await page.locator( '#payment_method_uack_wayforpay' ).check( { force: true } );
	await page.locator( '#place_order' ).click();
	await page.locator( '.woocommerce-error, .wc-block-components-notice-banner.is-error' ).first().waitFor( { timeout: 15000 } );
	const errorText = await page.locator( '.woocommerce-error, .wc-block-components-notice-banner.is-error' ).first().innerText();
	report.e2e.push( `validation without warehouse: ${ /Нов|відділен/i.test( errorText ) ? 'OK' : 'UNEXPECTED' } — ${ errorText.replace( /\s+/g, ' ' ).slice( 0, 160 ) }` );

	// 2) Pick city + warehouse, pay with WayForPay (sandbox emulator).
	await pickWarehouse( page );
	await page.locator( '#payment_method_uack_wayforpay' ).check( { force: true } );
	await page.locator( '#place_order' ).click();
	await page.waitForURL( /order-pay/, { timeout: 30000 } );
	await settle( page );
	await page.screenshot( { path: path.join( outDir, 'wayforpay-order-pay-1280.png' ), fullPage: true } );
	const sigInput = await page.locator( 'input[name="merchantSignature"]' ).getAttribute( 'value' );
	report.e2e.push( `order-pay form signature present: ${ /^[a-f0-9]{32}$/.test( sigInput || '' ) ? 'OK' : 'MISSING' }` );
	await page.getByRole( 'button', { name: /успішну/i } ).click();
	await page.waitForURL( /order-received/, { timeout: 30000 } );
	await settle( page );
	await page.screenshot( { path: path.join( outDir, 'order-received-1280.png' ), fullPage: true } );
	const received = await page.locator( 'main' ).innerText();
	report.e2e.push( `WayForPay emulated payment → thank-you page: ${ /Київ/.test( received ) ? 'OK (shipping address = NP warehouse)' : 'CHECK' }` );

	// 3) Cash on delivery order.
	await page.goto( `${ base }/?add-to-cart=${ simple.id }`, { waitUntil: 'domcontentloaded' } );
	await page.goto( `${ base }/checkout/`, { waitUntil: 'domcontentloaded' } );
	await settle( page );
	await fillBilling( page );
	await pickWarehouse( page );
	await page.locator( '#payment_method_cod' ).check( { force: true } );
	await page.locator( '#place_order' ).click();
	await page.waitForURL( /order-received/, { timeout: 30000 } );
	report.e2e.push( 'COD order → thank-you page: OK' );

	// 4) Forged callback must be rejected.
	const forged = await fetch( `${ base }/?wc-api=uack_wayforpay`, {
		method: 'POST',
		headers: { 'Content-Type': 'application/json' },
		body: JSON.stringify( { merchantAccount: 'test_merch_n1', orderReference: '1_1', amount: '1.00', currency: 'UAH', transactionStatus: 'Approved', merchantSignature: 'deadbeef' } ),
	} );
	report.e2e.push( `forged callback rejected: ${ forged.status === 403 ? 'OK (403)' : 'FAIL ' + forged.status }` );
	await context.close();
}

await browser.close();
fs.writeFileSync( path.join( outDir, '_report.json' ), JSON.stringify( report, null, 2 ) );
console.log( JSON.stringify( report, null, 2 ) );
