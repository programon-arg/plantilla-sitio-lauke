/**
 * Catálogo: con una categoría elegida, el buscador lleva a la página de esa categoría (conserva su
 * contenido y URL); sin categoría, a /todos/. Sin JS todo funciona por GET.
 */
( function () {
	const form = document.querySelector( '[data-catalog-form]' );
	if ( form ) {
		form.addEventListener( 'submit', ( e ) => {
			const cat = form.elements.categoria.value;
			const params = new URLSearchParams();
			[ 'q', 'zona', 'etiqueta', 'orden' ].forEach( ( k ) => { const v = form.elements[ k ]?.value.trim(); if ( v ) params.set( k, v ); } );
			const base = cat ? form.dataset.categoryBase + encodeURIComponent( cat ) + '/' : form.action;
			e.preventDefault();
			window.location.assign( base + ( params.toString() ? '?' + params : '' ) );
		} );
	}
} )();
