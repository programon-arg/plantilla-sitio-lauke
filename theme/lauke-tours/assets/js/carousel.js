/**
 * Carruseles simples (lista con scroll horizontal + snap). Las flechas desplazan una "página" y se deshabilitan
 * en los extremos. Sin JS la lista igual se recorre con scroll/teclado.
 */
( function () {
	document.querySelectorAll( '[data-carousel-controls]' ).forEach( ( controls ) => {
		const track = document.getElementById( controls.dataset.carouselControls );
		if ( ! track ) return;
		const prev = controls.querySelector( '[data-carousel-prev]' );
		const next = controls.querySelector( '[data-carousel-next]' );
		const reduce = window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
		const update = () => {
			const max = track.scrollWidth - track.clientWidth - 2;
			const focused = document.activeElement;
			prev.disabled = track.scrollLeft <= 2;
			next.disabled = track.scrollLeft >= max;
			// Un botón deshabilitado con el foco lo pierde (va a <body>): pasa a la otra flecha.
			if ( focused === next && next.disabled && ! prev.disabled ) prev.focus();
			if ( focused === prev && prev.disabled && ! next.disabled ) next.focus();
			controls.hidden = max <= 0; // todo entra: sin flechas
		};
		const page = ( dir ) => track.scrollBy( { left: dir * track.clientWidth * 0.9, behavior: reduce ? 'auto' : 'smooth' } );
		prev.addEventListener( 'click', () => page( -1 ) );
		next.addEventListener( 'click', () => page( 1 ) );
		track.addEventListener( 'scroll', update, { passive: true } );
		window.addEventListener( 'resize', update );
		update();
	} );
} )();

/**
 * Slider infinito con puntos (promociones del home, Figma: puntos debajo; flechas en computadora a pedido del cliente,
 * `[data-slider-controls]`). Una pieza por vez con
 * scroll-snap; se agrega una copia de la última al principio y de la primera al final, y al terminar de desplazarse
 * sobre una copia se salta sin animación a la real: deslizar después de la última muestra la primera. Solo cuenta
 * las piezas visibles (hay promos solo para celular).
 */
