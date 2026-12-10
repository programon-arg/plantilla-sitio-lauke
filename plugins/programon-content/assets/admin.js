/**
 * Programon Content — repeater (agregar/quitar/reordenar), galería (wp.media) y editores en filas.
 */
( function ( $ ) {
	const i18n = ( window.programonContent || {} ).i18n || {};
	const editorSettings = { tinymce: true, quicktags: true, mediaButtons: false }; // defaults de WP (un objeto parcial deja TinyMCE sin plugins/tema)

	// En el editor de bloques, el editor clásico (TinyMCE) vive en wp.oldEditor; wp.editor es Gutenberg.
	const classic = () => ( window.wp && ( wp.oldEditor || ( wp.editor && wp.editor.initialize && wp.editor ) ) ) || null;

	const initEditors = ( scope ) => {
		const ed = classic();
		if ( ! ed ) return;
		scope.querySelectorAll( 'textarea.pc-wysiwyg' ).forEach( ( ta ) => {
			if ( ta.dataset.pcEditor ) return;
			ed.initialize( ta.id, editorSettings );
			// Solo se marca si TinyMCE quedó armado (si los settings del editor aún no cargaron, falla en silencio).
			if ( window.tinymce && tinymce.get( ta.id ) ) ta.dataset.pcEditor = '1';
		} );
	};
	const removeEditors = ( scope ) => {
		const ed = classic();
		if ( ! ed ) return;
		scope.querySelectorAll( 'textarea.pc-wysiwyg' ).forEach( ( ta ) => {
			if ( ! ta.dataset.pcEditor ) return;
			if ( window.tinymce && tinymce.get( ta.id ) ) tinymce.get( ta.id ).save();
			ed.remove( ta.id );
			delete ta.dataset.pcEditor;
		} );
	};
	// El editor de bloques mueve las cajas de campos después de cargar y eso resetea los iframes de
	// TinyMCE: el texto sigue en el textarea pero el editor queda en blanco (y al guardar lo vaciaría).
	// Un editor roto se rearma desde el textarea, sin dejar que TinyMCE lo pise al desarmarse.
	const isBroken = ( id ) => {
		const mce = window.tinymce && tinymce.get( id );
		if ( ! mce || mce.isHidden() ) return false; // pestaña Código: el textarea manda.
		const body = mce.iframeElement && mce.iframeElement.contentDocument && mce.iframeElement.contentDocument.body;
		return ! body || ! body.isContentEditable;
	};
	const repairEditors = () => {
		const ed = classic();
		if ( ! ed ) return;
		document.querySelectorAll( 'textarea.pc-wysiwyg' ).forEach( ( ta ) => {
			if ( ! ta.dataset.pcEditor || ! isBroken( ta.id ) ) return;
			const value = ta.value;
			ed.remove( ta.id );
			ta.value = value;
			delete ta.dataset.pcEditor;
			initEditors( ta.parentElement );
		} );
		// Campos wysiwyg sueltos (wp_editor de PHP): se rearman con su configuración original.
		const pre = window.tinyMCEPreInit && tinyMCEPreInit.mceInit;
		document.querySelectorAll( '.pc-fields textarea.wp-editor-area:not(.pc-wysiwyg)' ).forEach( ( ta ) => {
			if ( ! pre || ! pre[ ta.id ] || ! isBroken( ta.id ) ) return;
			const value = ta.value;
			tinymce.get( ta.id ).remove();
			ta.value = value;
			tinymce.init( pre[ ta.id ] );
		} );
	};
	if ( document.body.classList.contains( 'block-editor-page' ) ) {
		let checks = 0;
		const timer = setInterval( () => { repairEditors(); if ( ++checks > 20 ) clearInterval( timer ); }, 500 );
		// Por si el editor vuelve a mover las cajas más tarde (abrir/cerrar paneles): revisar al acercarse.
		document.addEventListener( 'pointerover', ( e ) => e.target.closest && e.target.closest( '.pc-fields' ) && repairEditors(), { passive: true } );
		document.addEventListener( 'focusin', ( e ) => e.target.closest && e.target.closest( '.pc-fields' ) && repairEditors() );
	}
	const renumber = ( list ) => {
		list.querySelectorAll( ':scope > .pc-row' ).forEach( ( row, i ) => {
			const n = row.querySelector( '.pc-row__n' );
			if ( n ) n.textContent = String( i + 1 );
		} );
	};

	// Repeater
	document.querySelectorAll( '.pc-repeater' ).forEach( ( rep ) => {
		const list = rep.querySelector( '.pc-repeater__rows' );
		const tpl = rep.querySelector( '.pc-repeater__template' );
		let counter = list.children.length + 1000; // claves nuevas únicas; el orden real lo da el DOM.

		// Los settings del editor clásico se imprimen al final del footer: esperar a 'load'.
		if ( document.readyState === 'complete' ) initEditors( list );
		else window.addEventListener( 'load', () => initEditors( list ) );

		rep.querySelector( '.pc-repeater__add' ).addEventListener( 'click', () => {
			const key = 'new-' + ( counter++ );
			const html = tpl.innerHTML.replaceAll( '__ROW__', key );
			list.insertAdjacentHTML( 'beforeend', html );
			const row = list.lastElementChild;
			renumber( list );
			initEditors( row );
			row.querySelector( 'input, textarea, select' )?.focus();
		} );

		list.addEventListener( 'click', ( e ) => {
			const btn = e.target.closest( 'button' );
			const row = btn && btn.closest( '.pc-row' );
			if ( ! row || row.parentElement !== list ) return;

			if ( btn.classList.contains( 'pc-row__remove' ) ) {
				const next = row.nextElementSibling || row.previousElementSibling;
				removeEditors( row );
				row.remove();
				renumber( list );
				( next ? next.querySelector( '.pc-row__remove' ) : rep.querySelector( '.pc-repeater__add' ) ).focus();
				return;
			}
			const up = btn.classList.contains( 'pc-row__up' );
			const down = btn.classList.contains( 'pc-row__down' );
			if ( ! up && ! down ) return;
			const sibling = up ? row.previousElementSibling : row.nextElementSibling;
			if ( ! sibling ) return;
			// Mover un iframe de TinyMCE lo resetea: se desarma y se vuelve a armar.
			removeEditors( row );
			removeEditors( sibling );
			up ? list.insertBefore( row, sibling ) : list.insertBefore( sibling, row );
			initEditors( row );
			initEditors( sibling );
			renumber( list );
			btn.focus();
		} );
	} );

	// Galería (y media: imagen única, data-single)
	document.querySelectorAll( '.pc-gallery' ).forEach( ( gal ) => {
		const single = gal.dataset.single === '1';
		const input = gal.querySelector( '.pc-gallery__value' );
		const list = gal.querySelector( '.pc-gallery__list' );
		const sync = () => {
			input.value = [ ...list.querySelectorAll( '.pc-gallery__item' ) ].map( ( li ) => li.dataset.id ).join( ',' );
		};
		$( list ).sortable( { update: sync } );

		list.addEventListener( 'click', ( e ) => {
			const btn = e.target.closest( '.pc-gallery__remove' );
			if ( ! btn ) return;
			btn.closest( '.pc-gallery__item' ).remove();
			sync();
			gal.querySelector( '.pc-gallery__add' ).focus();
		} );

		// Calidad (data-min-width / data-orientation): avisa al elegir, no bloquea. Mismo criterio que media_warning().
		const warning = gal.parentElement.querySelector( '.pc-media__warning' );
		const warn = ( a ) => {
			if ( ! warning ) return;
			const min = parseInt( gal.dataset.minWidth || '0', 10 );
			const o = gal.dataset.orientation || '';
			let msg = '';
			if ( a && a.type === 'image' && a.width && a.height ) {
				if ( min && a.width < min ) msg = gal.dataset.warnSmall.replace( '{w}', a.width ).replace( '{min}', min );
				else if ( o === 'landscape' && a.width < a.height ) msg = gal.dataset.warnOrientation;
				else if ( o === 'square' && Math.abs( a.width / a.height - 1 ) > 0.15 ) msg = gal.dataset.warnOrientation;
			}
			warning.textContent = msg;
			warning.hidden = ! msg;
		};
		// Secciones de página: "Sin imagen elegida: se mantiene la actual" + miniatura, solo mientras no haya una elegida.
		const current = [ ...gal.parentElement.querySelectorAll( '.pc-current, .pc-current__img' ) ];
		const showCurrent = () => current.forEach( ( el ) => { el.hidden = !! list.querySelector( '.pc-gallery__item' ); } );
		list.addEventListener( 'click', ( e ) => { if ( e.target.closest( '.pc-gallery__remove' ) ) { warn( null ); showCurrent(); } } );

		let frame;
		gal.querySelector( '.pc-gallery__add' ).addEventListener( 'click', () => {
			const library = gal.dataset.library || 'image';
			frame = frame || wp.media( single
				? { title: i18n.mediaTitleOne, button: { text: i18n.mediaButtonOne }, library: { type: library }, multiple: false }
				: { title: i18n.mediaTitle, button: { text: i18n.mediaButton }, library: { type: 'image' }, multiple: 'add' } );
			frame.off( 'select' ).on( 'select', () => {
				if ( single ) list.innerHTML = '';
				frame.state().get( 'selection' ).each( ( att ) => {
					const a = att.toJSON();
					if ( list.querySelector( `[data-id="${ a.id }"]` ) ) return;
					const thumb = ( a.sizes && ( ( single && a.sizes.medium ) || a.sizes.thumbnail || a.sizes.full ) ) || { url: a.url };
					const li = document.createElement( 'li' );
					li.className = 'pc-gallery__item';
					li.dataset.id = a.id;
					const preview = a.type === 'image' ? `<img src="${ thumb.url }" alt="">` : `<span class="pc-gallery__file"></span>`;
					li.innerHTML = `${ preview }<button type="button" class="pc-gallery__remove" aria-label="${ i18n.removeImage }">&times;</button>`;
					if ( a.type !== 'image' ) li.querySelector( '.pc-gallery__file' ).textContent = a.filename;
					list.appendChild( li );
					if ( single ) warn( a );
				} );
				sync();
				showCurrent();
			} );
			frame.open();
		} );
	} );

	// Relación con posts: buscar (datalist) + agregar, quitar, reordenar arrastrando.
	document.querySelectorAll( '.pc-posts' ).forEach( ( box ) => {
		const list = box.querySelector( '.pc-posts__list' );
		const search = box.querySelector( '.pc-posts__add input' );
		const options = [ ...box.querySelectorAll( 'datalist option' ) ].map( ( o ) => o.value );
		$( list ).sortable();

		const add = () => {
			const match = /\(#(\d+)\)/.exec( search.value ) || ( /^\d+$/.test( search.value.trim() ) && [ 0, search.value.trim() ] );
			const id = match && match[ 1 ];
			const label = id && options.find( ( v ) => v.includes( `(#${ id })` ) );
			if ( ! label ) { search.setAttribute( 'aria-invalid', 'true' ); return; }
			search.removeAttribute( 'aria-invalid' );
			if ( ! list.querySelector( `[data-id="${ id }"]` ) ) {
				const li = document.createElement( 'li' );
				li.className = 'pc-posts__item';
				li.dataset.id = id;
				li.innerHTML = `<input type="hidden" name="${ box.dataset.name }" value="${ id }"><span class="pc-posts__title"></span><button type="button" class="button-link pc-posts__remove">${ i18n.remove }</button>`;
				li.querySelector( '.pc-posts__title' ).textContent = label;
				li.querySelector( 'button' ).setAttribute( 'aria-label', `${ i18n.remove } ${ label }` );
				list.appendChild( li );
			}
			search.value = '';
			search.focus();
		};
		box.querySelector( '.pc-posts__add button' ).addEventListener( 'click', add );
		search.addEventListener( 'keydown', ( e ) => { if ( e.key === 'Enter' ) { e.preventDefault(); add(); } } );
		list.addEventListener( 'click', ( e ) => {
			const btn = e.target.closest( '.pc-posts__remove' );
			if ( ! btn ) return;
			const li = btn.closest( '.pc-posts__item' );
			const next = li.nextElementSibling || li.previousElementSibling;
			li.remove();
			( next ? next.querySelector( '.pc-posts__remove' ) : search ).focus();
		} );
	} );

	// Color: selector de WordPress (iris) con botón "Borrar".
	if ( $.fn.wpColorPicker ) {
		$( '.pc-color' ).each( function () {
			const palette = this.dataset.palette ? JSON.parse( this.dataset.palette ) : true;
			$( this ).wpColorPicker( { palettes: palette } );
		} );
	}

	// Asegura que los editores vuelquen su contenido al guardar.
	// Editor clásico: submit del form. Editor de bloques: guarda las cajas meta por su cuenta,
	// así que se sincroniza en cada cambio de TinyMCE.
	$( '#post' ).on( 'submit', () => window.tinymce && tinymce.triggerSave() );
	if ( window.tinymce ) {
		tinymce.on( 'AddEditor', ( e ) => e.editor.on( 'change input undo redo', () => e.editor.save() ) );
	}
} )( jQuery );
