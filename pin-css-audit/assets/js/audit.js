( function () {
	'use strict';

	const runtime = { stylesheets: [], computed: [], variables: [] };

	function ready( callback ) {
		if ( document.readyState === 'loading' ) {
			document.addEventListener( 'DOMContentLoaded', callback, { once: true } );
		} else {
			callback();
		}
	}

	function text( value ) {
		return value === null || typeof value === 'undefined' ? '' : String( value );
	}

	function appendRow( tbody, values ) {
		const row = document.createElement( 'tr' );
		values.forEach( function ( value ) {
			const cell = document.createElement( 'td' );
			cell.textContent = text( value );
			row.appendChild( cell );
		} );
		tbody.appendChild( row );
	}

	function inspectDocument( targetDocument, context ) {
		if ( ! targetDocument || ! targetDocument.documentElement ) {
			return;
		}

		Array.from( targetDocument.styleSheets || [] ).forEach( function ( sheet, index ) {
			const owner = sheet.ownerNode;
			if ( ( sheet.href && sheet.href.indexOf( '/pin-css-audit/assets/css/audit.css' ) !== -1 ) || ( owner && owner.id && owner.id.indexOf( 'pin-css-audit' ) === 0 ) ) {
				return;
			}
			let rules = 'non accessibili';
			try {
				rules = sheet.cssRules ? sheet.cssRules.length : 0;
			} catch ( error ) {
				// Cross-origin stylesheets intentionally expose no CSS rules to CSSOM.
			}

			const type = owner && owner.tagName ? owner.tagName.toLowerCase() : 'stylesheet';
			const identifier = sheet.href || ( owner && owner.id ? '#' + owner.id : 'inline-' + ( index + 1 ) );
			runtime.stylesheets.push( {
				context: context,
				type: type,
				identifier: identifier,
				rules: rules,
				media: sheet.media && sheet.media.mediaText ? sheet.media.mediaText : 'all',
				disabled: Boolean( sheet.disabled )
			} );
		} );

		const samples = [
			[ 'body', 'body' ],
			[ 'h1', 'h1' ],
			[ 'p', 'p' ],
			[ 'a', 'a' ],
			[ 'button', 'button' ],
			[ '.wp-block-button__link', '.wp-block-button__link' ],
			[ '.wp-block-group', '.wp-block-group' ],
			[ '.gb-container', '.gb-container' ]
		];

		samples.forEach( function ( sample ) {
			const element = targetDocument.querySelector( sample[ 0 ] );
			if ( ! element || ! targetDocument.defaultView ) {
				return;
			}
			const style = targetDocument.defaultView.getComputedStyle( element );
			runtime.computed.push( {
				context: context,
				element: sample[ 1 ],
				fontFamily: style.fontFamily,
				fontSize: style.fontSize,
				lineHeight: style.lineHeight,
				color: style.color,
				background: style.backgroundColor,
				maxWidth: style.maxWidth
			} );
		} );

		if ( targetDocument.defaultView ) {
			const variableValues = {};
			[ targetDocument.documentElement, targetDocument.body, targetDocument.querySelector( '.editor-styles-wrapper' ) ].filter( Boolean ).forEach( function ( element ) {
				const computed = targetDocument.defaultView.getComputedStyle( element );
				Array.from( computed ).filter( function ( property ) {
					return property.indexOf( '--wp--' ) === 0;
				} ).slice( 0, 500 ).forEach( function ( property ) {
					const value = computed.getPropertyValue( property ).trim();
					if ( value || typeof variableValues[ property ] === 'undefined' ) {
						variableValues[ property ] = value;
					}
				} );
			} );
			Object.keys( variableValues ).sort().forEach( function ( property ) {
				runtime.variables.push( { context: context, property: property, value: variableValues[ property ] } );
			} );
		}
	}

	function findEditorFrame() {
		return document.querySelector( 'iframe[name="editor-canvas"], iframe.editor-canvas__iframe, .edit-site-visual-editor iframe' );
	}

	function renderRuntime() {
		const stylesBody = document.querySelector( '#pin-css-audit-runtime-styles tbody' );
		const computedBody = document.querySelector( '#pin-css-audit-computed tbody' );
		if ( ! stylesBody || ! computedBody ) {
			return;
		}

		stylesBody.replaceChildren();
		computedBody.replaceChildren();
		runtime.stylesheets.forEach( function ( row ) {
			appendRow( stylesBody, [ row.context, row.type, row.identifier, row.rules, row.media, row.disabled ? 'sì' : 'no' ] );
		} );
		runtime.computed.forEach( function ( row ) {
			appendRow( computedBody, [ row.context, row.element, row.fontFamily, row.fontSize, row.lineHeight, row.color, row.background, row.maxWidth ] );
		} );
	}

	function collectRuntime() {
		runtime.stylesheets = [];
		runtime.computed = [];
		runtime.variables = [];
		inspectDocument( document, document.body.classList.contains( 'wp-admin' ) ? 'editor-ui' : 'frontend' );

		const frame = findEditorFrame();
		if ( frame ) {
			try {
				inspectDocument( frame.contentDocument, 'editor-iframe' );
			} catch ( error ) {
				// Same-origin is expected, but the report remains useful if access is denied.
			}
		}
		renderRuntime();
	}

	function tableData( table ) {
		return Array.from( table.querySelectorAll( 'tr' ) ).map( function ( row ) {
			return Array.from( row.cells ).map( function ( cell ) { return cell.textContent.trim(); } );
		} );
	}

	function tableObjects( table ) {
		const data = tableData( table );
		const headers = data.shift() || [];
		return data.map( function ( row ) {
			return headers.reduce( function ( result, header, index ) {
				result[ header ] = row[ index ] || '';
				return result;
			}, {} );
		} );
	}

	function safeTsvCell( value ) {
		let output = text( value ).replace( /[\t\r\n]+/g, ' ' );
		if ( /^[=+\-@]/.test( output ) ) {
			output = "'" + output;
		}
		return output;
	}

	function tableTsv( table ) {
		return tableData( table ).map( function ( row ) {
			return row.map( safeTsvCell ).join( '\t' );
		} ).join( '\r\n' );
	}

	function safeCsvCell( value ) {
		let output = text( value );
		if ( /^[=+\-@]/.test( output ) ) {
			output = "'" + output;
		}
		return '"' + output.replaceAll( '"', '""' ) + '"';
	}

	function download( filename, mime, content ) {
		const blob = new Blob( [ content ], { type: mime } );
		const url = URL.createObjectURL( blob );
		const link = document.createElement( 'a' );
		link.href = url;
		link.download = filename;
		document.body.appendChild( link );
		link.click();
		link.remove();
		URL.revokeObjectURL( url );
	}

	function reportData() {
		const node = document.getElementById( 'pin-css-audit-data' );
		if ( ! node ) {
			return {};
		}
		try {
			return JSON.parse( node.textContent );
		} catch ( error ) {
			return { error: 'Impossibile leggere i dati server.' };
		}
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

	function buttonFeedback( button, message, duration ) {
		const original = button.textContent;
		button.textContent = message;
		setTimeout( function () { button.textContent = original; }, duration || 1400 );
	}

	function installTableClipboardButtons( panel ) {
		panel.querySelectorAll( 'table[id]' ).forEach( function ( table ) {
			const exportButton = Array.from( panel.querySelectorAll( '[data-pin-export-table]' ) ).find( function ( button ) {
				return button.dataset.pinExportTable === table.id;
			} );
			let host = exportButton ? exportButton.parentElement : null;

			if ( ! host ) {
				host = document.createElement( 'div' );
				host.className = 'pin-css-audit-table-clipboard';
				const wrapper = table.closest( '.pin-css-audit-table-wrap' );
				if ( wrapper ) {
					wrapper.insertAdjacentElement( 'beforebegin', host );
				} else {
					table.insertAdjacentElement( 'beforebegin', host );
				}
			}

			[ [ 'tsv', 'Copia TSV' ], [ 'json', 'Copia JSON' ] ].forEach( function ( definition ) {
				if ( host.querySelector( '[data-pin-copy-table="' + table.id + '"][data-format="' + definition[ 0 ] + '"]' ) ) {
					return;
				}
				const button = document.createElement( 'button' );
				button.type = 'button';
				button.dataset.pinCopyTable = table.id;
				button.dataset.format = definition[ 0 ];
				button.textContent = definition[ 1 ];
				host.appendChild( document.createTextNode( ' ' ) );
				host.appendChild( button );
			} );
		} );
	}

	function formatCssReadable( css ) {
		let output = '';
		let indent = 0;
		let quote = '';
		let escaped = false;
		let inComment = false;
		let parentheses = 0;
		let brackets = 0;
		let pendingSpace = false;

		function indentation() {
			return '  '.repeat( Math.max( 0, indent ) );
		}

		function trimLineEnd() {
			output = output.replace( /[ \t]+$/g, '' );
		}

		function newline() {
			trimLineEnd();
			if ( output && ! output.endsWith( '\n' ) ) {
				output += '\n';
			}
			output += indentation();
		}

		for ( let index = 0; index < css.length; index++ ) {
			const character = css[ index ];
			const next = css[ index + 1 ] || '';

			if ( inComment ) {
				output += character;
				if ( character === '*' && next === '/' ) {
					output += '/';
					index++;
					inComment = false;
				}
				continue;
			}

			if ( quote ) {
				output += character;
				if ( escaped ) {
					escaped = false;
				} else if ( character === '\\' ) {
					escaped = true;
				} else if ( character === quote ) {
					quote = '';
				}
				continue;
			}

			if ( character === '/' && next === '*' ) {
				if ( pendingSpace && output && ! /\s$/.test( output ) ) {
					output += ' ';
				}
				pendingSpace = false;
				output += '/*';
				index++;
				inComment = true;
				continue;
			}

			if ( character === '"' || character === "'" ) {
				if ( pendingSpace && output && ! /\s$/.test( output ) ) {
					output += ' ';
				}
				pendingSpace = false;
				quote = character;
				output += character;
				continue;
			}

			if ( character === '(' ) {
				parentheses++;
			} else if ( character === ')' ) {
				parentheses = Math.max( 0, parentheses - 1 );
			} else if ( character === '[' ) {
				brackets++;
			} else if ( character === ']' ) {
				brackets = Math.max( 0, brackets - 1 );
			}

			if ( parentheses > 0 || brackets > 0 ) {
				output += character;
				continue;
			}

			if ( /\s/.test( character ) ) {
				pendingSpace = true;
				continue;
			}

			if ( character === '{' ) {
				trimLineEnd();
				if ( output && ! /\s$/.test( output ) ) {
					output += ' ';
				}
				output += '{';
				indent++;
				pendingSpace = false;
				newline();
				continue;
			}

			if ( character === ';' ) {
				trimLineEnd();
				output += ';';
				pendingSpace = false;
				newline();
				continue;
			}

			if ( character === '}' ) {
				trimLineEnd();
				if ( output && ! output.endsWith( '\n' ) ) {
					output += '\n';
				}
				indent = Math.max( 0, indent - 1 );
				output += indentation() + '}';
				pendingSpace = false;
				if ( next && next !== ';' ) {
					output += '\n';
					if ( indent === 0 ) {
						output += '\n';
					}
					output += indentation();
				}
				continue;
			}

			if ( pendingSpace && output && ! /\s$/.test( output ) && ! /[,;)]/.test( character ) ) {
				output += ' ';
			}
			pendingSpace = false;
			output += character;
		}

		return output.replace( /[ \t]+\n/g, '\n' ).trim();
	}

	function bindUi() {
		const launcher = document.getElementById( 'pin-css-audit-launcher' );
		const panel = document.getElementById( 'pin-css-audit-panel' );
		if ( ! launcher || ! panel ) {
			return;
		}
		if ( launcher.dataset.pinBound === 'full' ) {
			return;
		}

		if ( launcher.__pinCssFallbackToggle ) {
			launcher.removeEventListener( 'click', launcher.__pinCssFallbackToggle );
		}
		const closeButton = panel.querySelector( '[data-pin-close]' );
		if ( closeButton && closeButton.__pinCssFallbackClose ) {
			closeButton.removeEventListener( 'click', closeButton.__pinCssFallbackClose );
		}
		const fallbackNotice = panel.querySelector( '[data-pin-fallback-notice]' );
		if ( fallbackNotice ) {
			fallbackNotice.remove();
		}

		if ( document.body ) {
			document.body.appendChild( launcher );
			document.body.appendChild( panel );
		}
		launcher.dataset.pinBound = 'full';
		installTableClipboardButtons( panel );

		function setOpen( open ) {
			panel.hidden = ! open;
			launcher.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			if ( open ) {
				collectRuntime();
			}
		}

		launcher.addEventListener( 'click', function () { setOpen( panel.hidden ); } );
		if ( closeButton ) {
			closeButton.addEventListener( 'click', function () { setOpen( false ); } );
		}

		panel.querySelectorAll( '[data-pin-export-table]' ).forEach( function ( button ) {
			button.addEventListener( 'click', function () {
				const table = document.getElementById( button.dataset.pinExportTable );
				if ( ! table ) {
					return;
				}
				const rows = tableData( table );
				if ( button.dataset.format === 'json' ) {
					download( table.id + '.json', 'application/json;charset=utf-8', JSON.stringify( tableObjects( table ), null, 2 ) );
				} else {
					download( table.id + '.csv', 'text/csv;charset=utf-8', '\ufeff' + rows.map( function ( row ) { return row.map( safeCsvCell ).join( ',' ); } ).join( '\r\n' ) );
				}
			} );
		} );

		panel.querySelectorAll( '[data-pin-copy-table]' ).forEach( function ( button ) {
			button.addEventListener( 'click', function () {
				const table = document.getElementById( button.dataset.pinCopyTable );
				if ( ! table ) {
					return;
				}
				const content = button.dataset.format === 'json' ? JSON.stringify( tableObjects( table ), null, 2 ) : tableTsv( table );
				copyText( content ).then( function () {
					buttonFeedback( button, button.dataset.format === 'json' ? 'JSON copiato' : 'TSV copiato' );
				} ).catch( function () {
					buttonFeedback( button, 'Copia non riuscita', 1800 );
				} );
			} );
		} );

		panel.querySelector( '[data-pin-download-report]' ).addEventListener( 'click', function () {
			const report = reportData();
			report.runtime = runtime;
			download( 'pin-css-audit-report.json', 'application/json;charset=utf-8', JSON.stringify( report, null, 2 ) );
		} );

		panel.querySelectorAll( '[data-pin-copy-css]' ).forEach( function ( button ) {
			button.addEventListener( 'click', function () {
				const source = document.getElementById( button.dataset.pinCopyCss );
				if ( ! source ) {
					return;
				}
				copyText( source.textContent ).then( function () {
					buttonFeedback( button, 'Copiato' );
				} ).catch( function () {
					buttonFeedback( button, 'Copia non riuscita', 1800 );
				} );
			} );
		} );

		panel.querySelectorAll( '[data-pin-toggle-css]' ).forEach( function ( button ) {
			button.addEventListener( 'click', function () {
				const source = document.getElementById( button.dataset.pinToggleCss );
				if ( ! source ) {
					return;
				}
				if ( typeof source.__pinRawCss === 'undefined' ) {
					source.__pinRawCss = source.textContent;
				}
				const readable = button.getAttribute( 'aria-pressed' ) !== 'true';
				source.textContent = readable ? formatCssReadable( source.__pinRawCss ) : source.__pinRawCss;
				source.dataset.pinCssMode = readable ? 'readable' : 'original';
				button.setAttribute( 'aria-pressed', readable ? 'true' : 'false' );
				button.textContent = readable ? 'Visualizza originale' : 'Visualizza leggibile';
				const status = panel.querySelector( '[data-pin-css-mode-for="' + button.dataset.pinToggleCss + '"]' );
				if ( status ) {
					status.textContent = readable ? 'Versione: leggibile' : 'Versione: originale';
				}
			} );
		} );

		panel.querySelectorAll( '[data-pin-download-css]' ).forEach( function ( button ) {
			button.addEventListener( 'click', function () {
				const source = document.getElementById( button.dataset.pinDownloadCss );
				if ( source ) {
					let filename = button.dataset.filename || 'global-styles.css';
					if ( source.dataset.pinCssMode === 'readable' ) {
						filename = filename.replace( /\.css$/i, '-leggibile.css' );
					}
					download( filename, 'text/css;charset=utf-8', source.textContent );
				}
			} );
		} );

		if ( panel.classList.contains( 'pin-css-audit-mode-bottom' ) ) {
			setOpen( true );
		}

		setTimeout( collectRuntime, 1200 );
		setTimeout( collectRuntime, 3500 );
	}

	ready( bindUi );
}() );
