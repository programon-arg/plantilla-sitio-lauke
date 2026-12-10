<?php
/**
 * Registro de consultas en el admin (CPT privado `lauke_consulta`, menú "Consultas"). Reemplaza a
 * "Elementor › Envíos" (decisión 2026-10-07): si el email no llega, la consulta no se pierde.
 * Solo lectura en el admin: no se crean ni editan a mano.
 */

defined( 'ABSPATH' ) || exit;

final class Lauke_Consultas_Submissions {

	const POST_TYPE = 'lauke_consulta';

	public static function register(): void {
		register_post_type( self::POST_TYPE, array(
			'labels'          => array(
				'name'               => __( 'Consultas', 'lauke-consultas' ),
				'singular_name'      => __( 'Consulta', 'lauke-consultas' ),
				'edit_item'          => __( 'Consulta', 'lauke-consultas' ),
				'search_items'       => __( 'Buscar consultas', 'lauke-consultas' ),
				'not_found'          => __( 'Todavía no hay consultas.', 'lauke-consultas' ),
				'not_found_in_trash' => __( 'No hay consultas en la papelera.', 'lauke-consultas' ),
			),
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => true,
			'menu_icon'       => 'dashicons-email-alt',
			'menu_position'   => 26,
			'supports'        => array( 'title' ),
			'capability_type' => 'post',
			'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
			'map_meta_cap'    => true,
			'show_in_rest'    => false,
		) );

		if ( is_admin() ) {
			add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', array( __CLASS__, 'columns' ) );
			add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
			add_action( 'add_meta_boxes_' . self::POST_TYPE, array( __CLASS__, 'meta_box' ) );
			add_filter( 'post_row_actions', array( __CLASS__, 'row_actions' ), 10, 2 );
		}
	}

	public static function create( string $form, string $subject, array $values, array $labels, string $page, string $origin ): int {
		$title = trim( $subject . ' — ' . ( $values['nombre'] ?? '' ), ' —' );
		$id    = wp_insert_post( array(
			'post_type'   => self::POST_TYPE,
			'post_status' => 'private',
			'post_title'  => $title,
		), true );
		if ( is_wp_error( $id ) ) {
			return 0;
		}
		update_post_meta( $id, '_lc_form', $form );
		update_post_meta( $id, '_lc_fields', array_map( null, array_values( array_intersect_key( $labels, $values ) ), array_values( $values ) ) );
		update_post_meta( $id, '_lc_email', strtolower( (string) ( $values['email'] ?? '' ) ) );
		update_post_meta( $id, '_lc_page', $page );
		update_post_meta( $id, '_lc_origin', $origin );
		return (int) $id;
	}

	/** ¿Ya hay un registro de ese formulario con ese email? (newsletter: sin duplicados). */
	public static function exists( string $form, string $email ): bool {
		if ( '' === $email ) {
			return false;
		}
		return (bool) get_posts( array(
			'post_type'   => 'lauke_consulta',
			'post_status' => 'any',
			'numberposts' => 1,
			'fields'      => 'ids',
			'meta_query'  => array( // phpcs:ignore WordPress.DB.SlowDBQuery
				array( 'key' => '_lc_form', 'value' => $form ),
				array( 'key' => '_lc_email', 'value' => strtolower( $email ) ),
			),
		) );
	}

	public static function mark_email( int $id, bool $sent ): void {
		if ( $id ) {
			update_post_meta( $id, '_lc_mail_sent', $sent ? 'yes' : 'no' );
		}
	}

	/* ------------------------------------------------------------------ admin */

	public static function columns( array $cols ): array {
		return array(
			'cb'        => $cols['cb'] ?? '',
			'title'     => __( 'Consulta', 'lauke-consultas' ),
			'lc_email'  => __( 'Email', 'lauke-consultas' ),
			'lc_page'   => __( 'Página', 'lauke-consultas' ),
			'lc_mail'   => __( 'Aviso por email', 'lauke-consultas' ),
			'date'      => $cols['date'] ?? __( 'Fecha', 'lauke-consultas' ),
		);
	}

	public static function column( string $col, int $id ): void {
		switch ( $col ) {
			case 'lc_email':
				$email = (string) get_post_meta( $id, '_lc_email', true );
				echo $email ? '<a href="' . esc_url( 'mailto:' . $email ) . '">' . esc_html( $email ) . '</a>' : '—';
				break;
			case 'lc_page':
				$page = (string) get_post_meta( $id, '_lc_page', true );
				echo esc_html( $page ? wp_parse_url( $page, PHP_URL_PATH ) : '—' );
				break;
			case 'lc_mail':
				$mail = get_post_meta( $id, '_lc_mail_sent', true );
				echo 'off' === $mail ? esc_html__( 'Sin aviso (newsletter)', 'lauke-consultas' ) : ( 'no' === $mail
					? '<strong style="color:#b42318">' . esc_html__( 'No se pudo enviar', 'lauke-consultas' ) . '</strong>'
					: esc_html__( 'Enviado', 'lauke-consultas' ) );
				break;
		}
	}

	public static function meta_box(): void {
		add_meta_box( 'lc-detalle', __( 'Detalle', 'lauke-consultas' ), array( __CLASS__, 'render_detail' ), self::POST_TYPE, 'normal', 'high' );
		remove_meta_box( 'submitdiv', self::POST_TYPE, 'side' );
		remove_meta_box( 'slugdiv', self::POST_TYPE, 'normal' );
	}

	public static function render_detail( WP_Post $post ): void {
		echo '<table class="widefat striped"><tbody>';
		foreach ( (array) get_post_meta( $post->ID, '_lc_fields', true ) as $row ) {
			printf( '<tr><th style="width:220px">%s</th><td>%s</td></tr>', esc_html( (string) ( $row[0] ?? '' ) ), nl2br( esc_html( '' === (string) ( $row[1] ?? '' ) ? '—' : (string) $row[1] ) ) );
		}
		$page = (string) get_post_meta( $post->ID, '_lc_page', true );
		printf( '<tr><th>%s</th><td>%s</td></tr>', esc_html__( 'Enviada desde', 'lauke-consultas' ), $page ? '<a href="' . esc_url( $page ) . '">' . esc_html( $page ) . '</a>' : '—' );
		$origin = (string) get_post_meta( $post->ID, '_lc_origin', true );
		if ( $origin ) {
			printf( '<tr><th>%s</th><td>%s</td></tr>', esc_html__( 'Origen', 'lauke-consultas' ), esc_html( $origin ) );
		}
		printf( '<tr><th>%s</th><td>%s</td></tr>', esc_html__( 'Fecha', 'lauke-consultas' ), esc_html( get_the_date( 'j F Y, H:i', $post ) ) );
		echo '</tbody></table>';
		$email = (string) get_post_meta( $post->ID, '_lc_email', true );
		if ( $email ) {
			printf( '<p><a class="button button-primary" href="%s">%s</a></p>', esc_url( 'mailto:' . $email ), esc_html__( 'Responder por email', 'lauke-consultas' ) );
		}
	}

	/** Sin "Edición rápida" (no hay nada editable). */
	public static function row_actions( array $actions, WP_Post $post ): array {
		if ( self::POST_TYPE === $post->post_type ) {
			unset( $actions['inline hide-if-no-js'] );
		}
		return $actions;
	}
}
