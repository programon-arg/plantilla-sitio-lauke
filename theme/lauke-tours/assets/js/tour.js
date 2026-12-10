/**
 * Ficha de tour: visor de galería, "Ver más", navegación a secciones, compartir y modal de sugerencias.
 * Sin dependencias. Todo es mejora progresiva: sin JS la ficha muestra todo el contenido.
 */
( function () {
	const $ = ( sel, root = document ) => root.querySelector( sel );
	const $$ = ( sel, root = document ) => [ ...root.querySelectorAll( sel ) ];

	/* ---------- Visor de galería ---------- */
	const gallery = $( '[data-gallery-dialog]' );
	if ( gallery ) {
		const slides = $$( '[data-gallery-slide]', gallery );
		const indexEl = $( '[data-gallery-index]', gallery );
		let current = 0;
		let opener = null;
		const show = ( i ) => {
			current = ( i + slides.length ) % slides.length;
			slides.forEach( ( s, n ) => {
				s.hidden = n !== current;
				if ( n !== current ) $$( 'video', s ).forEach( ( v ) => v.pause() );
				// Video de archivo: al mostrarse carga solo el primer cuadro (no queda en negro) sin bajar todo el archivo.
				if ( n === current ) $$( 'video[preload="none"]', s ).forEach( ( v ) => { v.preload = 'metadata'; } );
				// YouTube: se carga (y arranca) al mostrarse; al salir se quita el src para que se detenga.
				$$( 'iframe[data-src]', s ).forEach( ( f ) => {
					if ( n === current && ! f.getAttribute( 'src' ) ) f.setAttribute( 'src', f.dataset.src );
					if ( n !== current && f.getAttribute( 'src' ) ) f.removeAttribute( 'src' );
				} );
			} );
			indexEl.textContent = String( current + 1 );
			const img = $( 'img', slides[ current ] );
			if ( img ) img.loading = 'eager';
		};
		$$( '[data-gallery-open]' ).forEach( ( btn ) => btn.addEventListener( 'click', () => {
			opener = btn;
			show( Number( btn.dataset.galleryOpen ) || 0 );
			gallery.showModal();
			$( '[data-gallery-close]', gallery ).focus();
		} ) );
		$( '[data-gallery-prev]', gallery ).addEventListener( 'click', () => show( current - 1 ) );
		$( '[data-gallery-next]', gallery ).addEventListener( 'click', () => show( current + 1 ) );
		$( '[data-gallery-close]', gallery ).addEventListener( 'click', () => gallery.close() );
		gallery.addEventListener( 'keydown', ( e ) => {
			if ( e.key === 'ArrowLeft' ) show( current - 1 );
			if ( e.key === 'ArrowRight' ) show( current + 1 );
		} );
		gallery.addEventListener( 'close', () => {
			$$( 'video', gallery ).forEach( ( v ) => v.pause() );
			$$( 'iframe[data-src]', gallery ).forEach( ( f ) => f.removeAttribute( 'src' ) );
			if ( opener ) opener.focus();
		} );
		// Swipe en touch (en mobile no hay flechas).
		let startX = null;
		gallery.addEventListener( 'touchstart', ( e ) => { startX = e.touches[ 0 ].clientX; }, { passive: true } );
		gallery.addEventListener( 'touchend', ( e ) => {
			if ( startX === null ) return;
			const dx = e.changedTouches[ 0 ].clientX - startX;
			if ( Math.abs( dx ) > 40 ) show( current + ( dx < 0 ? 1 : -1 ) );
			startX = null;
		} );
	}

	/* ---------- Fotos enlazadas dentro del texto (a[data-lightbox]): visor en lugar del archivo suelto ---------- */
	const lightbox = $( '[data-lightbox-dialog]' );
	const links = $$( 'a[data-lightbox]' );
	if ( lightbox && links.length ) {
		const img = $( '[data-lightbox-img]', lightbox );
		const prev = $( '[data-lightbox-prev]', lightbox );
		const next = $( '[data-lightbox-next]', lightbox );
		let set = [];
		let current = 0;
		let opener = null;
		const show = ( i ) => {
			current = ( i + set.length ) % set.length;
			const a = set[ current ];
			const thumb = $( 'img', a );
			img.src = a.href;
			img.alt = ( thumb && thumb.alt ) || a.getAttribute( 'aria-label' ) || '';
			$( '[data-lightbox-index]', lightbox ).textContent = String( current + 1 );
		};
		links.forEach( ( a ) => a.addEventListener( 'click', ( e ) => {
			e.preventDefault();
			// Recorre las fotos del mismo bloque (una galería, un día del itinerario).
			const scope = a.closest( '.gallery, .prose' ) || document;
			set = $$( 'a[data-lightbox]', scope );
			opener = a;
			$( '[data-lightbox-total]', lightbox ).textContent = String( set.length );
			prev.hidden = next.hidden = set.length < 2;
			show( set.indexOf( a ) );
			lightbox.showModal();
			$( '[data-lightbox-close]', lightbox ).focus();
		} ) );
		prev.addEventListener( 'click', () => show( current - 1 ) );
		next.addEventListener( 'click', () => show( current + 1 ) );
		$( '[data-lightbox-close]', lightbox ).addEventListener( 'click', () => lightbox.close() );
		lightbox.addEventListener( 'keydown', ( e ) => {
			if ( set.length < 2 ) return;
			if ( e.key === 'ArrowLeft' ) show( current - 1 );
			if ( e.key === 'ArrowRight' ) show( current + 1 );
		} );
		lightbox.addEventListener( 'close', () => { if ( opener ) opener.focus(); } );
		let startX = null;
		lightbox.addEventListener( 'touchstart', ( e ) => { startX = e.touches[ 0 ].clientX; }, { passive: true } );
		lightbox.addEventListener( 'touchend', ( e ) => {
			if ( startX === null || set.length < 2 ) return;
			const dx = e.changedTouches[ 0 ].clientX - startX;
			if ( Math.abs( dx ) > 40 ) show( current + ( dx < 0 ? 1 : -1 ) );
			startX = null;
		} );
	}

	/* ---------- "Ver más" ---------- */
	const sections = $( '.tour-sections' );
	const moreLabel = sections ? sections.dataset.moreLabel : 'Ver más';
	const lessLabel = sections ? sections.dataset.lessLabel : 'Ver menos';
	let uid = 0;
	const toggleButton = ( target, onToggle ) => {
		const btn = document.createElement( 'button' );
		btn.type = 'button';
		btn.className = 'text-link more-toggle';
		btn.textContent = moreLabel;
		btn.setAttribute( 'aria-expanded', 'false' );
		target.id = target.id || 'more-' + ( ++uid );
		btn.setAttribute( 'aria-controls', target.id );
		btn.addEventListener( 'click', () => {
			const open = btn.getAttribute( 'aria-expanded' ) !== 'true';
			btn.setAttribute( 'aria-expanded', String( open ) );
			btn.textContent = open ? lessLabel : moreLabel;
			onToggle( open );
		} );
		target.after( btn );
	};
	$$( '[data-more]' ).forEach( ( list ) => {
		const max = Number( list.dataset.more );
		const extra = [ ...list.children ].slice( max );
		if ( ! extra.length ) return;
		extra.forEach( ( li ) => li.setAttribute( 'data-more-hidden', '' ) );
		toggleButton( list, ( open ) => extra.forEach( ( li ) => li.toggleAttribute( 'data-more-hidden', ! open ) ) );
	} );
	// Texto largo (p. ej. política de cancelación): se ven las primeras líneas y "Ver más". Si es corto, completo:
	// antes se ocultaba entero y la sección quedaba con el título y "Ver más" solo.
	$$( '[data-collapse]' ).forEach( ( block ) => {
		if ( block.scrollHeight <= 240 ) return;
		block.classList.add( 'is-collapsed' );
		toggleButton( block, ( open ) => block.classList.toggle( 'is-collapsed', ! open ) );
	} );

	/* ---------- Navegación a secciones: marca la sección visible ---------- */
	const navLinks = $$( '.tour-nav a' );
	if ( navLinks.length && 'IntersectionObserver' in window ) {
		const byId = new Map( navLinks.map( ( a ) => [ a.hash.slice( 1 ), a ] ) );
		const io = new IntersectionObserver( ( entries ) => {
			entries.forEach( ( entry ) => {
				if ( entry.isIntersecting ) {
					navLinks.forEach( ( a ) => a.removeAttribute( 'aria-current' ) );
					const current = byId.get( entry.target.id );
					current?.setAttribute( 'aria-current', 'true' );
					// Celular/tablet: la fila se desliza sola para que la sección activa quede a la vista.
					const list = current?.closest( 'ul' );
					if ( list && list.scrollWidth > list.clientWidth ) {
						const reduce = window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
						const r = current.getBoundingClientRect();
						const box = list.getBoundingClientRect();
						list.scrollTo( { left: list.scrollLeft + ( r.left - box.left ) - ( box.width - r.width ) / 2, behavior: reduce ? 'auto' : 'smooth' } );
					}
				} else if ( entry.target.id === navLinks[ 0 ].hash.slice( 1 ) && entry.boundingClientRect.top > 0 ) {
					// Volviendo arriba de la primera sección: ninguna queda marcada.
					navLinks.forEach( ( a ) => a.removeAttribute( 'aria-current' ) );
				}
			} );
		}, { rootMargin: '-80px 0px -70% 0px' } );
		byId.forEach( ( _, id ) => { const el = document.getElementById( id ); if ( el ) io.observe( el ); } );
	}

	/* Fila de secciones que no entra (celular/tablet): degradado en el borde del lado donde hay más chips. */
	const navList = $( '.tour-nav ul' );
	if ( navList ) {
		const edges = () => {
			const max = navList.scrollWidth - navList.clientWidth;
			navList.classList.toggle( 'has-more-start', navList.scrollLeft > 4 );
			navList.classList.toggle( 'has-more-end', max - navList.scrollLeft > 4 );
		};
		navList.addEventListener( 'scroll', edges, { passive: true } );
		window.addEventListener( 'resize', edges );
		edges();
	}

	/* ---------- Barra fija "Reservar Ahora" (mobile): oculta mientras el panel de reserva está a la vista ---------- */
	const bar = $( '[data-booking-bar]' );
	const panel = document.getElementById( 'reservar' );
	if ( bar && panel && 'IntersectionObserver' in window ) {
		new IntersectionObserver( ( [ entry ] ) => {
			const hide = entry.isIntersecting;
			bar.classList.toggle( 'is-hidden', hide );
			bar.toggleAttribute( 'inert', hide );
		} ).observe( panel );
		bar.querySelector( 'a' ).addEventListener( 'click', ( e ) => {
			e.preventDefault();
			panel.scrollIntoView( { behavior: window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ? 'auto' : 'smooth', block: 'start' } );
			panel.focus( { preventScroll: true } );
		} );
	}

	/* ---------- Panel de reserva sticky más alto que la pantalla ----------
	   Con fecha, personas y servicios el panel supera el alto de la ventana: fijo arriba, el botón de reservar recién
	   aparecía al final de la página. Con `top` negativo el panel acompaña el scroll hasta que su borde inferior
	   (el botón) llega abajo de la ventana, y ahí queda fijo. */
	const sticky = $( '.tour-layout__booking' );
	if ( sticky && 'ResizeObserver' in window ) {
		sticky.style.top = '';
		const gap = parseFloat( getComputedStyle( sticky ).top ) || 0;
		const fit = () => {
			const extra = sticky.offsetHeight + 2 * gap - window.innerHeight;
			sticky.style.top = extra > 0 ? `${ gap - extra }px` : '';
		};
		new ResizeObserver( fit ).observe( sticky );
		window.addEventListener( 'resize', fit );
	}

	/* ---------- Compartir / copiar enlace ---------- */
	const share = $( '[data-share]' );
	if ( share ) {
		const status = $( '.tour-share__status', share );
		const data = { title: share.dataset.title, url: share.dataset.url };
		const native = $( '[data-share-native]', share );
		if ( navigator.share ) {
			native.hidden = false;
			native.addEventListener( 'click', () => navigator.share( data ).catch( () => {} ) );
		}
		$( '[data-share-copy]', share ).addEventListener( 'click', async () => {
			try {
				await navigator.clipboard.writeText( data.url );
				status.textContent = 'Enlace copiado';
			} catch ( e ) {
				status.textContent = data.url;
			}
			setTimeout( () => { status.textContent = ''; }, 3000 );
		} );
	}

	/* ---------- Popups informativos (garantía del precio más bajo, T2) ----------
	   [data-dialog-open="id"] abre el <dialog id>; X, Esc o clic afuera cierran; el foco vuelve al botón. */
	$$( '[data-dialog-open]' ).forEach( ( btn ) => {
		const dialog = document.getElementById( btn.dataset.dialogOpen );
		if ( ! dialog || typeof dialog.showModal !== 'function' ) return;
		btn.hidden = false;
		btn.addEventListener( 'click', () => {
			dialog.showModal();
			$( '[data-dialog-close]', dialog )?.focus();
		} );
		dialog.addEventListener( 'close', () => btn.focus() );
		$( '[data-dialog-close]', dialog )?.addEventListener( 'click', () => dialog.close() );
		dialog.addEventListener( 'click', ( e ) => { if ( e.target === dialog ) dialog.close(); } );
	} );

	/* ---------- Modal "Sumá otra experiencia" después de agregar al carrito ----------
	 * El formulario se envía en segundo plano y el modal se abre recién con el tour en el carrito: así "Seguir
	 * explorando", las tarjetas o cerrar no pierden la reserva (revisión cliente #1, T10). Si el envío no llega al
	 * carrito (validación de YITH, error de red), se envía normal y Woo muestra el aviso en la ficha. */
	const upsell = $( '[data-upsell-dialog]' );
	const form = $( '[data-booking-form] form.cart' );
	if ( upsell && form ) {
		let native = false;
		let busy = false;
		const mobile = window.matchMedia( '(max-width: 700px)' ); // en celular no se muestra (pedido 2026-10-15): agrega ruido
		const replacing = () => !! $( '[name="lauke_reemplazar"]', form )?.value; // "Cambiar fecha o viajeros" vuelve directo al carrito
		form.addEventListener( 'submit', async ( e ) => {
			if ( native || mobile.matches || replacing() ) return;
			e.preventDefault();
			e.stopImmediatePropagation();
			if ( busy ) return;
			busy = true;
			const submitter = e.submitter && form.contains( e.submitter ) ? e.submitter : $( '.single_add_to_cart_button', form );
			submitter?.setAttribute( 'aria-busy', 'true' );
			submitter?.classList.add( 'is-loading' );
			const sendNative = () => { native = true; form.requestSubmit( submitter || undefined ); };
			try {
				const data = new FormData( form );
				if ( submitter?.name ) data.append( submitter.name, submitter.value );
				const res = await fetch( form.getAttribute( 'action' ) || window.location.href, { method: 'POST', body: data, credentials: 'same-origin' } );
				const html = res.ok ? await res.text() : '';
				// Éxito = Woo redirigió al carrito (inc/compat/woocommerce.php). Se reconoce por la clase del body, no por la
				// URL (con TranslatePress la URL del carrito cambia según el idioma).
				const doc = /<body[^>]*class="[^"]*\bwoocommerce-cart\b/.test( html ) ? new DOMParser().parseFromString( html, 'text/html' ) : null;
				if ( ! doc ) {
					sendNative();
					return;
				}
				// Contador del carrito del header con el valor nuevo.
				const fresh = $$( '.cart-link', doc );
				$$( '.cart-link' ).forEach( ( link, i ) => { if ( fresh[ i ] ) link.replaceWith( fresh[ i ] ); } );
				upsell.showModal();
				$( '[data-upsell-continue]', upsell ).focus();
			} catch ( err ) {
				sendNative();
			} finally {
				busy = false;
				submitter?.removeAttribute( 'aria-busy' );
				submitter?.classList.remove( 'is-loading' );
			}
		}, true );
		$$( '[data-upsell-close]', upsell ).forEach( ( b ) => b.addEventListener( 'click', () => upsell.close() ) );
		// Cerrado con X o Esc: la reserva ya está en el carrito (el contador del header lo muestra); el foco vuelve al botón.
		upsell.addEventListener( 'close', () => { $( '.single_add_to_cart_button', form )?.focus(); } );
	}

	/* Calendario de YITH: los días no disponibles se marcan aria-disabled (el lector de pantalla los anuncia como no
	   disponibles y quedan exentos del contraste mínimo, WCAG 1.4.3). YITH redibuja el calendario al cambiar de mes. */
	const markDisabled = ( root ) => $$( 'td.ui-state-disabled > span, td.ui-datepicker-unselectable > span', root ).forEach( ( s ) => s.setAttribute( 'aria-disabled', 'true' ) );
	$$( '.booking-panel' ).forEach( ( panel ) => {
		markDisabled( panel );
		new MutationObserver( () => markDisabled( panel ) ).observe( panel, { childList: true, subtree: true } );
	} );

	/* Selector de viajeros de YITH: son <div>/<span> sin rol ni foco, no se podía usar con teclado (WCAG 2.1.1; detectado
	   en la revisión del cliente #1, T8). Se les da rol de botón, foco, Enter/Espacio, nombre ("Sumar: Adultos") y estado;
	   la cantidad se anuncia al cambiar y Esc cierra. Los íconos de YITH (svg role="img" sin nombre) quedan ocultos.
	   YITH redibuja partes del formulario: se aplica de nuevo en cada cambio (idempotente). */
	const asButton = ( el, label ) => {
		if ( ! el ) return;
		if ( ! el.hasAttribute( 'role' ) ) {
			el.setAttribute( 'role', 'button' );
			el.addEventListener( 'keydown', ( e ) => {
				if ( e.key === 'Enter' || e.key === ' ' ) {
					e.preventDefault();
					el.click();
				}
			} );
		}
		if ( label && el.getAttribute( 'aria-label' ) !== label ) el.setAttribute( 'aria-label', label );
	};
	const enhancePeople = ( panel ) => {
		const sel = $( '.yith-wcbk-people-selector', panel );
		if ( ! sel ) return;
		const toggle = $( '.yith-wcbk-people-selector__toggle-handler', sel );
		const box = $( '.yith-wcbk-people-selector__fields-container', sel );
		const open = sel.classList.contains( 'yith-wcbk-people-selector--opened' );
		const off = sel.classList.contains( 'yith-ext-disabled' ); // sin fecha elegida (yith-extensions)
		if ( box && ! box.id ) box.id = 'people-' + Math.random().toString( 36 ).slice( 2, 8 );
		if ( toggle ) {
			asButton( toggle );
			const label = ( panel.dataset.peopleLabel || '' ) + ': ' + ( $( '.yith-wcbk-people-selector__totals', toggle )?.textContent.trim() || '' );
			if ( toggle.getAttribute( 'aria-label' ) !== label ) toggle.setAttribute( 'aria-label', label );
			if ( toggle.getAttribute( 'aria-expanded' ) !== String( open ) ) toggle.setAttribute( 'aria-expanded', String( open ) );
			if ( box && toggle.getAttribute( 'aria-controls' ) !== box.id ) toggle.setAttribute( 'aria-controls', box.id );
			const tab = off ? '-1' : '0';
			if ( toggle.getAttribute( 'tabindex' ) !== tab ) toggle.setAttribute( 'tabindex', tab );
		}
		$$( '.yith-wcbk-people-selector__field', sel ).forEach( ( field ) => {
			const name = $( '.yith-wcbk-people-selector__field__title', field )?.textContent.trim() || '';
			[ [ '.yith-wcbk-people-selector__field__minus', panel.dataset.peopleRemove ], [ '.yith-wcbk-people-selector__field__plus', panel.dataset.peopleAdd ] ].forEach( ( [ s, tpl ] ) => {
				const btn = $( s, field );
				if ( ! btn ) return;
				asButton( btn, ( tpl || '%s' ).replace( '%s', name ) );
				const disabled = String( btn.classList.contains( 'yith-wcbk-people-selector__field__button--disabled' ) || off );
				if ( btn.getAttribute( 'aria-disabled' ) !== disabled ) btn.setAttribute( 'aria-disabled', disabled );
				const tab = open ? '0' : '-1';
				if ( btn.getAttribute( 'tabindex' ) !== tab ) btn.setAttribute( 'tabindex', tab );
			} );
			const total = $( '.yith-wcbk-people-selector__field__total', field );
			if ( total && ! total.hasAttribute( 'aria-live' ) ) total.setAttribute( 'aria-live', 'polite' );
		} );
		$$( 'svg[role="img"]', sel ).forEach( ( svg ) => { svg.removeAttribute( 'role' ); svg.setAttribute( 'aria-hidden', 'true' ); } );
		const close = $( '.yith-wcbk-people-selector__close-handler', sel );
		asButton( close );
		if ( close && close.getAttribute( 'tabindex' ) !== '0' ) close.setAttribute( 'tabindex', '0' );
		if ( ! sel.dataset.escBound ) {
			sel.dataset.escBound = '1';
			sel.addEventListener( 'keydown', ( e ) => {
				if ( e.key === 'Escape' && sel.classList.contains( 'yith-wcbk-people-selector--opened' ) ) {
					$( '.yith-wcbk-people-selector__close-handler', sel )?.click();
					$( '.yith-wcbk-people-selector__toggle-handler', sel )?.focus();
				}
			} );
		}
	};
	$$( '.booking-panel' ).forEach( ( panel ) => {
		enhancePeople( panel );
		new MutationObserver( () => enhancePeople( panel ) ).observe( panel, { childList: true, subtree: true, attributes: true, attributeFilter: [ 'class' ] } );
	} );

	/* Gift card: entrega por email (email de quien la recibe obligatorio) o "la recibo yo" (sin email: YITH se la manda a
	   quien compra con el PDF). Validación también en el servidor (inc/data/gift-card.php). */
	const delivery = $( '[data-gift-delivery]' );
	if ( delivery ) {
		const box = $( '[data-gift-email]' );
		const email = box && $( 'input', box );
		const sync = () => {
			const print = $( 'input[value="print"]', delivery )?.checked;
			if ( ! box || ! email ) {
				return;
			}
			box.hidden = print;
			email.required = ! print;
			if ( print ) {
				email.value = '';
			}
			// La fecha de envío solo aplica al envío por email.
			const later = $( '[data-gift-email-only]' );
			if ( later ) {
				later.hidden = print;
				if ( print ) {
					$$( 'input', later ).forEach( ( i ) => { i.value = ''; } );
				}
			}
		};
		delivery.addEventListener( 'change', sync );
		sync();
	}

	/* Gift cards (YITH, layout 2.0): el monto libre es un <div> (override del theme; antes un <button> con un campo
	   adentro, HTML inválido). Se replica lo que hacía el plugin al tocarlo como botón: marcarlo elegido y avisar el
	   cambio de monto. */
	if ( window.jQuery && $( '.ywgc-manual-amount-container' ) ) {
		window.jQuery( document ).on( 'click focusin', '.ywgc-manual-amount-container', function () {
			const jq = window.jQuery;
			jq( 'button.ywgc-amount-buttons, input.ywgc-amount-buttons' ).removeClass( 'selected_button' );
			jq( this ).addClass( 'selected_button' );
			jq( document ).trigger( 'ywgc-amount-changed', [ jq( this ) ] );
		} );
	}
} )();

