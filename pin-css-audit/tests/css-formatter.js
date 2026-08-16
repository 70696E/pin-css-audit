'use strict';

const fs = require( 'fs' );
const path = require( 'path' );
const vm = require( 'vm' );

const auditPath = path.join( __dirname, '..', 'assets', 'js', 'audit.js' );
const source = fs.readFileSync( auditPath, 'utf8' );
const testable = source.replace( 'ready( bindUi );', 'globalThis.__pinTestFormatter = formatCssReadable;' );

vm.runInThisContext( testable, { filename: auditPath } );

const raw = 'a{color:red;background:url("data:image/svg+xml;utf8,<svg>{x}</svg>")}@media(min-width:10px){.x{margin:calc(1px + 2%);padding:0}}';
const formatted = globalThis.__pinTestFormatter( raw );

if ( formatted === raw || ! formatted.includes( '\n' ) ) {
	throw new Error( 'Formatter did not create a readable multi-line view.' );
}

if ( ! formatted.includes( 'data:image/svg+xml;utf8,<svg>{x}</svg>' ) ) {
	throw new Error( 'Formatter altered a quoted data URL.' );
}

if ( ! formatted.includes( 'calc(1px + 2%)' ) ) {
	throw new Error( 'Formatter altered a calc() value.' );
}

delete globalThis.__pinTestFormatter;
console.log( 'CSS formatter behavior passed.' );

