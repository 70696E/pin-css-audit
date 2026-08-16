'use strict';

const fs = require( 'fs' );
const path = require( 'path' );
const renderer = fs.readFileSync( path.join( __dirname, '..', 'includes', 'class-renderer.php' ), 'utf8' );
const match = renderer.match( /<script id="pin-css-audit-fallback-js">([\s\S]*?)<\/script>/ );

if ( ! match ) {
	throw new Error( 'Inline fallback script not found.' );
}

new Function( match[ 1 ] ); // eslint-disable-line no-new-func
console.log( 'Inline fallback syntax passed.' );