( function () {
	document.querySelectorAll( '[data-slider]' ).forEach( ( track ) => {
		const dots = document.querySelector( `[data-slider-dots="${ track.id }"]` );
		const controls = document.querySelector( `[data-slider-controls="${ track.id }"]` );
		const items = [ ...track.children ];
		const reduce = window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
		let slides = [];
		let current = 0;
		let timer;

		const isGif = ( img ) => /\.gif(\?|$)/i.test( img.getAttribute( 'src' ) || '' );
		const clone = ( li ) => {
			const c = li.cloneNode( true );
			c.setAttribute( 'aria-hidden', 'true' );
			c.inert = true;
			c.dataset.clone = '';
			c.querySelectorAll( '[id]' ).forEach( ( el ) => el.removeAttribute( 'id' ) );
			c.querySelectorAll( 'img' ).forEach( ( img ) => { if ( ! isGif( img ) ) img.loading = 'eager'; } ); // las copias se ven al pasar de punta a punta
			return c;
		};
		// Con la página ya cargada, el resto de las piezas se bajan en segundo plano: con un scroll rápido no aparece
		// una pieza vacía esperando su imagen (lazy).
		// Los GIF animados quedan lazy: pesan varios MB (se bajan solo si se llega a esa pieza).
		const warm = () => track.querySelectorAll( 'img[loading="lazy"]' ).forEach( ( img ) => { if ( ! isGif( img ) ) img.loading = 'eager'; } );
		if ( document.readyState === 'complete' ) warm(); else window.addEventListener( 'load', warm, { once: true } );
		const go = ( i, smooth ) => {
			track.scrollTo( { left: slides[ i ].offsetLeft, behavior: smooth && ! reduce ? 'smooth' : 'auto' } );
		};
		// Flechas: una pieza por vez; desde la última, la siguiente es la copia de la primera (y al revés), así el
		// movimiento sigue para el mismo lado y settle() salta a la real.
		const step = ( dir ) => {
			if ( slides.length < 2 ) return;
			const kids = [ ...track.children ];
			const target = current + dir >= slides.length ? kids[ kids.length - 1 ] : ( current + dir < 0 ? kids[ 0 ] : slides[ current + dir ] );
			current = ( current + dir + slides.length ) % slides.length;
			paint();
			track.scrollTo( { left: target.offsetLeft, behavior: reduce ? 'auto' : 'smooth' } );
			if ( reduce ) settle();
		};
		if ( controls ) {
			controls.querySelector( '[data-carousel-prev]' ).addEventListener( 'click', () => step( -1 ) );
			controls.querySelector( '[data-carousel-next]' ).addEventListener( 'click', () => step( 1 ) );
		}
		const paint = () => {
			[ ...dots.children ].forEach( ( b, i ) => b.setAttribute( 'aria-current', i === current ? 'true' : 'false' ) );
		};
		const settle = () => {
			if ( drag ) return;
			track.style.scrollSnapType = '';
			const kids = [ ...track.children ];
			let near = kids[ 0 ];
			kids.forEach( ( k ) => { if ( Math.abs( k.offsetLeft - track.scrollLeft ) < Math.abs( near.offsetLeft - track.scrollLeft ) ) near = k; } );
			if ( near.hasAttribute( 'data-clone' ) ) {
				current = near === kids[ 0 ] ? slides.length - 1 : 0;
				go( current, false );
			} else {
				current = Math.max( 0, slides.indexOf( near ) );
			}
			paint();
		};
		const build = () => {
			track.querySelectorAll( '[data-clone]' ).forEach( ( c ) => c.remove() );
			slides = items.filter( ( li ) => getComputedStyle( li ).display !== 'none' );
			dots.replaceChildren();
			dots.hidden = slides.length < 2;
			if ( controls ) controls.hidden = slides.length < 2;
			if ( slides.length < 2 ) return;
			track.prepend( clone( slides[ slides.length - 1 ] ) );
			track.append( clone( slides[ 0 ] ) );
			slides.forEach( ( s, i ) => {
				const b = document.createElement( 'button' );
				b.type = 'button';
				b.className = 'slider-dots__dot';
				b.setAttribute( 'aria-label', dots.dataset.label.replace( '%d', i + 1 ) );
				b.setAttribute( 'aria-controls', track.id );
				b.addEventListener( 'click', () => { current = i; paint(); go( i, true ); } );
				dots.append( b );
			} );
			current = Math.min( current, slides.length - 1 );
			go( current, false );
			paint();
			watchVideos();
		};

		track.style.position = 'relative'; // offsetLeft de las piezas relativo a la lista

		// Videos (GIF convertidos): se reproducen solo mientras se ven, y nunca con "reducir movimiento" (queda el póster).
		const videoObserver = ! reduce && 'IntersectionObserver' in window ? new IntersectionObserver( ( entries ) => entries.forEach( ( e ) => {
			if ( e.isIntersecting ) e.target.play().catch( () => {} ); else e.target.pause();
		} ), { threshold: 0.5 } ) : null;
		const watchVideos = () => { if ( videoObserver ) track.querySelectorAll( 'video[data-promo-video]' ).forEach( ( v ) => videoObserver.observe( v ) ); };

		// Arrastrar con el mouse (en touch y trackpad el scroll nativo ya lo hace): sin snap mientras se arrastra;
		// al soltar, pasa a la pieza siguiente/anterior según la dirección. Si se arrastró, el clic no abre la promo.
		let drag = null;
		let dragged = false;
		track.addEventListener( 'pointerdown', ( e ) => {
			if ( e.pointerType !== 'mouse' || e.button !== 0 || slides.length < 2 ) return;
			drag = { x: e.clientX, left: track.scrollLeft };
			dragged = false;
		} );
		window.addEventListener( 'pointermove', ( e ) => {
			if ( ! drag ) return;
			const dx = e.clientX - drag.x;
			if ( ! dragged && Math.abs( dx ) < 5 ) return;
			if ( ! dragged ) { dragged = true; track.classList.add( 'is-dragging' ); track.style.scrollSnapType = 'none'; }
			track.scrollLeft = drag.left - dx;
		} );
		window.addEventListener( 'pointerup', ( e ) => {
			if ( ! drag ) return;
			const dx = e.clientX - drag.x;
			const kids = [ ...track.children ].filter( ( k ) => getComputedStyle( k ).display !== 'none' );
			const from = kids.reduce( ( a, k, i ) => ( Math.abs( k.offsetLeft - drag.left ) < Math.abs( kids[ a ].offsetLeft - drag.left ) ? i : a ), 0 );
			drag = null;
			track.classList.remove( 'is-dragging' );
			if ( ! dragged ) return;
			const to = kids[ Math.min( kids.length - 1, Math.max( 0, from + ( Math.abs( dx ) > 40 ? ( dx < 0 ? 1 : -1 ) : 0 ) ) ) ];
			track.scrollTo( { left: to.offsetLeft, behavior: reduce ? 'auto' : 'smooth' } );
		} );
		track.addEventListener( 'click', ( e ) => { if ( dragged ) { e.preventDefault(); dragged = false; } }, true );
		track.addEventListener( 'dragstart', ( e ) => e.preventDefault() );
		// Al terminar el desplazamiento (no a mitad de un arrastre); sin `scrollend`, cuando deja de haber scroll.
		if ( 'onscrollend' in window ) track.addEventListener( 'scrollend', settle );
		else track.addEventListener( 'scroll', () => { clearTimeout( timer ); timer = setTimeout( settle, 150 ); }, { passive: true } );
		let width = window.innerWidth;
		window.addEventListener( 'resize', () => { if ( window.innerWidth !== width ) { width = window.innerWidth; build(); } } );
		build();
	} );
} )();

