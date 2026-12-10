/**
 * Home: filtros de tours (Destacados / Vinos y sabores / Aventura / Montaña). Sin JS los filtros son enlaces a la
 * categoría; con JS filtran la grilla en el lugar (cada tarjeta trae sus grupos en data-groups).
 */
( function () {
	document.querySelectorAll( '[data-tour-filter]' ).forEach( ( section ) => {
		const tabs = section.querySelectorAll( '[data-filter]' );
		const cards = section.querySelectorAll( '[data-groups]' );
		tabs.forEach( ( tab ) => {
			tab.setAttribute( 'role', 'button' );
			tab.setAttribute( 'aria-pressed', tab.hasAttribute( 'aria-current' ) ? 'true' : 'false' );
			tab.removeAttribute( 'aria-current' );
			tab.addEventListener( 'keydown', ( e ) => { if ( e.key === ' ' ) { e.preventDefault(); tab.click(); } } );
			tab.addEventListener( 'click', ( e ) => {
				e.preventDefault();
				const key = tab.dataset.filter;
				tabs.forEach( ( t ) => t.setAttribute( 'aria-pressed', t === tab ? 'true' : 'false' ) );
				let shown = 0;
				cards.forEach( ( card ) => {
					const show = shown < 8 && card.dataset.groups.split( ' ' ).includes( key );
					card.hidden = ! show;
					if ( show ) shown++;
					card.toggleAttribute( 'data-mobile-extra', show && shown > 4 ); // celular: 4 (components.css)
				} );
				tab.scrollIntoView( { block: 'nearest', inline: 'nearest' } ); // celular: la fila se desliza
				// Hoja con todas las pestañas (sheet.js): marca la elegida y, en computadora, la deja visible en la fila.
				tab.closest( '[data-chip-sheet]' )?.dispatchEvent( new CustomEvent( 'chip-sheet:select', { detail: key } ) );
			} );
		} );
	} );
} )();
