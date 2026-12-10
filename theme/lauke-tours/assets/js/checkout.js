/**
 * Flujo de reserva (CHECKOUT.md). Mejora progresiva: todo funciona sin JS.
 * - "Soy quien hizo la reserva": copia nombre, apellido y DNI del titular al viajero 1 de cada tour.
 * - Formulario de viajeros: bloquea el doble envío y lleva el foco a los errores.
 */
/* Términos y condiciones: Woo despliega el texto al tocar el enlace; se anuncia como desplegable (T16). */
( function () {
	document.addEventListener( 'click', ( e ) => {
		const link = e.target.closest( '.woocommerce-terms-and-conditions-link' );
		if ( ! link ) return;
		setTimeout( () => {
			const box = document.querySelector( '.woocommerce-terms-and-conditions' );
			if ( box ) link.setAttribute( 'aria-expanded', String( box.style.display !== 'none' && box.offsetParent !== null ) );
		}, 450 ); // después del slideToggle de Woo (400 ms)
	}, true ); // captura: el handler de Woo corta la propagación
}() );

( function () {
	const form = document.querySelector( '[data-travelers-form]' );
	if ( ! form ) return;

	const buyer = JSON.parse( form.dataset.buyer || '{}' );
	form.querySelectorAll( '[data-is-buyer]' ).forEach( ( toggle ) => { // uno por tour
		const card = toggle.closest( '.traveler-card' );
		toggle.addEventListener( 'change', () => {
			[ 'first_name', 'last_name', 'dni' ].forEach( ( key ) => {
				const input = card.querySelector( `[data-field="${ key }"]` );
				if ( ! input ) return;
				if ( toggle.checked ) {
					if ( ! input.value && buyer[ key ] ) {
						input.value = buyer[ key ];
						input.dataset.filled = '1';
					}
				} else if ( input.dataset.filled ) {
					input.value = '';
					delete input.dataset.filled;
				}
			} );
		} );
	} );

	// Hospedaje: "Todavía no tengo el hospedaje definido" desactiva el campo (deja de ser obligatorio) y cambia la ayuda.
	const pending = form.querySelector( '[data-hotel-pending]' );
	if ( pending ) {
		const wrap = pending.closest( '[data-hotel-field]' );
		const field = wrap.querySelector( 'textarea' );
		const help = wrap.querySelector( '[data-help-default]' );
		const sync = () => {
			field.disabled = pending.checked;
			field.required = ! pending.checked;
			field.setAttribute( 'aria-required', String( ! pending.checked ) );
			if ( pending.checked ) field.removeAttribute( 'aria-invalid' );
			help.textContent = pending.checked ? help.dataset.helpPending : help.dataset.helpDefault;
		};
		pending.addEventListener( 'change', sync );
		sync();
	}

	form.addEventListener( 'submit', () => {
		const button = form.querySelector( '[data-submit-once]' );
		if ( button ) {
			button.disabled = true;
			button.classList.add( 'is-loading' );
			button.setAttribute( 'aria-busy', 'true' );
		}
	} );

	const errors = document.querySelector( '[data-form-errors]' );
	if ( errors ) {
		errors.focus();
	} else if ( location.hash === '#viajeros' ) {
		document.getElementById( 'viajeros' )?.focus( { preventScroll: true } );
	}
} )();

/* Paso "Contacto y pago": estado de carga del botón de pago (§6.2) mientras Woo procesa el pedido. */
( function () {
	const $ = window.jQuery;
	if ( ! $ || ! document.querySelector( 'form.checkout' ) ) return;
	const set = ( on ) => {
		const button = document.getElementById( 'place_order' );
		if ( ! button ) return;
		button.classList.toggle( 'is-loading', on );
		on ? button.setAttribute( 'aria-busy', 'true' ) : button.removeAttribute( 'aria-busy' );
	};
	$( 'form.checkout' ).on( 'checkout_place_order', () => { set( true ); return true; } );
	$( document.body ).on( 'checkout_error updated_checkout', () => set( false ) );
} )();
