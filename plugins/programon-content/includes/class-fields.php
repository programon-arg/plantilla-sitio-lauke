<?php
/**
 * Cajas de campos en el editor + guardado en formato compatible con JetEngine.
 *
 * Reglas:
 * - Solo se guardan campos presentes en el formulario (`programon_present[name]`).
 * - Guardar sin cambios no altera la meta (update_post_meta no escribe si el valor es igual).
 * - Textos cortos admiten HTML inline mínimo (los datos de Jet traen <i>, <strong>…).
 */

defined( 'ABSPATH' ) || exit;

final class Programon_Content_Fields {

	const NONCE = 'programon_content_nonce';

	public static function init(): void {
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_boxes' ), 1, 2 ); // antes que otros plugins: las secciones arriba
		add_action( 'save_post', array( __CLASS__, 'save' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_filter( 'is_protected_meta', array( __CLASS__, 'protect_managed_meta' ), 10, 3 );
		// Páginas con `hide_editor`: la plantilla no usa el contenido, solo las secciones. Pantalla clásica sin el editor
		// (el contenido viejo queda guardado, no se borra) para que las secciones queden a la vista y nadie edite algo
		// que no se publica.
		add_filter( 'use_block_editor_for_post', static fn( $use, $post ) => ! empty( Programon_Content_Config::page( $post instanceof WP_Post ? $post : null )['hide_editor'] ) ? false : $use, 20, 2 );
		add_action( 'load-post.php', array( __CLASS__, 'maybe_hide_editor' ) );
		// Campos de términos (p.ej. contenido SEO de categorías): pantalla "Editar término".
		foreach ( Programon_Content_Config::get()['taxonomies'] as $taxonomy => $def ) {
			if ( ! empty( $def['fields'] ) ) {
				add_action( $taxonomy . '_edit_form_fields', array( __CLASS__, 'render_term_fields' ), 10, 2 );
				add_action( 'edited_' . $taxonomy, array( __CLASS__, 'save_term' ), 10, 1 );
			}
		}
	}

	private static function term_fields( string $taxonomy ): array {
		return Programon_Content_Config::get()['taxonomies'][ $taxonomy ]['fields'] ?? array();
	}

	public static function render_term_fields( WP_Term $term, string $taxonomy ): void {
		$def = Programon_Content_Config::get()['taxonomies'][ $taxonomy ] ?? array();
		echo '<tr class="form-field programon-term-fields"><td colspan="2">';
		printf( '<h2>%s</h2>', esc_html( $def['box_title'] ?? __( 'Contenido', 'programon-content' ) ) );
		wp_nonce_field( 'programon_term_' . $term->term_id, self::NONCE );
		echo '<div class="pc-fields">';
		foreach ( self::term_fields( $taxonomy ) as $field ) {
			self::render_field( $field, get_term_meta( $term->term_id, $field['name'], true ) );
		}
		echo '</div></td></tr>';
	}

	public static function save_term( int $term_id ): void {
		$term = get_term( $term_id );
		if ( ! $term instanceof WP_Term || ! isset( $_POST[ self::NONCE ] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE ] ) ), 'programon_term_' . $term_id ) || ! current_user_can( 'edit_term', $term_id ) ) {
			return;
		}
		self::save_fields(
			self::term_fields( $term->taxonomy ),
			static fn( $key ) => get_term_meta( $term_id, $key, true ),
			static fn( $key, $value ) => update_term_meta( $term_id, $key, $value ),
			static fn( $key ) => delete_term_meta( $term_id, $key )
		);
	}

	/**
	 * Los campos que maneja esta caja no se muestran ni se guardan desde la caja nativa
	 * "Campos personalizados" (que los reescribiría, p.ej. con \r\n, o en crudo).
	 */
	public static function protect_managed_meta( $protected, $meta_key, $meta_type ) {
		if ( $protected || 'post' !== $meta_type || ! is_admin() ) {
			return $protected;
		}
		static $keys = null;
		if ( null === $keys ) {
			$keys = array();
			foreach ( Programon_Content_Config::get()['post_types'] as $def ) {
				foreach ( (array) ( $def['fields'] ?? array() ) as $f ) {
					$keys[ $f['name'] ] = true;
				}
			}
			foreach ( Programon_Content_Config::pages() as $def ) {
				foreach ( Programon_Content_Config::page_fields( $def ) as $f ) {
					$keys[ $f['name'] ] = true;
				}
			}
		}
		return isset( $keys[ $meta_key ] );
	}

	private static function fields_for( string $post_type ): array {
		$def = Programon_Content_Config::post_type( $post_type );
		return $def['fields'] ?? array();
	}

	public static function enqueue( string $hook ): void {
		$screen = get_current_screen();
		$is_post = in_array( $hook, array( 'post.php', 'post-new.php' ), true ) && $screen && ( self::fields_for( $screen->post_type ) || Programon_Content_Config::page( get_post() ) );
		$is_term = 'term.php' === $hook && $screen && self::term_fields( (string) $screen->taxonomy );
		if ( ! $is_post && ! $is_term && ! Programon_Content_Options::is_options_screen( $hook ) ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_editor();
		wp_enqueue_style( 'programon-content', PROGRAMON_CONTENT_URL . 'assets/admin.css', array( 'wp-color-picker' ), (string) filemtime( PROGRAMON_CONTENT_DIR . '/assets/admin.css' ) );
		wp_enqueue_script( 'programon-content', PROGRAMON_CONTENT_URL . 'assets/admin.js', array( 'jquery', 'jquery-ui-sortable', 'wp-color-picker' ), (string) filemtime( PROGRAMON_CONTENT_DIR . '/assets/admin.js' ), true );
		wp_localize_script( 'programon-content', 'programonContent', array(
			'i18n' => array(
				'row'         => __( 'Fila', 'programon-content' ),
				'mediaTitle'  => __( 'Elegí imágenes', 'programon-content' ),
				'mediaButton' => __( 'Usar imágenes', 'programon-content' ),
				'removeImage' => __( 'Quitar imagen', 'programon-content' ),
				'mediaTitleOne'  => __( 'Elegí una imagen', 'programon-content' ),
				'mediaButtonOne' => __( 'Usar imagen', 'programon-content' ),
				'remove'         => __( 'Quitar', 'programon-content' ),
			),
		) );
	}

	public static function add_boxes( string $post_type, $post = null ): void {
		$page = Programon_Content_Config::page( $post instanceof WP_Post ? $post : null );
		foreach ( (array) ( $page['sections'] ?? array() ) as $i => $section ) {
			add_meta_box( 'programon-page-' . $i, $section['title'] ?? __( 'Sección', 'programon-content' ), array( __CLASS__, 'render_page_section' ), 'page', 'normal', 'high', array( 'section' => $i ) );
		}
		if ( $page ) {
			// Las secciones primero, aunque otro plugin haya registrado su caja antes (p.ej. en admin_menu).
			global $wp_meta_boxes;
			$high = (array) ( $wp_meta_boxes['page']['normal']['high'] ?? array() );
			$ours = array_filter( $high, static fn( $key ) => str_starts_with( (string) $key, 'programon-page-' ), ARRAY_FILTER_USE_KEY );
			$wp_meta_boxes['page']['normal']['high'] = $ours + $high; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		}
		$def = Programon_Content_Config::post_type( $post_type );
		if ( empty( $def['fields'] ) ) {
			return;
		}
		add_meta_box( 'programon-content-' . $post_type, $def['box_title'] ?? __( 'Datos', 'programon-content' ), array( __CLASS__, 'render_box' ), $post_type, 'normal', 'high' );
	}

	public static function render_box( WP_Post $post ): void {
		wp_nonce_field( 'programon_save_' . $post->ID, self::NONCE );
		echo '<div class="pc-fields">';
		foreach ( self::fields_for( $post->post_type ) as $field ) {
			// `default` solo para posts que nunca tuvieron el campo (igual que Jet con is_checked).
			$value = isset( $field['default'] ) && ! metadata_exists( 'post', $post->ID, $field['name'] ) ? $field['default'] : get_post_meta( $post->ID, $field['name'], true );
			self::render_field( $field, $value );
		}
		echo '</div>';
	}

	public static function maybe_hide_editor(): void {
		$post = isset( $_GET['post'] ) ? get_post( absint( $_GET['post'] ) ) : null; // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! empty( Programon_Content_Config::page( $post )['hide_editor'] ) ) {
			remove_post_type_support( 'page', 'editor' );
		}
	}

	/**
	 * Una sección editable de una página. Campo vacío = lo que la página muestra hoy: se ve como texto de fondo
	 * (texto) o como "Hoy se muestra" (imagen), calculado al abrir la pantalla con `defaults` de la configuración.
	 */
	public static function render_page_section( WP_Post $post, array $box ): void {
		static $nonce = false, $defaults = null;
		$def     = Programon_Content_Config::page( $post );
		$section = $def['sections'][ $box['args']['section'] ] ?? array();
		if ( ! $nonce ) {
			wp_nonce_field( 'programon_save_' . $post->ID, self::NONCE );
			$nonce = true;
			if ( ! empty( $def['notice'] ) ) {
				printf( '<p class="pc-page-notice">%s</p>', esc_html( $def['notice'] ) );
			}
		}
		if ( null === $defaults ) {
			$defaults = array();
			if ( isset( $def['defaults'] ) && is_callable( $def['defaults'] ) ) {
				try {
					$defaults = (array) call_user_func( $def['defaults'], $post );
				} catch ( Throwable $e ) {
					$defaults = array();
				}
			}
		}
		if ( ! empty( $section['description'] ) ) {
			printf( '<p class="description">%s</p>', esc_html( $section['description'] ) );
		}
		echo '<div class="pc-fields">';
		foreach ( (array) ( $section['fields'] ?? array() ) as $field ) {
			$current = $defaults[ $field['name'] ] ?? null;
			if ( 'media' === $field['type'] ) {
				$field['current'] = (int) $current;
			} elseif ( is_string( $current ) && '' !== $current ) {
				$plain = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( str_replace( '</p>', "</p>\n", $current ) ) ) );
				if ( 'wysiwyg' === $field['type'] ) {
					/* translators: %s: texto que se muestra hoy */
					$field['description'] = trim( ( $field['description'] ?? '' ) . ' ' . sprintf( __( 'Vacío = se mantiene el texto actual: "%s"', 'programon-content' ), wp_html_excerpt( $plain, 160, '…' ) ) );
				} else {
					$field['placeholder'] = 'textarea' === $field['type'] ? wp_strip_all_tags( $current ) : $plain;
				}
			}
			self::render_field( $field, get_post_meta( $post->ID, $field['name'], true ) );
		}
		echo '</div>';
	}

	/**
	 * Opciones como valor guardado => etiqueta. Acepta lista simple (valor = etiqueta)
	 * o asociativa (p.ej. Jet guarda 'yes' y muestra 'Si').
	 */
	private static function options( array $f ): array {
		$opts = (array) ( $f['options'] ?? array() );
		if ( array_keys( $opts ) === range( 0, count( $opts ) - 1 ) ) { // lista simple
			$opts = array_combine( array_map( 'strval', $opts ), $opts ) ?: array();
		}
		$map = array();
		foreach ( $opts as $value => $label ) {
			$map[ (string) $value ] = (string) $label;
		}
		return $map;
	}

	private static function input_name( string $name, string $suffix = '' ): string {
		return 'programon[' . $name . ']' . $suffix;
	}

	/** @internal También lo usa Programon_Content_Options. */
	public static function render_field( array $f, $value ): void {
		$id = 'pc-' . sanitize_html_class( $f['name'] );
		printf( '<div class="pc-field pc-field--%s">', esc_attr( $f['type'] ) );
		printf( '<input type="hidden" name="programon_present[%s]" value="1">', esc_attr( $f['name'] ) );

		$label_tag = in_array( $f['type'], array( 'checkboxes', 'gallery', 'media', 'posts', 'repeater' ), true ) ? 'p' : 'label';
		printf(
			'<%1$s class="pc-label"%2$s>%3$s</%1$s>',
			$label_tag,
			'label' === $label_tag ? ' for="' . esc_attr( $id ) . '"' : ' id="' . esc_attr( $id ) . '-label"',
			esc_html( $f['label'] ?? $f['name'] )
		);
		if ( ! empty( $f['description'] ) ) {
			printf( '<p class="description">%s</p>', esc_html( $f['description'] ) );
		}

		switch ( $f['type'] ) {
			case 'repeater':
				self::render_repeater( $f, $value, $id );
				break;
			case 'gallery':
				self::render_gallery( $f, $value, $id );
				break;
			case 'media':
				self::render_media( $f, $value, $id );
				break;
			case 'posts':
				self::render_posts( $f, $value, $id );
				break;
			case 'checkboxes':
				$checked = programon_checkboxes_checked( $value );
				printf( '<fieldset aria-labelledby="%s-label">', esc_attr( $id ) );
				foreach ( self::options( $f ) as $opt => $label ) {
					printf(
						'<label class="pc-check"><input type="checkbox" name="%s" value="%s"%s> %s</label>',
						esc_attr( self::input_name( $f['name'], '[]' ) ),
						esc_attr( (string) $opt ),
						checked( in_array( (string) $opt, $checked, true ), true, false ),
						esc_html( $label )
					);
				}
				echo '</fieldset>';
				break;
			case 'wysiwyg':
				wp_editor( is_string( $value ) ? $value : '', $id, array(
					'textarea_name' => self::input_name( $f['name'] ),
					'textarea_rows' => 8,
					'media_buttons' => false,
				) );
				break;
			default:
				self::render_scalar( $f, $value, $id, self::input_name( $f['name'] ) );
		}
		echo '</div>';
	}

	/** text / number / textarea / select (también usados como subcampos del repeater). */
	private static function render_scalar( array $f, $value, string $id, string $name ): void {
		$value = is_scalar( $value ) ? (string) $value : '';
		switch ( $f['type'] ) {
			case 'textarea':
				printf( '<textarea class="widefat" rows="3" id="%s" name="%s"%s>%s</textarea>', esc_attr( $id ), esc_attr( $name ), isset( $f['placeholder'] ) && '' !== $f['placeholder'] ? ' placeholder="' . esc_attr( (string) $f['placeholder'] ) . '"' : '', esc_textarea( $value ) );
				break;
			case 'wysiwyg': // dentro de repeater: textarea que el JS convierte en editor.
				printf( '<textarea class="widefat pc-wysiwyg" rows="6" id="%s" name="%s">%s</textarea>', esc_attr( $id ), esc_attr( $name ), esc_textarea( $value ) );
				break;
			case 'color':
				// Selector de WordPress (iris) con "Borrar": vacío es un valor válido. Se muestra con #;
				// se guarda en el formato configurado (Jet: sin #).
				$hex = programon_color_normalize( $value );
				printf(
					'<input type="text" class="pc-color" id="%s" name="%s" value="%s"%s>',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( $hex ? '#' . $hex : '' ),
					isset( $f['palette'] ) ? ' data-palette="' . esc_attr( wp_json_encode( array_values( (array) $f['palette'] ) ) ) . '"' : ''
				);
				break;
			case 'select':
				printf( '<select id="%s" name="%s"><option value="">%s</option>', esc_attr( $id ), esc_attr( $name ), esc_html( $f['empty_label'] ?? '—' ) );
				foreach ( self::options( $f ) as $opt => $label ) {
					printf( '<option value="%s"%s>%s</option>', esc_attr( (string) $opt ), selected( $value, (string) $opt, false ), esc_html( $label ) );
				}
				echo '</select>';
				break;
			default:
				$attrs = 'number' === $f['type'] ? ' step="any"' : '';
				foreach ( array( 'min', 'max', 'maxlength', 'placeholder' ) as $attr ) {
					if ( isset( $f[ $attr ] ) && '' !== $f[ $attr ] ) {
						$attrs .= sprintf( ' %s="%s"', $attr, esc_attr( (string) $f[ $attr ] ) );
					}
				}
				printf(
					'<input class="%s" type="%s" id="%s" name="%s" value="%s"%s>',
					isset( $f['maxlength'] ) && $f['maxlength'] < 20 ? 'small-text pc-short' : ( 'number' === $f['type'] ? 'small-text' : 'widefat' ),
					'number' === $f['type'] ? 'number' : 'text',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( $value ),
					$attrs
				);
		}
	}

	private static function render_gallery( array $f, $value, string $id ): void {
		$ids = programon_gallery_ids( $value );
		printf( '<div class="pc-gallery" role="group" aria-labelledby="%s-label">', esc_attr( $id ) );
		printf( '<input type="hidden" class="pc-gallery__value" name="%s" value="%s">', esc_attr( self::input_name( $f['name'] ) ), esc_attr( implode( ',', $ids ) ) );
		echo '<ul class="pc-gallery__list">';
		foreach ( $ids as $img ) {
			self::gallery_item( $img );
		}
		echo '</ul>';
		printf( '<button type="button" class="button pc-gallery__add">%s</button>', esc_html__( 'Agregar imágenes', 'programon-content' ) );
		echo '</div>';
	}

	/** Imagen única: mismo UI que la galería, con una sola imagen que se reemplaza. */
	private static function render_media( array $f, $value, string $id ): void {
		$img = programon_media_id( $value );
		$library = $f['library'] ?? 'image';
		// Calidad (opcional): `min_width` en px y `orientation` (landscape | square). Avisa, no bloquea.
		$min    = (int) ( $f['min_width'] ?? 0 );
		$orient = (string) ( $f['orientation'] ?? '' );
		$checks = ( $min || $orient ) ? sprintf(
			' data-min-width="%d" data-orientation="%s" data-warn-small="%s" data-warn-orientation="%s"',
			$min,
			esc_attr( $orient ),
			/* translators: %1$s: ancho de la foto, %2$s: ancho mínimo (marcadores reemplazados en JS) */
			esc_attr__( 'Esta foto mide {w} px de ancho y para este lugar se recomiendan {min} px: puede verse pixelada.', 'programon-content' ),
			esc_attr( 'square' === $orient ? __( 'Esta foto no es cuadrada: se va a recortar.', 'programon-content' ) : __( 'Esta foto es vertical y este lugar es horizontal: se va a recortar.', 'programon-content' ) )
		) : '';
		printf( '<div class="pc-gallery pc-media" role="group" aria-labelledby="%s-label" data-single="1" data-library="%s"%s>', esc_attr( $id ), esc_attr( $library ), $checks ); // phpcs:ignore WordPress.Security.EscapeOutput -- atributos escapados arriba
		printf( '<input type="hidden" class="pc-gallery__value" name="%s" value="%s">', esc_attr( self::input_name( $f['name'] ) ), $img ? (int) $img : '' );
		echo '<ul class="pc-gallery__list">';
		if ( $img ) {
			self::gallery_item( $img, 'medium' ); // sin recorte: logos y banners se ven completos
		}
		echo '</ul>';
		printf( '<button type="button" class="button pc-gallery__add">%s</button>', esc_html( 'video' === $library ? __( 'Elegir video', 'programon-content' ) : __( 'Elegir imagen', 'programon-content' ) ) );
		echo '</div>';
		if ( $min || $orient ) {
			$rec = array_filter( array(
				'landscape' === $orient ? __( 'horizontal', 'programon-content' ) : ( 'square' === $orient ? __( 'cuadrada', 'programon-content' ) : '' ),
				/* translators: %d: ancho mínimo en px */
				$min ? sprintf( __( 'al menos %d px de ancho', 'programon-content' ), $min ) : '',
			) );
			/* translators: %s: recomendación (p.ej. "horizontal, al menos 1600 px de ancho") */
			printf( '<p class="description pc-media__rec">%s</p>', esc_html( sprintf( __( 'Recomendado: %s. JPG o WebP.', 'programon-content' ), implode( ', ', $rec ) ) ) );
			$warning = $img ? self::media_warning( $img, $min, $orient ) : '';
			printf( '<p class="pc-media__warning" role="status"%s>%s</p>', '' === $warning ? ' hidden' : '', esc_html( $warning ) );
		}
		// Secciones de página: sin imagen elegida, la que se muestra hoy (referencia, no queda guardada).
		if ( ! $img && ! empty( $f['current'] ) && wp_attachment_is_image( (int) $f['current'] ) ) {
			printf( '<p class="description pc-current">%s</p>', esc_html__( 'Sin imagen elegida: se mantiene la actual.', 'programon-content' ) );
			echo wp_get_attachment_image( (int) $f['current'], 'thumbnail', false, array( 'class' => 'pc-current__img', 'alt' => '' ) );
		}
	}

	/** Aviso de calidad de una imagen ya elegida ('' si está bien). Mismo criterio que admin.js al elegir. */
	public static function media_warning( int $img, int $min, string $orient ): string {
		$meta = wp_get_attachment_metadata( $img );
		$w    = (int) ( $meta['width'] ?? 0 );
		$h    = (int) ( $meta['height'] ?? 0 );
		if ( ! $w || ! $h ) {
			return '';
		}
		if ( $min && $w < $min ) {
			return strtr( __( 'Esta foto mide {w} px de ancho y para este lugar se recomiendan {min} px: puede verse pixelada.', 'programon-content' ), array( '{w}' => $w, '{min}' => $min ) );
		}
		if ( 'landscape' === $orient && $w < $h ) {
			return __( 'Esta foto es vertical y este lugar es horizontal: se va a recortar.', 'programon-content' );
		}
		if ( 'square' === $orient && abs( $w / $h - 1 ) > 0.15 ) {
			return __( 'Esta foto no es cuadrada: se va a recortar.', 'programon-content' );
		}
		return '';
	}

	/** Relación con otros posts (orden manual): lista ordenable + buscador con datalist. */
	private static function render_posts( array $f, $value, string $id ): void {
		$ids   = array_filter( array_map( 'intval', is_array( $value ) ? $value : array() ) );
		$types = (array) ( $f['post_type'] ?? 'post' );
		printf( '<div class="pc-posts" role="group" aria-labelledby="%s-label" data-name="%s">', esc_attr( $id ), esc_attr( self::input_name( $f['name'], '[]' ) ) );
		echo '<ol class="pc-posts__list">';
		foreach ( $ids as $post_id ) {
			self::posts_item( $f, $post_id );
		}
		echo '</ol>';
		$list_id = $id . '-options';
		printf(
			'<div class="pc-posts__add"><label class="screen-reader-text" for="%1$s-search">%2$s</label><input type="search" class="regular-text" id="%1$s-search" list="%3$s" placeholder="%2$s" autocomplete="off"> <button type="button" class="button">%4$s</button></div>',
			esc_attr( $id ),
			esc_attr__( 'Buscar por nombre…', 'programon-content' ),
			esc_attr( $list_id ),
			esc_html__( 'Agregar', 'programon-content' )
		);
		printf( '<datalist id="%s">', esc_attr( $list_id ) );
		$options = get_posts( array( 'post_type' => $types, 'post_status' => array( 'publish', 'private', 'draft', 'pending', 'future' ), 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC', 'suppress_filters' => false ) );
		foreach ( $options as $p ) {
			printf( '<option value="%s"></option>', esc_attr( self::posts_label( $p ) ) );
		}
		echo '</datalist></div>';
	}

	private static function posts_label( WP_Post $p ): string {
		$status = 'publish' === $p->post_status ? '' : ' · ' . ( get_post_status_object( $p->post_status )->label ?? $p->post_status );
		return sprintf( '%s (#%d)%s', wp_strip_all_tags( get_the_title( $p ) ), $p->ID, $status );
	}

	private static function posts_item( array $f, int $post_id ): void {
		$p = get_post( $post_id );
		printf(
			'<li class="pc-posts__item" data-id="%1$d"><input type="hidden" name="%2$s" value="%1$d"><span class="pc-posts__title">%3$s</span><button type="button" class="button-link pc-posts__remove" aria-label="%4$s">%5$s</button></li>',
			$post_id,
			esc_attr( self::input_name( $f['name'], '[]' ) ),
			esc_html( $p ? self::posts_label( $p ) : sprintf( '#%d (no existe)', $post_id ) ),
			/* translators: %s: título */
			esc_attr( sprintf( __( 'Quitar %s', 'programon-content' ), $p ? get_the_title( $p ) : '#' . $post_id ) ),
			esc_html__( 'Quitar', 'programon-content' )
		);
	}

	private static function gallery_item( int $img, string $size = 'thumbnail' ): void {
		$preview = wp_attachment_is_image( $img )
			? wp_get_attachment_image( $img, $size )
			: '<span class="pc-gallery__file">' . esc_html( wp_basename( (string) get_attached_file( $img ) ) ) . '</span>';
		printf(
			'<li class="pc-gallery__item" data-id="%d">%s<button type="button" class="pc-gallery__remove" aria-label="%s">&times;</button></li>',
			$img,
			$preview,
			esc_attr__( 'Quitar imagen', 'programon-content' )
		);
	}

	private static function render_repeater( array $f, $value, string $id ): void {
		$rows = is_array( $value ) ? $value : array();
		printf( '<div class="pc-repeater" role="group" aria-labelledby="%s-label" data-name="%s">', esc_attr( $id ), esc_attr( $f['name'] ) );
		echo '<ol class="pc-repeater__rows">';
		$i = 0;
		foreach ( $rows as $key => $row ) {
			if ( is_array( $row ) ) {
				self::repeater_row( $f, (string) $key, $row, ++$i );
			}
		}
		echo '</ol>';
		echo '<template class="pc-repeater__template">';
		self::repeater_row( $f, '__ROW__', array(), 0 );
		echo '</template>';
		printf( '<button type="button" class="button pc-repeater__add">%s</button>', esc_html__( 'Agregar fila', 'programon-content' ) );
		echo '</div>';
	}

	private static function repeater_row( array $f, string $key, array $row, int $n ): void {
		echo '<li class="pc-row">';
		echo '<div class="pc-row__bar">';
		printf( '<span class="pc-row__title">%s <span class="pc-row__n">%s</span></span>', esc_html__( 'Fila', 'programon-content' ), $n ? (int) $n : '' );
		printf( '<button type="button" class="button-link pc-row__up">%s</button>', esc_html__( 'Subir', 'programon-content' ) );
		printf( '<button type="button" class="button-link pc-row__down">%s</button>', esc_html__( 'Bajar', 'programon-content' ) );
		printf( '<button type="button" class="button-link pc-row__remove">%s</button>', esc_html__( 'Quitar', 'programon-content' ) );
		echo '</div>';
		foreach ( (array) ( $f['fields'] ?? array() ) as $sub ) {
			$sub_id = 'pc-' . sanitize_html_class( $f['name'] . '-' . $key . '-' . $sub['name'] );
			echo '<div class="pc-subfield">';
			printf( '<label class="pc-label" for="%s">%s</label>', esc_attr( $sub_id ), esc_html( $sub['label'] ?? $sub['name'] ) );
			self::render_scalar( $sub, $row[ $sub['name'] ] ?? '', $sub_id, self::input_name( $f['name'], '[' . $key . '][' . $sub['name'] . ']' ) );
			echo '</div>';
		}
		echo '</li>';
	}

	/* ---------- Guardado ---------- */

	public static function save( int $post_id, WP_Post $post ): void {
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		$fields = self::fields_for( $post->post_type );
		$page   = Programon_Content_Config::page( $post );
		if ( $page ) {
			$fields = array_merge( $fields, Programon_Content_Config::page_fields( $page ) );
		}
		if ( ! $fields || ! isset( $_POST[ self::NONCE ] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE ] ) ), 'programon_save_' . $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		self::save_fields(
			$fields,
			static fn( $key ) => get_post_meta( $post_id, $key, true ),
			static fn( $key, $value ) => update_post_meta( $post_id, $key, $value ),
			static fn( $key ) => delete_post_meta( $post_id, $key )
		);
	}

	/** Guardado común (posts y términos) a partir de $_POST, con lectura/escritura inyectadas. */
	public static function save_fields( array $fields, callable $get, callable $update, callable $delete ): void {
		$present = (array) ( $_POST['programon_present'] ?? array() ); // phpcs:ignore WordPress.Security.NonceVerification -- verificado por el llamador.
		$input   = wp_unslash( (array) ( $_POST['programon'] ?? array() ) ); // phpcs:ignore WordPress.Security -- se sanitiza por tipo abajo.

		foreach ( $fields as $f ) {
			if ( empty( $present[ $f['name'] ] ) ) {
				continue;
			}
			$current = $get( $f['name'] );
			$value   = self::sanitize_field( $f, $input[ $f['name'] ] ?? null, $current );
			if ( '' === $value || array() === $value || null === $value ) {
				// Vacío que ya estaba vacío: no tocar (Jet a veces guardaba '' en vez de borrar).
				if ( '' !== $current && array() !== $current ) {
					$delete( $f['name'] );
				}
			} else {
				$update( $f['name'], $value );
			}
		}
	}

	private static function sanitize_field( array $f, $raw, $current ) {
		switch ( $f['type'] ) {
			case 'repeater':
				$rows  = array();
				$prev  = is_array( $current ) ? $current : array();
				foreach ( (array) $raw as $key => $row ) {
					if ( ! is_array( $row ) ) {
						continue;
					}
					$old   = is_array( $prev[ $key ] ?? null ) ? $prev[ $key ] : array(); // misma fila (clave item-N original)
					$clean = array();
					foreach ( (array) ( $f['fields'] ?? array() ) as $sub ) {
						$value = self::sanitize_scalar( $sub, $row[ $sub['name'] ] ?? '' );
						$orig  = $old[ $sub['name'] ] ?? null;
						$clean[ $sub['name'] ] = is_string( $orig ) && programon_equivalent( $value, $orig ) ? $orig : $value;
					}
					if ( implode( '', $clean ) !== '' ) {
						$rows[ 'item-' . count( $rows ) ] = $clean;
					}
				}
				// Mismas filas que las guardadas salvo filas vacías (Jet a veces guardaba una fila vacía):
				// conservar el valor original.
				$prev_rows = array();
				foreach ( $prev as $row ) {
					if ( is_array( $row ) && implode( '', array_map( 'strval', array_filter( $row, 'is_scalar' ) ) ) !== '' ) {
						$prev_rows[ 'item-' . count( $prev_rows ) ] = $row;
					}
				}
				return $rows === $prev_rows && $prev ? $current : $rows;

			case 'gallery':
				$ids = wp_parse_id_list( (string) $raw );
				// Mismas imágenes en el mismo orden → conservar el valor original (URLs/protocolo tal cual).
				if ( $current && programon_gallery_ids( $current ) === $ids ) {
					return $current;
				}
				return programon_gallery_store( $ids, $f['format'] ?? 'both' );

			case 'media':
				$img = (int) $raw;
				if ( $current && programon_media_id( $current ) === $img ) {
					return $current;
				}
				return programon_media_store( $img, $f['format'] ?? 'id', $f['library'] ?? 'image' );

			case 'posts':
				// Formato Jet: array de IDs como string, en el orden elegido. Se conservan IDs que ya no
				// existen solo si ya estaban (no perder datos por una baja temporal).
				$prev = array_map( 'strval', is_array( $current ) ? $current : array() );
				$ids  = array();
				foreach ( (array) $raw as $post_id ) {
					$post_id = (string) absint( $post_id );
					if ( '0' !== $post_id && ! in_array( $post_id, $ids, true ) && ( in_array( $post_id, $prev, true ) || in_array( get_post_type( (int) $post_id ), (array) ( $f['post_type'] ?? 'post' ), true ) ) ) {
						$ids[] = $post_id;
					}
				}
				return $ids === $prev ? $current : $ids;

			case 'checkboxes':
				$checked = array_map( 'strval', (array) $raw );
				// Conserva opciones guardadas que ya no están en la config (no perder datos).
				$map = is_array( $current ) ? $current : array();
				foreach ( array_keys( self::options( $f ) ) as $opt ) {
					$on = in_array( (string) $opt, $checked, true );
					// Opciones nunca guardadas y sin marcar no se agregan (Jet no siempre las guardaba).
					if ( $on || array_key_exists( $opt, $map ) ) {
						$map[ $opt ] = $on ? 'true' : 'false';
					}
				}
				// Todo desmarcado: Jet guarda todas las opciones en "false"; si el campo existía se conserva así.
				return $map;

			case 'color':
				$value = self::sanitize_scalar( $f, $raw );
				if ( '' === $value && '' !== trim( (string) $raw ) ) {
					return $current; // valor inválido: no se pisa lo guardado
				}
				return is_string( $current ) && programon_color_normalize( $current ) === programon_color_normalize( $value ) && '' !== $value ? $current : $value;

			default:
				$value = self::sanitize_scalar( $f, $raw );
				// Equivalente salvo normalizaciones del editor → conservar el original.
				return is_string( $current ) && programon_equivalent( $value, $current ) ? $current : $value;
		}
	}

	private static function sanitize_scalar( array $f, $raw ): string {
		// Los formularios envían saltos de línea como \r\n; Jet los guardaba como \n.
		$raw = str_replace( "\r\n", "\n", is_scalar( $raw ) ? (string) $raw : '' );
		switch ( $f['type'] ) {
			case 'wysiwyg':
				// TinyMCE (wpautop) quita los <p> al enviar; Jet los guardaba: se restituyen.
				$raw = '' === trim( $raw ) ? '' : wpautop( $raw );
				return current_user_can( 'unfiltered_html' ) ? $raw : wp_kses_post( $raw );
			case 'textarea':
				return wp_kses( $raw, self::inline_html() );
			case 'number':
				return is_numeric( $raw ) ? $raw : '';
			case 'select':
				return array_key_exists( $raw, self::options( $f ) ) ? $raw : '';
			case 'color':
				$hex = programon_color_normalize( $raw );
				return $hex && ! empty( $f['hash'] ) ? '#' . $hex : $hex;
			default:
				return wp_kses( $raw, self::inline_html() );
		}
	}

	private static function inline_html(): array {
		return array(
			// `style` se conserva (datos heredados de Jet lo traen; kses igual filtra las propiedades CSS).
			'i'      => array( 'class' => true, 'aria-hidden' => true, 'style' => true ),
			'span'   => array( 'class' => true, 'style' => true ),
			'strong' => array( 'style' => true ),
			'b'      => array(),
			'em'     => array(),
			'br'     => array(),
			'a'      => array( 'href' => true, 'target' => true, 'rel' => true, 'style' => true ),
		);
	}
}
