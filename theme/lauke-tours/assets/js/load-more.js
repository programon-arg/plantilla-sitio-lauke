/**
 * "Ver más" (components/patterns/catalog/pagination.php): trae la página siguiente y suma sus tarjetas a la grilla.
 * La grilla es la lista inmediatamente anterior al bloque. Si algo falla, el enlace navega normal a esa página.
 * El foco pasa a la primera tarjeta nueva y un aviso cuenta cuántas se sumaron.
 */
( function () {
	document.querySelectorAll( '[data-load-more]' ).forEach( ( nav ) => {
		const grid = nav.previousElementSibling;
		const status = nav.querySelector( '[data-load-more-status]' );
		if ( ! grid || grid.tagName !== 'UL' ) return;

		nav.addEventListener( 'click', async ( e ) => {
			const link = e.target.closest( '[data-load-more-link]' );
			if ( ! link || e.metaKey || e.ctrlKey || e.shiftKey ) return; // abrir en otra pestaña: comportamiento normal
			e.preventDefault();
			if ( link.getAttribute( 'aria-busy' ) === 'true' ) return;
			const label = link.firstChild;
			const original = label.textContent;
			link.setAttribute( 'aria-busy', 'true' );
			link.classList.add( 'is-loading' );
			label.textContent = link.dataset.loadingLabel || original;
			try {
				const res = await fetch( link.href, { credentials: 'same-origin' } );
				if ( ! res.ok ) throw new Error( res.status );
				const doc = new DOMParser().parseFromString( await res.text(), 'text/html' );
				const nextNav = doc.querySelector( '[data-load-more]' );
				const nextGrid = nextNav && nextNav.previousElementSibling;
				const items = nextGrid ? [ ...nextGrid.children ] : [];
				if ( ! items.length ) throw new Error( 'empty' );
				items.forEach( ( li ) => grid.appendChild( document.importNode( li, true ) ) );
				const nextLink = nextNav.querySelector( '[data-load-more-link]' );
				if ( nextLink ) {
					link.href = nextLink.href;
				} else {
					link.remove();
				}
				status.textContent = ( nav.dataset.addedLabel || '+%d' ).replace( '%d', items.length );
				grid.children[ grid.children.length - items.length ]?.querySelector( 'a' )?.focus();
			} catch ( err ) {
				window.location.assign( link.href );
				return;
			} finally {
				if ( link.isConnected ) {
					link.removeAttribute( 'aria-busy' );
					link.classList.remove( 'is-loading' );
					label.textContent = original;
				}
			}
		} );
	} );
} )();
