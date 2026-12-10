/**
 * Hoja de opciones (components/primitives/chip-sheet.php): un <dialog> con todas las opciones. La abre el botón de
 * celular ("Tipo de experiencia: …") y, en computadora, el botón "+ Ver todas las categorías" del final de la fila
 * cuando las opciones no entran en una línea (pedido 2026-11-16, `data-chip-overflow`). En el catálogo las opciones
 * son enlaces; en el home (`data-sheet-filter`) activan la pestaña equivalente y cierran. Sin <dialog> o sin JS no se
 * activa: queda la fila de chips.
 */
( function () {
	const sheets = new Map(); // id → [botones que la abren]
	document.querySelectorAll( '[data-sheet-open]' ).forEach( ( t ) => {
		const id = t.dataset.sheetOpen;
		sheets.set( id, [ ...( sheets.get( id ) || [] ), t ] );
	} );

	sheets.forEach( ( toggles, id ) => {
		const sheet = document.getElementById( id );
		if ( ! sheet || typeof sheet.showModal !== 'function' ) return;
		const wrap = toggles[ 0 ].closest( '[data-chip-sheet]' );
		let opener = toggles[ 0 ];

		const close = () => { sheet.close(); };
		toggles.forEach( ( toggle ) => {
			toggle.addEventListener( 'click', () => {
				opener = toggle;
				sheet.showModal();
				( sheet.querySelector( '[aria-current]' ) || sheet.querySelector( '.sheet__item' ) )?.focus();
			} );
		} );
		sheet.addEventListener( 'close', () => { if ( ! opener.hidden ) opener.focus(); } );
		sheet.addEventListener( 'click', ( e ) => { if ( e.target === sheet ) close(); } ); // tocar afuera
		sheet.querySelector( '[data-sheet-close]' )?.addEventListener( 'click', close );

		// Home: la opción activa la pestaña (filtra en el lugar), sin navegar. La marca de la hoja y el texto del botón de
		// celular los actualiza la pestaña (evento `chip-sheet:select`).
		sheet.querySelectorAll( '[data-sheet-filter]' ).forEach( ( item ) => {
			item.addEventListener( 'click', ( e ) => {
				const tab = wrap && wrap.querySelector( `[data-filter="${ item.dataset.sheetFilter }"]` );
				if ( ! tab ) return;
				e.preventDefault();
				tab.click();
				close();
			} );
		} );
		wrap?.addEventListener( 'chip-sheet:select', ( e ) => {
			const item = sheet.querySelector( `[data-sheet-filter="${ e.detail }"]` );
			if ( ! item ) return;
			sheet.querySelectorAll( '[aria-current]' ).forEach( ( a ) => a.removeAttribute( 'aria-current' ) );
			item.setAttribute( 'aria-current', 'true' );
			wrap.querySelectorAll( '[data-sheet-current]' ).forEach( ( s ) => { s.textContent = item.textContent.trim(); } );
		} );
	} );

	// Computadora: fila en una sola línea. Si no entra, se ocultan opciones desde el final (nunca la elegida) y se
	// muestra el botón "+ Ver todas las categorías".
	// Home: pestañas sueltas (`.tour-filter`); catálogo: lista de enlaces (`.catalog-tags__list`, se oculta el <li>).
	document.querySelectorAll( '[data-chip-overflow]' ).forEach( ( wrap ) => {
		const row = wrap.querySelector( '.tour-filter, .catalog-tags__list' );
		const button = row && row.querySelector( '.tour-filter__more, .catalog-tags__more' );
		if ( ! row || ! button ) return;
		const more = button.closest( 'li' ) || button;
		const chips = [ ...row.children ].filter( ( c ) => c !== more );
		const fits = () => row.scrollWidth <= row.clientWidth + 1;
		const layout = () => {
			chips.forEach( ( c ) => { c.hidden = false; } );
			more.hidden = true;
			if ( ! row.offsetParent || fits() ) return; // oculta (celular) o entra todo
			more.hidden = false;
			const active = chips.find( ( c ) => c.matches( '[aria-pressed="true"], [aria-current]' ) || c.querySelector( '[aria-current]' ) );
			for ( let i = chips.length - 1; i > 0 && ! fits(); i-- ) {
				if ( chips[ i ] !== active ) chips[ i ].hidden = true;
			}
		};
		layout();
		new ResizeObserver( layout ).observe( row );
		wrap.addEventListener( 'chip-sheet:select', () => requestAnimationFrame( layout ) );
	} );
} )();
