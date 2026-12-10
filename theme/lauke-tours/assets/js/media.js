/**
 * Fade-in sutil de las imágenes de carga diferida (loading="lazy") del contenido, al ENTRAR EN PANTALLA: con buena
 * conexión el navegador las baja antes de que lleguen a la vista, así que el fundido tiene que darse al aparecer y no
 * al terminar de bajar. Las que ya se ven al abrir la página y están cargadas no se tocan (sin parpadeo); si todavía
 * no bajaron, aparecen al cargar. Sin JS se ven normal; con "reducir movimiento" no hay fundido (base.css ni este
 * script). Las copias que arman los carruseles se suman con un MutationObserver.
 */
( function () {
	if ( window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches || ! ( 'IntersectionObserver' in window ) ) return;

	const reveal = ( img ) => {
		if ( img.complete && img.naturalWidth ) {
			requestAnimationFrame( () => img.removeAttribute( 'data-fade' ) );
		} else {
			const done = () => img.removeAttribute( 'data-fade' );
			img.addEventListener( 'load', done, { once: true } );
			img.addEventListener( 'error', done, { once: true } );
		}
	};
	const io = new IntersectionObserver( ( entries ) => entries.forEach( ( e ) => {
		if ( e.isIntersecting ) {
			io.unobserve( e.target );
			reveal( e.target );
		}
	} ), { threshold: 0.1 } );

	const inView = ( img ) => {
		const r = img.getBoundingClientRect();
		return r.width > 0 && r.top < innerHeight && r.bottom > 0 && r.left < innerWidth && r.right > 0;
	};
	const watch = ( img ) => {
		if ( img.dataset.fadeWatched || img.closest( '[data-reveal-stagger]' ) ) return; // esas aparecen con su tarjeta
		img.dataset.fadeWatched = '1';
		if ( inView( img ) && img.complete && img.naturalWidth ) return; // ya visible y cargada: sin fundido
		img.setAttribute( 'data-fade', '' );
		io.observe( img );
	};

	const main = document.querySelector( 'main' );
	if ( ! main ) return;
	main.querySelectorAll( 'img[loading="lazy"]' ).forEach( watch );
	new MutationObserver( ( muts ) => muts.forEach( ( m ) => m.addedNodes.forEach( ( n ) => {
		if ( n.nodeType !== 1 ) return;
		// Copias de carruseles: pueden venir con data-fade heredado (y en eager), así que también se toman esas.
		const sel = 'img[loading="lazy"], img[data-fade]';
		[ ...( n.matches( sel ) ? [ n ] : [] ), ...n.querySelectorAll( sel ) ].forEach( ( img ) => { delete img.dataset.fadeWatched; img.removeAttribute( 'data-fade' ); watch( img ); } );
	} ) ) ).observe( main, { childList: true, subtree: true } );

	/* Grillas que entran escalonadas ([data-reveal-stagger]: categorías del home): cada tarjeta sube y aparece, una
	   tras otra, al entrar la grilla en pantalla. El estado oculto lo pone este script (sin JS se ven quietas). */
	document.querySelectorAll( '[data-reveal-stagger]' ).forEach( ( grid ) => {
		[ ...grid.children ].forEach( ( el, i ) => el.style.setProperty( '--reveal-i', i ) );
		grid.classList.add( 'is-reveal-pending' );
		const gio = new IntersectionObserver( ( entries ) => {
			if ( ! entries.some( ( e ) => e.isIntersecting ) ) return;
			gio.disconnect();
			requestAnimationFrame( () => grid.classList.remove( 'is-reveal-pending' ) );
		}, { threshold: 0.15 } );
		gio.observe( grid );
	} );
} )();

/* Fotos deslizables de las tarjetas de tours (tour-card.php, H17). Delegado en el documento: sirve también para las
   tarjetas que suma "Ver más". Flechas: una foto por clic; puntos: posición actual. */
( function () {
	const update = ( list ) => {
		const card = list.closest( '.tour-card' );
		const n = Math.round( list.scrollLeft / Math.max( 1, list.clientWidth ) );
		card.querySelectorAll( '.tour-card__dots i' ).forEach( ( dot, i ) => dot.classList.toggle( 'is-current', i === n ) );
		const [ prev, next ] = card.querySelectorAll( '[data-card-step]' );
		if ( prev ) prev.disabled = n <= 0;
		if ( next ) next.disabled = n >= list.children.length - 1;
	};
	// Fotos 2 a 4 sin src hasta que la persona se acerca a la tarjeta (mouse encima, toque, foco o deslizamiento).
	const hydrate = ( card ) => {
		if ( ! card || card.dataset.photosLoaded ) return;
		card.dataset.photosLoaded = '1';
		card.querySelectorAll( 'img[data-src]' ).forEach( ( img ) => {
			if ( img.dataset.srcset ) img.srcset = img.dataset.srcset;
			img.src = img.dataset.src;
			img.removeAttribute( 'data-src' );
			img.removeAttribute( 'data-srcset' );
		} );
	};
	[ 'pointerover', 'touchstart', 'focusin' ].forEach( ( type ) => document.addEventListener( type, ( e ) => {
		const card = e.target instanceof Element && e.target.closest( '.tour-card' );
		if ( card && card.querySelector( '[data-card-photos]' ) ) hydrate( card );
	}, { passive: true } ) );
	document.querySelectorAll( '[data-card-photos]' ).forEach( update );
	document.addEventListener( 'scroll', ( e ) => {
		if ( e.target instanceof Element && e.target.matches( '[data-card-photos]' ) ) {
			hydrate( e.target.closest( '.tour-card' ) );
			update( e.target );
		}
	}, { capture: true, passive: true } );
	document.addEventListener( 'click', ( e ) => {
		const step = e.target.closest( '[data-card-step]' );
		if ( ! step ) return;
		e.preventDefault();
		const list = step.closest( '.tour-card' ).querySelector( '[data-card-photos]' );
		const reduce = window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
		// Al inicio exacto de la foto destino (no "ancho × n": el ancho no es entero y el error se acumulaba).
		const n = Math.round( list.scrollLeft / Math.max( 1, list.clientWidth ) ) + Number( step.dataset.cardStep );
		const target = list.children[ Math.max( 0, Math.min( list.children.length - 1, n ) ) ];
		list.scrollBy( { left: target.getBoundingClientRect().left - list.getBoundingClientRect().left, behavior: reduce ? 'auto' : 'smooth' } );
	} );
	// Tarjetas agregadas después (Ver más): estado inicial de flechas y puntos.
	new MutationObserver( ( muts ) => muts.forEach( ( m ) => m.addedNodes.forEach( ( n ) => {
		if ( n.nodeType === 1 ) n.querySelectorAll?.( '[data-card-photos]' ).forEach( update );
	} ) ) ).observe( document.body, { childList: true, subtree: true } );
}() );

