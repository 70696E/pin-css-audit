( function () {
	'use strict';

	function rows( table ) {
		return Array.from( table.querySelectorAll( 'tr' ) ).map( function ( row ) {
			return Array.from( row.cells ).map( function ( cell ) { return cell.textContent.trim(); } );
		} );

	}

	function objects( table ) {
		const data = rows( table );
		const headers = data.shift() || [];
		return data.map( function ( row ) {
			return headers.reduce( function ( object, header, index ) {
				object[ header ] = row[ index ] || '';
				return object;
			}, {} );
		} );
	}

	function tsvCell( value ) {
		let output = String( value ).replace( /[\t\r\n]+/g, ' ' );
		if ( /^[=+\-@]/.test( output ) ) {
			output = "'" + output;
		}
		return output;
	}

	function tsv( table ) {
		return rows( table ).map( function ( row ) {
			return row.map( tsvCell ).join( '\t' );
		} ).join( '\r\n' );
	}

	function csvCell( value ) {
		let output = String( value );
		if ( /^[=+\-@]/.test( output ) ) {
			output = "'" + output;
		}
		return '"' + output.replaceAll( '"', '""' ) + '"';
	}

	function download( name, type, content ) {
		const url = URL.createObjectURL( new Blob( [ content ], { type: type } ) );
		const link = document.createElement( 'a' );
		link.href = url;
		link.download = name;
		document.body.appendChild( link );
		link.click();
		link.remove();
		URL.revokeObjectURL( url );
	}

	function copyText( value ) {
		if ( navigator.clipboard && window.isSecureContext ) {
			return navigator.clipboard.writeText( value );
		}
		return new Promise( function ( resolve, reject ) {
			const textarea = document.createElement( 'textarea' );
			textarea.value = value;
			textarea.setAttribute( 'readonly', '' );
			textarea.style.position = 'fixed';
			textarea.style.opacity = '0';
			document.body.appendChild( textarea );
			textarea.select();
			try {
				document.execCommand( 'copy' ) ? resolve() : reject( new Error( 'copy failed' ) );
			} catch ( error ) {
				reject( error );
			}
			textarea.remove();
		} );
	}

	function feedback( button, message ) {
		const original = button.textContent;
		button.textContent = message;
		setTimeout( function () { button.textContent = original; }, 1500 );
	}

	function installClipboardButtons() {
		document.querySelectorAll( '.pin-css-audit-admin table[id]' ).forEach( function ( table ) {
			const exportButton = Array.from( document.querySelectorAll( '[data-pin-admin-export]' ) ).find( function ( button ) {
				return button.dataset.pinAdminExport === table.id;
			} );
			let host = exportButton ? exportButton.parentElement : null;
			if ( ! host ) {
				host = document.createElement( 'div' );
				host.className = 'pin-admin-table-clipboard';
				table.insertAdjacentElement( 'beforebegin', host );
			}

			[ [ 'tsv', 'Copia TSV' ], [ 'json', 'Copia JSON' ] ].forEach( function ( definition ) {
				const button = document.createElement( 'button' );
				button.type = 'button';
				button.className = 'button';
				button.dataset.pinAdminCopy = table.id;
				button.dataset.format = definition[ 0 ];
				button.textContent = definition[ 1 ];
				host.appendChild( document.createTextNode( ' ' ) );
				host.appendChild( button );
			} );
		} );
	}

	function readJsonFile( input ) {
		return new Promise( function ( resolve, reject ) {
			if ( ! input.files || ! input.files[ 0 ] ) {
				reject( new Error( 'Seleziona entrambi i report JSON.' ) );
				return;
			}
			const reader = new FileReader();
			reader.onload = function () {
				try {
					resolve( JSON.parse( reader.result ) );
				} catch ( error ) {
					reject( new Error( 'Uno dei file non contiene JSON valido.' ) );
				}
			};
			reader.onerror = function () { reject( new Error( 'Impossibile leggere uno dei file.' ) ); };
			reader.readAsText( input.files[ 0 ] );
		} );
	}

	function byKey( values, keyName, valueName, context ) {
		return ( values || [] ).filter( function ( item ) {
			return ! context || item.context === context;
		} ).reduce( function ( output, item ) {
			output[ item[ keyName ] ] = typeof valueName === 'function' ? valueName( item ) : item[ valueName ];
			return output;
		}, {} );
	}

	function compareMap( category, front, editor, output ) {
		Array.from( new Set( Object.keys( front ).concat( Object.keys( editor ) ) ) ).sort().forEach( function ( key ) {
			const left = typeof front[ key ] === 'undefined' ? '—' : String( front[ key ] );
			const right = typeof editor[ key ] === 'undefined' ? '—' : String( editor[ key ] );
			if ( left !== right ) {
				output.push( [ category, key, left, right, left === '—' ? 'solo editor' : ( right === '—' ? 'solo frontend' : 'diverso' ) ] );
			}
		} );
	}

	function comparisonRows( frontend, editor ) {
		if ( ! frontend.runtime || ! editor.runtime ) {
			throw new Error( 'I report devono essere esportazioni complete contenenti la sezione runtime.' );
		}
		if ( frontend.context !== 'frontend' || editor.context !== 'editor' ) {
			throw new Error( 'Il primo file deve essere un report frontend e il secondo un report editor.' );
		}

		const output = [];
		const editorContext = ( editor.runtime.stylesheets || [] ).some( function ( item ) { return item.context === 'editor-iframe'; } ) ? 'editor-iframe' : 'editor-ui';
		const styleValue = function ( item ) { return item.type + ' · ' + item.media; };
		compareMap( 'stylesheet', byKey( frontend.runtime.stylesheets, 'identifier', styleValue, 'frontend' ), byKey( editor.runtime.stylesheets, 'identifier', styleValue, editorContext ), output );
		compareMap( 'variabile CSS', byKey( frontend.runtime.variables, 'property', 'value', 'frontend' ), byKey( editor.runtime.variables, 'property', 'value', editorContext ), output );

		const properties = [ 'fontFamily', 'fontSize', 'lineHeight', 'color', 'background', 'maxWidth' ];
		const frontComputed = byKey( frontend.runtime.computed, 'element', function ( item ) { return item; }, 'frontend' );
		const editorComputed = byKey( editor.runtime.computed, 'element', function ( item ) { return item; }, editorContext );
		Array.from( new Set( Object.keys( frontComputed ).concat( Object.keys( editorComputed ) ) ) ).forEach( function ( element ) {
			properties.forEach( function ( property ) {
				const left = frontComputed[ element ] ? frontComputed[ element ][ property ] : '—';
				const right = editorComputed[ element ] ? editorComputed[ element ][ property ] : '—';
				if ( left !== right ) {
					output.push( [ 'stile calcolato', element + ' · ' + property, left, right, left === '—' ? 'solo editor' : ( right === '—' ? 'solo frontend' : 'diverso' ) ] );
				}
			} );
		} );
		return output;
	}

	function bindCompare() {
		const button = document.getElementById( 'pin-run-compare' );
		if ( ! button ) {
			return;
		}
		button.addEventListener( 'click', function () {
			const message = document.getElementById( 'pin-compare-message' );
			const results = document.getElementById( 'pin-compare-results' );
			const tbody = document.querySelector( '#pin-compare-table tbody' );
			Promise.all( [ readJsonFile( document.getElementById( 'pin-compare-frontend' ) ), readJsonFile( document.getElementById( 'pin-compare-editor' ) ) ] ).then( function ( reports ) {
				const differences = comparisonRows( reports[ 0 ], reports[ 1 ] );
				tbody.replaceChildren();
				differences.forEach( function ( values ) {
					const row = document.createElement( 'tr' );
					values.forEach( function ( value ) {
						const cell = document.createElement( 'td' );
						cell.textContent = value;
						row.appendChild( cell );
					} );
					tbody.appendChild( row );
				} );
				message.className = 'notice notice-info inline';
				message.querySelector( 'p' ).textContent = differences.length ? 'Confronto completato: ' + differences.length + ' differenze da valutare.' : 'Nessuna differenza nei dati confrontabili.';
				message.hidden = false;
				results.hidden = false;
			} ).catch( function ( error ) {
				message.className = 'notice notice-error inline';
				message.querySelector( 'p' ).textContent = error.message;
				message.hidden = false;
				results.hidden = true;
			} );
		} );
	}

	installClipboardButtons();

	document.addEventListener( 'click', function ( event ) {
		const confirmLink = event.target.closest( '[data-pin-confirm]' );
		if ( confirmLink && ! window.confirm( confirmLink.dataset.pinConfirm ) ) {
			event.preventDefault();
			return;
		}

		const button = event.target.closest( '[data-pin-admin-export]' );
		if ( button ) {
			const table = document.getElementById( button.dataset.pinAdminExport );
			if ( ! table ) {
				return;
			}
			const data = rows( table );
			if ( button.dataset.format === 'json' ) {
				download( table.id + '.json', 'application/json;charset=utf-8', JSON.stringify( objects( table ), null, 2 ) );
			} else {
				download( table.id + '.csv', 'text/csv;charset=utf-8', '\ufeff' + data.map( function ( row ) { return row.map( csvCell ).join( ',' ); } ).join( '\r\n' ) );
			}
			return;
		}

		const copyButton = event.target.closest( '[data-pin-admin-copy]' );
		if ( copyButton ) {
			const table = document.getElementById( copyButton.dataset.pinAdminCopy );
			if ( ! table ) {
				return;
			}
			const content = copyButton.dataset.format === 'json' ? JSON.stringify( objects( table ), null, 2 ) : tsv( table );
			copyText( content ).then( function () {
				feedback( copyButton, copyButton.dataset.format === 'json' ? 'JSON copiato' : 'TSV copiato' );
			} ).catch( function () {
				feedback( copyButton, 'Copia non riuscita' );
			} );
		}
	} );

	bindCompare();
}() );