/**
 * Marquee infinito (otros destinos del home). Se duplica la fila antes y después; el desplazamiento se mantiene en la
 * copia del medio sumando/restando el ancho de una fila, así nunca llega a un borde. Se mueve solo salvo con
 * "reducir movimiento", con el mouse sobre las tarjetas o el foco adentro; se puede deslizar, scrollear con el trackpad
 * o arrastrar con el mouse en cualquier momento (el automático espera un rato después del último gesto).
 */
( function () {
	document.querySelectorAll( '[data-marquee]' ).forEach( ( root ) => {
		const track = root.querySelector( '[data-marquee-track]' );
		const originals = [ ...track.children ];
		if ( ! track || originals.length < 2 ) return;
		const reduce = window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
		const speed = Number( root.dataset.marqueeSpeed ) || 40; // px por segundo (reseñas: más lento, se leen mientras pasan)
		const clone = ( li ) => {
			const c = li.cloneNode( true );
			c.setAttribute( 'aria-hidden', 'true' );
			c.inert = true;
			return c;
		};
		track.prepend( ...originals.map( clone ) );
		track.append( ...originals.map( clone ) );
		track.style.position = 'relative';

		let set = 0; // ancho de una fila (con su espacio)
		let pos = 0;
		// En pantallas táctiles (sin mouse) no se mueve solo: se desliza con el dedo. Tampoco con "reducir movimiento".
		// data-marquee-static: nunca se mueve solo, solo se arrastra/scrollea (las reseñas lo usaban hasta el 2026-10-28).
		const paused = root.hasAttribute( 'data-marquee-static' ) || reduce || ! window.matchMedia( '(hover: hover) and (pointer: fine)' ).matches;
		let hover = false;
		let focus = false;
		let userUntil = 0;
		let visible = false;
		let last = 0;
		let raf = 0;
		let drag = null;
		let dragged = false;

		const measure = () => {
			set = originals[ 0 ].offsetLeft - track.children[ 0 ].offsetLeft;
			pos = set + ( set ? ( ( track.scrollLeft % set ) + set ) % set : 0 );
			track.scrollLeft = pos;
		};
		const wrap = () => {
			if ( ! set ) return;
			const shift = pos < set * 0.5 ? set : pos > set * 1.5 ? -set : 0;
			pos += shift;
			if ( drag ) drag.left += shift; // un arrastre largo sigue sin saltar
		};
		const tick = ( t ) => {
			raf = 0;
			const dt = last ? Math.min( t - last, 50 ) : 0;
			last = t;
			const auto = ! paused && ! hover && ! focus && t > userUntil;
			if ( Math.abs( track.scrollLeft - pos ) > 2 ) pos = track.scrollLeft; // lo movió el usuario
			const before = pos;
			if ( auto ) pos += ( speed * dt ) / 1000;
			wrap();
			if ( auto || pos !== before ) track.scrollLeft = pos;
			if ( visible ) raf = requestAnimationFrame( tick );
		};
		const run = () => { if ( visible && ! raf ) { last = 0; raf = requestAnimationFrame( tick ); } };
		const userMoved = () => { userUntil = performance.now() + 2500; };

		[ 'pointerdown', 'wheel', 'touchstart', 'keydown' ].forEach( ( ev ) => track.addEventListener( ev, userMoved, { passive: true } ) );
		track.addEventListener( 'scroll', () => { if ( ! raf ) { pos = track.scrollLeft; wrap(); if ( pos !== track.scrollLeft ) track.scrollLeft = pos; } }, { passive: true } );
		track.addEventListener( 'mouseenter', () => { hover = true; } );
		track.addEventListener( 'mouseleave', () => { hover = false; } );

		// Arrastrar con el mouse (en touch el scroll nativo ya lo hace). Si se arrastró, el clic no abre la tarjeta.
		track.addEventListener( 'pointerdown', ( e ) => {
			if ( e.pointerType !== 'mouse' || e.button !== 0 ) return;
			drag = { x: e.clientX, left: track.scrollLeft };
			dragged = false;
		} );
		window.addEventListener( 'pointermove', ( e ) => {
			if ( ! drag ) return;
			const dx = e.clientX - drag.x;
			if ( ! dragged && Math.abs( dx ) < 5 ) return;
			if ( ! dragged ) { dragged = true; track.classList.add( 'is-dragging' ); }
			userMoved();
			pos = drag.left - dx;
			track.scrollLeft = pos;
		} );
		window.addEventListener( 'pointerup', () => {
			if ( ! drag ) return;
			drag = null;
			track.classList.remove( 'is-dragging' );
		} );
		track.addEventListener( 'click', ( e ) => { if ( dragged ) { e.preventDefault(); dragged = false; } }, true );
		track.addEventListener( 'dragstart', ( e ) => e.preventDefault() ); // sin "arrastrar imagen/enlace" del navegador
		// Solo el foco de teclado (un clic/arrastre también enfoca el enlace y lo dejaba frenado).
		root.addEventListener( 'focusin', ( e ) => { focus = e.target.matches( ':focus-visible' ); } );
		root.addEventListener( 'focusout', ( e ) => { focus = root.contains( e.relatedTarget ); } );
		new IntersectionObserver( ( [ e ] ) => { visible = e.isIntersecting; run(); } ).observe( track );
		let width = window.innerWidth;
		window.addEventListener( 'resize', () => { if ( window.innerWidth !== width ) { width = window.innerWidth; measure(); } } );

		measure();
		run();
	} );
} )();

