/**
 * Customizer: the repeater control (Sbek_Customize_Repeater_Control) used for
 * footer phone numbers and social links. The setting holds an array of rows;
 * every edit writes a fresh copy of the whole list back to it. Empty rows are
 * dropped by the setting's sanitize callback when the changes are published.
 */
( function ( api ) {
	'use strict';

	if ( ! api ) {
		return;
	}

	api.controlConstructor.sbek_repeater = api.Control.extend( {
		ready() {
			const control = this;
			const root = control.container[ 0 ];
			const list = root.querySelector( '[data-sbek-rows]' );
			const add = root.querySelector( '[data-sbek-add]' );
			const fields = control.params.fields || {};
			const keys = Object.keys( fields );
			const l10n = control.params.l10n || {};

			const toRows = ( value ) => {
				const rows = Array.isArray( value ) ? value : Object.values( value || {} );
				return rows.map( ( row ) => Object.assign( {}, row ) );
			};

			let rows = toRows( control.setting.get() );

			const commit = () => control.setting.set( rows.map( ( row ) => Object.assign( {}, row ) ) );

			const button = ( icon, label, onClick ) => {
				const el = document.createElement( 'button' );
				el.type = 'button';
				el.className = 'button-link sbek-repeater__btn';
				el.setAttribute( 'aria-label', label );
				el.title = label;
				el.innerHTML = '<span class="dashicons dashicons-' + icon + '" aria-hidden="true"></span>';
				el.addEventListener( 'click', onClick );
				return el;
			};

			const move = ( from, to, focusSelector ) => {
				if ( to < 0 || to >= rows.length ) {
					return;
				}
				const [ row ] = rows.splice( from, 1 );
				rows.splice( to, 0, row );
				commit();
				render();
				const target = list.children[ to ] && list.children[ to ].querySelector( focusSelector );
				if ( target ) {
					target.focus();
				}
			};

			function render() {
				list.textContent = '';

				rows.forEach( ( row, index ) => {
					const el = document.createElement( 'div' );
					el.className = 'sbek-repeater__row';

					const inputs = document.createElement( 'div' );
					inputs.className = 'sbek-repeater__inputs';

					keys.forEach( ( key ) => {
						const field = fields[ key ];
						const input = document.createElement( 'input' );
						input.type = field.type || 'text';
						input.value = row[ key ] || '';
						input.placeholder = field.placeholder || '';
						input.setAttribute(
							'aria-label',
							( l10n.rowLabel || '%1$s, row %2$d' ).replace( '%1$s', field.label ).replace( '%2$d', String( index + 1 ) )
						);
						if ( field.list ) {
							input.setAttribute( 'list', field.list );
							input.autocomplete = 'off';
						}
						if ( 'url' === field.type || 'tel' === field.type ) {
							input.dir = 'ltr';
						}
						input.addEventListener( 'input', () => {
							row[ key ] = input.value;
							commit();
						} );
						inputs.appendChild( input );
					} );

					const tools = document.createElement( 'div' );
					tools.className = 'sbek-repeater__tools';
					tools.appendChild( button( 'arrow-up-alt2', l10n.moveUp || 'Move up', () => move( index, index - 1, '[data-dir="up"]' ) ) );
					tools.appendChild( button( 'arrow-down-alt2', l10n.moveDown || 'Move down', () => move( index, index + 1, '[data-dir="down"]' ) ) );
					tools.appendChild(
						button( 'trash', l10n.remove || 'Remove', () => {
							rows.splice( index, 1 );
							commit();
							render();
							add.focus();
						} )
					);
					tools.children[ 0 ].dataset.dir = 'up';
					tools.children[ 1 ].dataset.dir = 'down';

					el.appendChild( inputs );
					el.appendChild( tools );
					list.appendChild( el );
				} );
			}

			add.addEventListener( 'click', () => {
				const row = {};
				keys.forEach( ( key ) => {
					row[ key ] = '';
				} );
				rows.push( row );
				commit();
				render();
				const last = list.lastElementChild && list.lastElementChild.querySelector( 'input' );
				if ( last ) {
					last.focus();
				}
			} );

			render();
		},
	} );
}( window.wp && window.wp.customize ) );
