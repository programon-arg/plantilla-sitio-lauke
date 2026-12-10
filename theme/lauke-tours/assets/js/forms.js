/**
 * Formularios de consulta (form/consult-form). Mejora progresiva: sin JS se envían igual.
 * - Tras volver del envío, lleva el foco al resumen de errores o al mensaje de éxito.
 * - Evita el doble envío.
 */
( function () {
	const reduce = window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	/**
	 * Formularios con data-ajax (newsletter): se envían con fetch al mismo endpoint (`lc_ajax=1` → JSON), sin recargar.
	 * El botón muestra "Enviando…" con el spinner; el error queda junto al campo y el éxito reemplaza al formulario.
	 */
	const ajaxForm = ( box, form, button ) => {
		const label = button && button.querySelector( '[data-button-label]' );
		const idle = label ? label.textContent : '';
		const busy = ( on ) => {
			if ( ! button ) return;
			button.disabled = on;
			button.classList.toggle( 'is-loading', on );
			if ( on ) button.setAttribute( 'aria-busy', 'true' ); else button.removeAttribute( 'aria-busy' );
			if ( label ) label.textContent = on ? button.dataset.loadingLabel || idle : idle;
		};
		const showError = ( text ) => {
			const input = form.querySelector( 'input[type=email], input:not([type=hidden]):not([tabindex="-1"])' );
			let msg = form.querySelector( '[data-form-errors]' );
			if ( ! msg ) {
				msg = document.createElement( 'p' );
				msg.className = 'newsletter__error';
				msg.id = ( input ? input.id : form.id || 'form' ) + '-error';
				msg.setAttribute( 'role', 'alert' );
				msg.tabIndex = -1;
				msg.dataset.formErrors = '';
				form.append( msg );
			}
			msg.textContent = text;
			if ( input ) {
				input.setAttribute( 'aria-invalid', 'true' );
				input.setAttribute( 'aria-describedby', msg.id );
				input.focus();
			}
		};
		form.addEventListener( 'submit', async ( e ) => {
			e.preventDefault();
			if ( button && button.disabled ) return;
			busy( true );
			const data = new FormData( form );
			data.append( 'lc_ajax', '1' );
			try {
				// getAttribute: el form tiene un campo oculto `action` y form.action devuelve ese input, no la URL.
				const res = await fetch( form.getAttribute( 'action' ), { method: 'POST', body: data, credentials: 'same-origin' } );
				const json = await res.json();
				if ( json.ok ) {
					const ok = document.createElement( 'p' );
					ok.className = 'newsletter__success';
					ok.setAttribute( 'role', 'status' );
					ok.tabIndex = -1;
					ok.innerHTML = '<svg aria-hidden="true" focusable="false"><use href="#icon-check"/></svg>';
					ok.append( document.createTextNode( form.dataset.success || '' ) );
					form.replaceWith( ok );
					ok.focus();
					return;
				}
				const errors = Object.values( json.errors || {} );
				busy( false );
				showError( errors[ 0 ] || form.dataset.error );
			} catch ( err ) {
				busy( false );
				showError( form.dataset.error );
			}
		} );
	};

	document.querySelectorAll( '[data-consult-form]' ).forEach( ( box ) => {
		const target = box.querySelector( '[data-form-errors], [data-form-success]' );
		if ( target ) {
			// La vuelta del envío trae el ancla #consulta-{id}: el navegador la procesa al terminar de cargar y saca el
			// foco que se diera antes (el contenedor no es enfocable). Se quita el ancla y se enfoca después de `load`.
			if ( window.location.hash === '#' + box.id ) {
				history.replaceState( null, '', window.location.pathname + window.location.search );
			}
			const focus = () => {
				target.focus( { preventScroll: true } );
				target.scrollIntoView( { block: 'center', behavior: reduce ? 'auto' : 'smooth' } );
			};
			if ( document.readyState === 'complete' ) {
				focus();
			} else {
				window.addEventListener( 'load', () => requestAnimationFrame( focus ), { once: true } );
			}
		}
		const form = box.querySelector( 'form' );
		if ( ! form ) return;
		const button = form.querySelector( '[data-submit-once]' );
		if ( form.hasAttribute( 'data-ajax' ) && window.fetch ) {
			ajaxForm( box, form, button );
			return;
		}
		form.addEventListener( 'submit', () => {
			if ( button ) {
				// Después del envío actual: deshabilitar antes rompería el envío en algunos navegadores.
				setTimeout( () => { button.disabled = true; button.classList.add( 'is-loading' ); button.setAttribute( 'aria-busy', 'true' ); }, 0 );
			}
		} );
		// Volver con "Atrás" restaura la página desde la caché del navegador con el botón todavía en "enviando".
		window.addEventListener( 'pageshow', ( event ) => {
			if ( event.persisted && button ) {
				button.disabled = false;
				button.classList.remove( 'is-loading' );
				button.removeAttribute( 'aria-busy' );
			}
		} );
	} );
} )();

/* Fechas encadenadas ([data-after="id"]: "Salida" no antes de "Llegada"): el mínimo sigue a la otra fecha. El
   servidor lo valida igual. */
( function () {
	document.querySelectorAll( 'input[data-after]' ).forEach( ( input ) => {
		const other = document.getElementById( input.dataset.after );
		if ( ! other ) return;
		const base = input.min;
		// Al cargar solo se fija el mínimo; el valor se ajusta cuando la persona cambia la otra fecha (si el servidor
		// devolvió un error de fechas, el valor tiene que seguir siendo el que causó el error).
		const sync = ( adjust ) => {
			input.min = other.value && ( ! base || other.value > base ) ? other.value : base;
			if ( adjust && input.value && input.min && input.value < input.min ) input.value = input.min;
		};
		other.addEventListener( 'change', () => sync( true ) );
		sync( false );
	} );
}() );

