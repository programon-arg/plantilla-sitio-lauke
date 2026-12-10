/**
 * Navegación (§6.1):
 * - Menú mobile: aria-expanded, bloqueo de scroll, Escape y devolución de foco.
 * - Submenús desktop (disclosure): con mouse se abren al pasar por encima (hover); click/Enter, Escape, click afuera
 *   y salida de foco siguen funcionando (teclado y pantallas táctiles).
 * - Selector de idioma/moneda (<details>): uno abierto a la vez; click afuera y Escape cierran.
 */
( function () {
	const toggle = document.querySelector( '[data-menu-toggle]' );
	const nav = toggle && document.getElementById( toggle.getAttribute( 'aria-controls' ) );

	if ( nav ) {
		const setOpen = ( open ) => {
			toggle.setAttribute( 'aria-expanded', String( open ) );
			toggle.setAttribute( 'aria-label', open ? toggle.dataset.labelClose : toggle.dataset.labelOpen );
			// Panel fijo debajo del header, con scroll propio (en pantallas bajas los últimos ítems quedaban fuera).
			if ( open ) nav.style.setProperty( '--mobile-nav-top', `${ Math.max( 0, toggle.closest( 'header' ).getBoundingClientRect().bottom ) }px` );
			nav.hidden = ! open;
			document.body.classList.toggle( 'is-menu-open', open );
			if ( open ) nav.querySelector( 'a, button' )?.focus();
		};

		toggle.addEventListener( 'click', () => setOpen( toggle.getAttribute( 'aria-expanded' ) !== 'true' ) );
		document.addEventListener( 'keydown', ( e ) => {
			if ( e.key === 'Escape' && toggle.getAttribute( 'aria-expanded' ) === 'true' ) {
				setOpen( false );
				toggle.focus();
			}
		} );
		window.matchMedia( '(min-width: 1151px)' ).addEventListener( 'change', ( e ) => e.matches && setOpen( false ) );
	}

	// Menú mobile: grupos con submenú (Tours…) plegados; la flecha los despliega (pedido 2026-11-02).
	document.querySelectorAll( '[data-mobile-sub]' ).forEach( ( btn ) => {
		const sub = document.getElementById( btn.getAttribute( 'aria-controls' ) );
		const set = ( open ) => { btn.setAttribute( 'aria-expanded', String( open ) ); sub.hidden = ! open; };
		set( !! sub.querySelector( '[aria-current="page"]' ) ); // abierto si estás en una de sus páginas
		btn.addEventListener( 'click', () => set( btn.getAttribute( 'aria-expanded' ) !== 'true' ) );
	} );

	const subToggles = document.querySelectorAll( '[data-submenu-toggle]' );
	const setSub = ( btn, open ) => {
		btn.setAttribute( 'aria-expanded', String( open ) );
		document.getElementById( btn.getAttribute( 'aria-controls' ) ).hidden = ! open;
	};
	const closeAll = ( except ) => subToggles.forEach( ( b ) => b !== except && setSub( b, false ) );

	const canHover = window.matchMedia( '(hover: hover) and (pointer: fine)' );
	subToggles.forEach( ( btn ) => {
		const item = btn.closest( 'li' );
		let byHover = false; // abierto por hover: el primer click no lo cierra (si no, "pasar y hacer click" lo cerraba)
		let leaveTimer = 0;
		btn.addEventListener( 'click', () => {
			const expanded = btn.getAttribute( 'aria-expanded' ) === 'true';
			if ( expanded && byHover ) {
				byHover = false;
				return;
			}
			closeAll( btn );
			setSub( btn, ! expanded );
		} );
		item.addEventListener( 'mouseenter', () => {
			if ( ! canHover.matches ) return;
			clearTimeout( leaveTimer );
			if ( btn.getAttribute( 'aria-expanded' ) !== 'true' ) {
				closeAll( btn );
				setSub( btn, true );
				byHover = true;
			}
		} );
		item.addEventListener( 'mouseleave', () => {
			if ( ! canHover.matches ) return;
			// Pequeña demora: da tiempo a bajar al submenú sin que se cierre en el camino.
			leaveTimer = setTimeout( () => { setSub( btn, false ); byHover = false; }, 200 );
		} );
		item.addEventListener( 'keydown', ( e ) => {
			if ( e.key === 'Escape' && btn.getAttribute( 'aria-expanded' ) === 'true' ) {
				e.stopPropagation();
				setSub( btn, false );
				btn.focus();
			}
		} );
		item.addEventListener( 'focusout', ( e ) => ! item.contains( e.relatedTarget ) && setSub( btn, false ) );
	} );
	document.addEventListener( 'click', ( e ) => ! e.target.closest( '.primary-nav__item.has-children' ) && closeAll() );

	/* ---------- Selector de idioma y moneda ---------- */
	const switchers = [ ...document.querySelectorAll( '[data-switcher]' ) ];
	switchers.forEach( ( d ) => d.addEventListener( 'toggle', () => {
		if ( d.open ) switchers.forEach( ( o ) => o !== d && ( o.open = false ) );
	} ) );
	document.addEventListener( 'click', ( e ) => switchers.forEach( ( d ) => d.open && ! d.contains( e.target ) && ( d.open = false ) ) );
	document.addEventListener( 'keydown', ( e ) => {
		if ( e.key !== 'Escape' ) return;
		const open = switchers.find( ( d ) => d.open );
		if ( open ) {
			open.open = false;
			open.querySelector( 'summary' ).focus();
		}
	} );

	/* Header fijo: se va al bajar y vuelve al subir (layout.css). No se esconde con un menú, submenú o selector abierto,
	   ni con el foco de teclado adentro. --header-offset = alto del header visible (lo usan los elementos sticky). */
	const header = document.querySelector( '.site-header' );
	if ( header ) {
		const root = document.documentElement;
		const topbar = document.querySelector( '.topbar' );
		let last = window.scrollY;
		let queued = false;
		// Los submenús del menú de celular no cuentan: viven dentro del header aunque el menú esté cerrado, y el de la
		// sección actual arranca abierto (en fichas y catálogo dejaba el header fijo). Con el menú abierto ya lo marca
		// `is-menu-open`.
		const busy = () => document.body.classList.contains( 'is-menu-open' ) || header.matches( ':focus-within' ) || !! header.querySelector( '[aria-expanded="true"]:not(.mobile-nav__toggle), details[open]' );
		const update = () => {
			queued = false;
			const y = Math.max( 0, window.scrollY );
			const top = topbar ? topbar.offsetHeight : 0;
			const h = header.offsetHeight;
			if ( Math.abs( y - last ) > 4 || y <= top ) {
				header.classList.toggle( 'is-hidden', y > last && y > top + h && ! busy() );
				last = y;
			}
			if ( busy() ) header.classList.remove( 'is-hidden' );
			header.classList.toggle( 'is-stuck', y > top );
			const visible = header.classList.contains( 'is-hidden' ) ? 0 : Math.max( h, top + h - y );
			root.style.setProperty( '--header-offset', `${ visible }px` );
		};
		const schedule = () => { if ( ! queued ) { queued = true; requestAnimationFrame( update ); } };
		window.addEventListener( 'scroll', schedule, { passive: true } );
		window.addEventListener( 'resize', schedule );
		header.addEventListener( 'focusin', schedule );
		update();
	}

	/* Aviso de moneda: al elegir un idioma se marca el cambio (sessionStorage, solo esta pestaña) y en la página
	   siguiente se avisa en qué moneda están los precios, con acceso directo al selector. */
	const store = ( fn ) => { try { return fn( window.sessionStorage ); } catch ( e ) { return null; } };
	document.addEventListener( 'click', ( e ) => {
		const opt = e.target.closest( '.switcher__option[hreflang]' );
		if ( opt && opt.getAttribute( 'aria-current' ) !== 'true' ) store( ( s ) => s.setItem( 'lauke_lang_changed', '1' ) );
	} );
	const notice = document.querySelector( '[data-currency-notice]' );
	if ( notice && store( ( s ) => s.getItem( 'lauke_lang_changed' ) ) ) {
		store( ( s ) => s.removeItem( 'lauke_lang_changed' ) );
		const text = notice.querySelector( '.currency-notice__text' );
		notice.hidden = false;
		requestAnimationFrame( () => { text.textContent = notice.dataset.text; } );
		const close = () => { notice.hidden = true; };
		notice.querySelector( '[data-currency-notice-close]' ).addEventListener( 'click', close );
		notice.querySelector( '[data-currency-notice-change]' ).addEventListener( 'click', () => {
			close();
			// El selector visible: moneda sola en computadora, idioma + moneda en celular.
			const sw = [ ...document.querySelectorAll( '.switcher--currency, .switcher--combined' ) ].find( ( d ) => d.offsetParent !== null );
			// Después del clic: el cierre por "clic afuera" de los selectores corre en este mismo evento.
			if ( sw ) setTimeout( () => { sw.open = true; sw.querySelector( 'summary' )?.focus(); } );
		} );
		document.addEventListener( 'keydown', ( e ) => { if ( e.key === 'Escape' && ! notice.hidden ) close(); } );
	}
} )();
