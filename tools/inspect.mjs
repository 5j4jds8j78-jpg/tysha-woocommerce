// Dev helper: print computed sizes for selectors on a page.
// Usage: node inspect.mjs URL selector [selector...]
import { chromium } from 'playwright-core';
const args = process.argv.slice( 2 );
const width = Number( ( args.find( ( a ) => a.startsWith( '--w=' ) ) || '--w=1440' ).slice( 4 ) );
const [ url, ...sels ] = args.filter( ( a ) => ! a.startsWith( '--w=' ) );
const browser = await chromium.launch();
const page = await browser.newPage( { viewport: { width, height: 900 } } );
await page.goto( url, { waitUntil: 'networkidle' } );
for ( const sel of sels ) {
	const info = await page.evaluate( ( s ) => [ ...document.querySelectorAll( s ) ].slice( 0, 3 ).map( ( el ) => {
		const cs = getComputedStyle( el );
		const r = el.getBoundingClientRect();
		return { cls: el.className, w: Math.round( r.width ), h: Math.round( r.height ), maxW: cs.maxWidth, width: cs.width, pad: cs.padding, lh: cs.lineHeight, fs: cs.fontSize, height: cs.height, op: cs.opacity, disp: cs.display, gtc: cs.gridTemplateColumns };
	} ), sel );
	console.log( sel, JSON.stringify( info ) );
}
await browser.close();
