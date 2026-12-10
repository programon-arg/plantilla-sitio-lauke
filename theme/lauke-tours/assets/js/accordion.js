/**
 * Acordeones (<details class="faq__item"> y <details data-accordion>, días del itinerario de paquetes): abren y cierran con una animación de altura suave. Sigue siendo un
 * <details> nativo (teclado, lector de pantalla, sin JS abre igual); el script solo intercepta el clic en <summary>
 * para animar. Con "reducir movimiento" no anima.
 */
( function () {
	if ( window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches || ! Element.prototype.animate ) return;
	const timing = { duration: 280, easing: 'cubic-bezier(.16, 1, .3, 1)' };

	document.querySelectorAll( 'details.faq__item, details[data-accordion]' ).forEach( ( el ) => {
		const summary = el.querySelector( 'summary' );
		let anim = null;
		let closing = false;

		const run = ( from, to, onEnd ) => {
			if ( anim ) anim.cancel();
			el.style.overflow = 'hidden';
			anim = el.animate( { height: [ from + 'px', to + 'px' ] }, timing );
			anim.onfinish = () => { anim = null; el.style.overflow = ''; onEnd(); };
			anim.oncancel = () => { anim = null; el.style.overflow = ''; };
		};

		summary.addEventListener( 'click', ( e ) => {
			e.preventDefault();
			const start = el.offsetHeight; // altura actual (también a mitad de una animación)
			if ( anim ) anim.cancel(); // para medir la altura final real
			const closed = summary.offsetHeight + ( el.offsetHeight - el.clientHeight ); // + bordes del item
			if ( closing || ! el.open ) {
				closing = false;
				el.open = true;
				run( start, el.offsetHeight, () => {} );
			} else {
				closing = true;
				run( start, closed, () => { el.open = false; closing = false; } );
			}
		} );
	} );
} )();