/* Carrusel editorial de la portada del blog ([data-hero-slider], revisión del cliente #1, B1): una nota por vez, con
   flechas, indicadores y deslizamiento. Sin rotación automática (WCAG 2.2.2). Sin JS es una fila con scroll. */
( function () {
	document.querySelectorAll( '[data-hero-slider]' ).forEach( ( root ) => {
		const track = root.querySelector( '.blog-hero__track' );
		const slides = [ ...track.children ];
		const dots = [ ...root.querySelectorAll( '[data-hero-dot]' ) ];
		const prev = root.querySelector( '[data-hero-prev]' );
		const next = root.querySelector( '[data-hero-next]' );
		const reduce = window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
		const current = () => Math.round( track.scrollLeft / Math.max( 1, track.clientWidth ) );
		const go = ( i ) => {
			const n = Math.max( 0, Math.min( slides.length - 1, i ) );
			track.scrollBy( { left: slides[ n ].getBoundingClientRect().left - track.getBoundingClientRect().left, behavior: reduce ? 'auto' : 'smooth' } );
		};
		const update = () => {
			const n = current();
			dots.forEach( ( d, i ) => ( i === n ? d.setAttribute( 'aria-current', 'true' ) : d.removeAttribute( 'aria-current' ) ) );
			prev.disabled = n <= 0;
			next.disabled = n >= slides.length - 1;
			slides.forEach( ( s, i ) => s.toggleAttribute( 'inert', i !== n ) ); // fuera de vista: sin foco
		};
		prev.addEventListener( 'click', () => go( current() - 1 ) );
		next.addEventListener( 'click', () => go( current() + 1 ) );
		dots.forEach( ( d, i ) => d.addEventListener( 'click', () => go( i ) ) );
		track.addEventListener( 'scroll', () => window.requestAnimationFrame( update ), { passive: true } );
		window.addEventListener( 'resize', update );
		update();
	} );
}() );

