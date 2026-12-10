<?php
/**
 * Formularios de consulta: definición, vista para el theme y procesamiento del envío.
 *
 * Flujo (sin JS, patrón POST → redirect → GET):
 * 1. El theme pide `lauke_consultas_form( 'contacto' )` y dibuja los campos.
 * 2. El envío va a admin-post.php (`action=lauke_consulta`): antispam, validación, registro, email.
 * 3. Vuelve a la página de origen con `?consulta=enviada` o `?consulta=error&ct={token}` (los valores y
 *    errores viajan en un transient de 10 minutos, no en la URL) y el ancla del formulario.
 *
 * Antispam sin captcha: campo trampa oculto (descarte silencioso), tiempo mínimo de llenado (marca firmada con
 * HMAC; si no se cumple se pide reenviar, por quien usa autocompletar) y límite de envíos por IP. Sin nonce a propósito: son formularios para visitantes sin sesión y un nonce vencido en una
 * página cacheada rompería el envío; no hay acción sensible que proteger (CSRF).
 */

defined( 'ABSPATH' ) || exit;

final class Lauke_Consultas_Forms {

	const ACTION    = 'lauke_consulta';
	const HONEYPOT  = 'lc_website';
	const MIN_SECS  = 3;
	const RATE_MAX  = 5;   // envíos por IP…
	const RATE_WIN  = 600; // …cada 10 minutos

	/** Definición de los formularios. Filtro: `lauke_consultas_forms`. */
	public static function definitions(): array {
		// Destino del sitio (site-config.php del theme); sin el theme, el nombre del sitio.
		$dest = function_exists( 'lauke_destino' ) ? lauke_destino() : get_bloginfo( 'name' );
		$defs = array(
			// Figma "Contacto" + prototipo (opciones del tema). Mismos campos que el formulario de Elementor
			// (#22375) más "¿Sobre qué querés conversar?".
			'contacto'  => array(
				'subject' => __( 'Nueva consulta desde Contacto', 'lauke-consultas' ),
				'submit'  => __( 'Enviar mensaje', 'lauke-consultas' ),
				'success' => __( '¡Gracias! Recibimos tu mensaje y te respondemos a la brevedad.', 'lauke-consultas' ),
				'fields'  => array(
					'nombre'   => array( 'label' => __( 'Nombre y apellido', 'lauke-consultas' ), 'type' => 'text', 'required' => true, 'autocomplete' => 'name', 'max' => 120 ),
					'email'    => array( 'label' => __( 'Correo electrónico', 'lauke-consultas' ), 'type' => 'email', 'required' => true, 'autocomplete' => 'email' ),
					'telefono' => array( 'label' => __( 'Teléfono', 'lauke-consultas' ), 'type' => 'tel', 'required' => true, 'autocomplete' => 'tel', 'placeholder' => __( 'Ej: +54 9 2615 886994', 'lauke-consultas' ), 'max' => 40 ),
					'tema'     => array(
						'label'    => __( '¿Sobre qué querés conversar?', 'lauke-consultas' ),
						'type'     => 'select',
						'required' => true,
						'empty'    => __( 'Elegí una opción', 'lauke-consultas' ),
						'options'  => array(
							__( 'Tours y experiencias', 'lauke-consultas' ),
							__( 'Traslados privados', 'lauke-consultas' ),
							__( 'Paquetes y viaje a medida', 'lauke-consultas' ),
							__( 'Hoteles', 'lauke-consultas' ),
							__( 'Otra consulta', 'lauke-consultas' ),
						),
					),
					'mensaje'  => array( 'label' => __( 'Mensaje', 'lauke-consultas' ), 'type' => 'textarea', 'required' => true, 'placeholder' => __( 'Fechas, cantidad de personas y cualquier detalle que quieras contarnos', 'lauke-consultas' ), 'max' => 5000, 'wide' => true ),
				),
			),
			// Figma "Hoteles": "Encontrá tu alojamiento ideal".
			'alojamiento' => array(
				'subject' => __( 'Consulta de alojamiento', 'lauke-consultas' ),
				'submit'  => __( 'Enviar consulta', 'lauke-consultas' ),
				'success' => __( '¡Gracias! Recibimos tu consulta y te escribimos con opciones de alojamiento.', 'lauke-consultas' ),
				'fields'  => array(
					'nombre'   => array( 'label' => __( 'Nombre y apellido', 'lauke-consultas' ), 'type' => 'text', 'required' => true, 'autocomplete' => 'name', 'max' => 120, 'wide' => true ),
					'email'    => array( 'label' => __( 'Email', 'lauke-consultas' ), 'type' => 'email', 'required' => true, 'autocomplete' => 'email', 'wide' => true ),
					'fecha'    => array( 'label' => __( 'Fecha estimada', 'lauke-consultas' ), 'type' => 'date', 'required' => false, 'min_today' => true ),
					'personas' => array( 'label' => __( 'Personas', 'lauke-consultas' ), 'type' => 'number', 'required' => true, 'min' => 1, 'max_n' => 50, 'default' => '2' ),
					'mensaje'  => array( 'label' => __( '¿Qué te gustaría hacer?', 'lauke-consultas' ), 'type' => 'textarea', 'required' => true, 'max' => 5000, 'wide' => true ),
				),
			),
			// Figma Home y Blog: "Sumate a nuestra Newsletter". Proveedor a definir (Mailchimp u otro): mientras tanto las
			// suscripciones quedan en Consultas, sin email al equipo (`notify` false) y sin duplicados por email. Para
			// conectarlo: hook `lauke_consultas_submitted` (form `newsletter`).
			'newsletter' => array(
				'subject' => __( 'Suscripción a la newsletter', 'lauke-consultas' ),
				'submit'  => __( 'Enviar', 'lauke-consultas' ),
				'success' => __( '¡Listo! Te sumamos a la newsletter.', 'lauke-consultas' ),
				'notify'  => false,
				'unique'  => 'email',
				'fields'  => array(
					'email' => array( 'label' => __( 'Tu correo electrónico', 'lauke-consultas' ), 'type' => 'email', 'required' => true, 'autocomplete' => 'email', 'placeholder' => __( 'Tu correo electrónico', 'lauke-consultas' ) ),
				),
			),
			// Figma "Paquetes 01": "Armá tu viaje a medida" (mismos campos que alojamiento; asunto propio para el equipo).
			'viaje'     => array(
				'subject' => __( 'Consulta de viaje a medida', 'lauke-consultas' ),
				'submit'  => __( 'Enviar consulta', 'lauke-consultas' ),
				'success' => __( '¡Gracias! Recibimos tu consulta y te escribimos con una propuesta para tu viaje.', 'lauke-consultas' ),
				'fields'  => array(
					'nombre'   => array( 'label' => __( 'Nombre y apellido', 'lauke-consultas' ), 'type' => 'text', 'required' => true, 'autocomplete' => 'name', 'max' => 120, 'wide' => true ),
					'email'    => array( 'label' => __( 'Email', 'lauke-consultas' ), 'type' => 'email', 'required' => true, 'autocomplete' => 'email', 'wide' => true ),
					// WhatsApp con selector de país: el contacto principal con el pasajero es por WhatsApp (revisión cliente #1, P1).
					'telefono' => array( 'label' => __( 'WhatsApp', 'lauke-consultas' ), 'type' => 'tel', 'required' => true, 'autocomplete' => 'tel', 'placeholder' => __( 'Ej: +54 9 2615 886994', 'lauke-consultas' ), 'max' => 40, 'wide' => true ),
					// Rango de fechas, adultos/niños y preferencia de contacto (revisión cliente #1, P1, 2026-10-26).
					'llegada'  => array( 'label' => sprintf( /* translators: %s: destino */ __( 'Llegada a %s', 'lauke-consultas' ), $dest ), 'type' => 'date', 'required' => false, 'min_today' => true ),
					'salida'   => array( 'label' => sprintf( /* translators: %s: destino */ __( 'Salida de %s', 'lauke-consultas' ), $dest ), 'type' => 'date', 'required' => false, 'min_today' => true, 'after' => 'llegada', 'after_error' => __( 'Revisá las fechas: la salida no puede ser anterior a la llegada.', 'lauke-consultas' ) ),
					'adultos'  => array( 'label' => __( 'Adultos', 'lauke-consultas' ), 'type' => 'number', 'required' => true, 'min' => 1, 'max_n' => 50, 'default' => '2' ),
					'ninos'    => array( 'label' => __( 'Niños (hasta 17 años)', 'lauke-consultas' ), 'type' => 'number', 'required' => false, 'min' => 0, 'max_n' => 30, 'default' => '0' ),
					'contacto' => array( 'label' => __( '¿Cómo preferís que te contactemos?', 'lauke-consultas' ), 'type' => 'radio', 'required' => true, 'options' => array( 'WhatsApp', 'Email' ), 'default' => 'WhatsApp', 'wide' => true ),
					'mensaje'  => array( 'label' => __( '¿Qué te gustaría hacer?', 'lauke-consultas' ), 'type' => 'textarea', 'required' => true, 'max' => 5000, 'wide' => true ),
				),
			),
			// Figma "Traslados Privados": "Contanos tu recorrido". Figma no pide datos de contacto: se agregan nombre,
			// email y teléfono (sin ellos no hay a quién responder; ⚠ a validar en la revisión de diseño).
			'traslado'  => array(
				'subject' => __( 'Cotización de traslado', 'lauke-consultas' ),
				'submit'  => __( 'Solicitar cotización', 'lauke-consultas' ),
				'success' => __( '¡Gracias! Recibimos tu recorrido y te enviamos la cotización a la brevedad.', 'lauke-consultas' ),
				'fields'  => array(
					'origen'    => array( 'label' => __( 'Origen', 'lauke-consultas' ), 'type' => 'text', 'required' => true, 'placeholder' => sprintf( /* translators: %s: destino */ __( 'Aeropuerto de %s', 'lauke-consultas' ), $dest ), 'max' => 160 ),
					'destino'   => array( 'label' => __( 'Destino', 'lauke-consultas' ), 'type' => 'text', 'required' => true, 'placeholder' => __( 'Hotel, bodega o ciudad', 'lauke-consultas' ), 'max' => 160 ),
					'fecha'     => array( 'label' => __( 'Fecha', 'lauke-consultas' ), 'type' => 'date', 'required' => true, 'min_today' => true, 'third' => true ),
					'horario'   => array( 'label' => __( 'Horario', 'lauke-consultas' ), 'type' => 'time', 'required' => false, 'third' => true ),
					'pasajeros' => array( 'label' => __( 'Pasajeros', 'lauke-consultas' ), 'type' => 'number', 'required' => true, 'min' => 1, 'max_n' => 19, 'default' => '2', 'third' => true ),
					'nombre'    => array( 'label' => __( 'Nombre y apellido', 'lauke-consultas' ), 'type' => 'text', 'required' => true, 'autocomplete' => 'name', 'max' => 120 ),
					'email'     => array( 'label' => __( 'Correo electrónico', 'lauke-consultas' ), 'type' => 'email', 'required' => true, 'autocomplete' => 'email' ),
					'telefono'  => array( 'label' => __( 'Teléfono', 'lauke-consultas' ), 'type' => 'tel', 'required' => true, 'autocomplete' => 'tel', 'placeholder' => __( 'Ej: +54 9 2615 886994', 'lauke-consultas' ), 'max' => 40 ),
					'mensaje'   => array( 'label' => __( '¿Necesitás algo más?', 'lauke-consultas' ), 'type' => 'textarea', 'required' => false, 'placeholder' => __( 'Equipaje especial, silla infantil, paradas o cualquier detalle importante', 'lauke-consultas' ), 'max' => 3000, 'wide' => true ),
				),
			),
		);
		return (array) apply_filters( 'lauke_consultas_forms', $defs );
	}

	/**
	 * Formulario listo para dibujar. $context: 'origen' (se guarda con el envío) y 'defaults' (valores iniciales por
	 * campo, p. ej. el destino del recorrido elegido).
	 */
	public static function view( string $id, array $context = array() ): ?array {
		$defs = self::definitions();
		if ( ! isset( $defs[ $id ] ) ) {
			return null;
		}
		$def = $defs[ $id ];

		// Estado que dejó el último envío de este formulario (solo si el token es de este formulario).
		// phpcs:disable WordPress.Security.NonceVerification -- solo lectura del resultado
		$status = isset( $_GET['consulta'] ) ? sanitize_key( wp_unslash( $_GET['consulta'] ) ) : '';
		$token  = isset( $_GET['ct'] ) ? sanitize_key( wp_unslash( $_GET['ct'] ) ) : '';
		$which  = isset( $_GET['cf'] ) ? sanitize_key( wp_unslash( $_GET['cf'] ) ) : '';
		// phpcs:enable
		$flash = ( 'error' === $status && $token && $which === $id ) ? get_transient( 'lauke_consulta_' . $token ) : false;
		$flash = is_array( $flash ) && ( $flash['form'] ?? '' ) === $id ? $flash : array( 'values' => array(), 'errors' => array() );

		$fields = array();
		foreach ( $def['fields'] as $name => $f ) {
			$value = $flash['values'][ $name ] ?? (string) ( $context['defaults'][ $name ] ?? $f['default'] ?? '' );
			$fields[] = array(
				'name'         => $name,
				'id'           => 'lc-' . $id . '-' . $name,
				'label'        => $f['label'],
				'type'         => $f['type'],
				'required'     => ! empty( $f['required'] ),
				'placeholder'  => $f['placeholder'] ?? '',
				'autocomplete' => $f['autocomplete'] ?? '',
				'options'      => $f['options'] ?? array(),
				'empty'        => $f['empty'] ?? '',
				'min'          => ! empty( $f['min_today'] ) ? wp_date( 'Y-m-d' ) : ( isset( $f['min'] ) ? (string) $f['min'] : '' ),
				'max'          => isset( $f['max_n'] ) ? (string) $f['max_n'] : '',
				'maxlength'    => isset( $f['max'] ) ? (int) $f['max'] : 0,
				'wide'         => ! empty( $f['wide'] ),
				'third'        => ! empty( $f['third'] ),
				'after'        => isset( $f['after'] ) ? 'lc-' . $id . '-' . $f['after'] : '',
				'value'        => (string) $value,
				'error'        => $flash['errors'][ $name ] ?? '',
			);
		}

		return array(
			'id'       => $id,
			'anchor'   => 'consulta-' . $id,
			'action'   => admin_url( 'admin-post.php' ),
			'hidden'   => array(
				'action'    => self::ACTION,
				'lc_form'   => $id,
				'lc_t'      => ! empty( $flash['stamp'] ) ? $flash['stamp'] : self::stamp(),
				'lc_origen' => (string) ( $context['origen'] ?? '' ),
				// Vuelta del envío aunque el navegador no mande Referer (se valida que sea del mismo sitio).
				'lc_volver' => remove_query_arg( array( 'consulta', 'ct', 'cf' ), ( is_ssl() ? 'https://' : 'http://' ) . sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ?? '' ) ) . sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ?? '/' ) ) ),
			),
			'honeypot' => self::HONEYPOT,
			'fields'   => $fields,
			'errors'   => array_values( array_filter( $flash['errors'] ) ),
			'general'  => $flash['errors']['_general'] ?? '',
			'sent'     => 'enviada' === $status && $which === $id,
			'success'  => $def['success'],
			'submit'   => $def['submit'],
		);
	}

	/** admin-post: procesa el envío y redirige. */
	public static function handle(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- ver nota de la clase (sin nonce a propósito)
		$id   = isset( $_POST['lc_form'] ) ? sanitize_key( wp_unslash( $_POST['lc_form'] ) ) : '';
		$defs = self::definitions();
		$back = self::return_url();
		if ( ! isset( $defs[ $id ] ) ) {
			wp_safe_redirect( $back );
			exit;
		}
		$def = $defs[ $id ];

		// Antispam: campo trampa lleno → se descarta en silencio con respuesta de éxito (solo lo completan bots).
		$trap  = isset( $_POST[ self::HONEYPOT ] ) ? trim( (string) wp_unslash( $_POST[ self::HONEYPOT ] ) ) : '';
		$stamp = isset( $_POST['lc_t'] ) ? (string) wp_unslash( $_POST['lc_t'] ) : '';
		if ( '' !== $trap ) {
			self::redirect( $back, $id, 'enviada' );
		}

		$values = array();
		$errors = array();
		foreach ( $def['fields'] as $name => $f ) {
			$raw = isset( $_POST[ $name ] ) ? (string) wp_unslash( $_POST[ $name ] ) : '';
			list( $value, $error ) = self::validate( $f, $raw );
			$values[ $name ] = $value;
			if ( $error ) {
				$errors[ $name ] = $error;
			}
		}
		// Fechas encadenadas ('after' => campo): no puede ser anterior a la otra (fechas Y-m-d: se comparan como texto).
		foreach ( $def['fields'] as $name => $f ) {
			$other = $f['after'] ?? '';
			if ( $other && empty( $errors[ $name ] ) && '' !== $values[ $name ] && '' !== ( $values[ $other ] ?? '' ) && $values[ $name ] < $values[ $other ] ) {
				$errors[ $name ] = $f['after_error'] ?? __( 'Revisá las fechas.', 'lauke-consultas' );
			}
		}
		// phpcs:enable

		// Marca inválida o envío "instantáneo" (< 3 s): puede ser un bot o alguien con autocompletar. No se descarta
		// en silencio: se pide reenviar, conservando lo escrito.
		if ( ! $errors && ! self::stamp_ok( $stamp ) ) {
			$errors['_general'] = __( 'No pudimos enviar la consulta. Esperá un instante y volvé a tocar el botón.', 'lauke-consultas' );
		}
		if ( ! $errors && ! self::rate_ok() ) {
			$errors['_general'] = __( 'Recibimos varias consultas seguidas desde tu conexión. Esperá unos minutos y volvé a intentar, o escribinos por WhatsApp.', 'lauke-consultas' );
		}
		if ( $errors ) {
			$token = strtolower( wp_generate_password( 16, false ) );
			// La marca de tiempo original viaja con el error: al corregir y reenviar no vuelve a contar desde cero.
			$keep = self::stamp_valid( $stamp ) ? $stamp : '';
			set_transient( 'lauke_consulta_' . $token, array( 'form' => $id, 'values' => $values, 'errors' => $errors, 'stamp' => $keep ), 10 * MINUTE_IN_SECONDS );
			self::redirect( $back, $id, 'error', $token );
		}

		$origin = isset( $_POST['lc_origen'] ) ? sanitize_text_field( wp_unslash( $_POST['lc_origen'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$page   = remove_query_arg( array( 'consulta', 'ct', 'cf' ), $back );
		$labels = wp_list_pluck( $def['fields'], 'label' );
		// Formularios sin duplicados (newsletter): si ya hay un registro con ese valor, se responde como enviado.
		if ( ! empty( $def['unique'] ) && Lauke_Consultas_Submissions::exists( $id, (string) ( $values[ $def['unique'] ] ?? '' ) ) ) {
			self::redirect( $back, $id, 'enviada' );
		}
		$post   = Lauke_Consultas_Submissions::create( $id, $def['subject'], $values, $labels, $page, $origin );
		$sent   = false;
		if ( $def['notify'] ?? true ) {
			$sent = self::send_email( $def, $values, $labels, $page, $origin );
			Lauke_Consultas_Submissions::mark_email( $post, $sent );
		} else {
			update_post_meta( $post, '_lc_mail_sent', 'off' );
		}

		/** Después de registrar una consulta válida (integraciones: CRM, etc.). */
		do_action( 'lauke_consultas_submitted', $id, $values, $post, $sent );

		self::redirect( $back, $id, 'enviada' );
	}

	/* ------------------------------------------------------------------ privados */

	/** @return array{0:string,1:string} valor saneado y error ('' si está bien). */
	private static function validate( array $f, string $raw ): array {
		$required = ! empty( $f['required'] );
		$raw      = trim( $raw );
		switch ( $f['type'] ) {
			case 'email':
				if ( '' === $raw ) {
					return array( '', $required ? __( 'Ingresá tu correo electrónico.', 'lauke-consultas' ) : '' );
				}
				// Se valida lo que escribió la persona: sanitize_email() quita sin avisar acentos y otros caracteres
				// (josé@… quedaría jos@…, una dirección equivocada a la que se respondería).
				$value = sanitize_email( $raw );
				return is_email( $value ) && $value === $raw ? array( $value, '' ) : array( self::plain( sanitize_text_field( $raw ) ), __( 'Revisá el correo electrónico: parece incompleto o tiene caracteres que no van (acentos, ñ, espacios).', 'lauke-consultas' ) );
			case 'tel':
				$value = self::plain( sanitize_text_field( $raw ) );
				if ( '' === $value ) {
					return array( '', $required ? __( 'Ingresá un teléfono para contactarte.', 'lauke-consultas' ) : '' );
				}
				return strlen( preg_replace( '/\D/', '', $value ) ) >= 6 ? array( mb_substr( $value, 0, (int) ( $f['max'] ?? 40 ) ), '' ) : array( $value, __( 'Revisá el teléfono: debería tener al menos 6 números.', 'lauke-consultas' ) );
			case 'select':
			case 'radio':
				$value = sanitize_text_field( $raw );
				if ( '' === $value ) {
					return array( '', $required ? __( 'Elegí una opción.', 'lauke-consultas' ) : '' );
				}
				return in_array( $value, (array) $f['options'], true ) ? array( $value, '' ) : array( '', __( 'Elegí una opción de la lista.', 'lauke-consultas' ) );
			case 'date':
				if ( '' === $raw ) {
					return array( '', $required ? __( 'Elegí una fecha.', 'lauke-consultas' ) : '' );
				}
				$d = DateTime::createFromFormat( '!Y-m-d', $raw );
				if ( ! $d || $d->format( 'Y-m-d' ) !== $raw ) {
					return array( '', __( 'Revisá la fecha.', 'lauke-consultas' ) );
				}
				return ! empty( $f['min_today'] ) && $raw < wp_date( 'Y-m-d' ) ? array( $raw, __( 'La fecha ya pasó: elegí una fecha futura.', 'lauke-consultas' ) ) : array( $raw, '' );
			case 'time':
				if ( '' === $raw ) {
					return array( '', $required ? __( 'Indicá un horario.', 'lauke-consultas' ) : '' );
				}
				return preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $raw ) ? array( $raw, '' ) : array( '', __( 'Revisá el horario (formato 24 h, ej. 14:30).', 'lauke-consultas' ) );
			case 'number':
				if ( '' === $raw ) {
					return array( '', $required ? __( 'Indicá cuántas personas viajan.', 'lauke-consultas' ) : '' );
				}
				$n = filter_var( $raw, FILTER_VALIDATE_INT );
				$ok = false !== $n && $n >= (int) ( $f['min'] ?? 1 ) && $n <= (int) ( $f['max_n'] ?? 999 );
				/* translators: 1: mínimo, 2: máximo */
				return $ok ? array( (string) $n, '' ) : array( sanitize_text_field( $raw ), sprintf( __( 'Ingresá un número entre %1$d y %2$d.', 'lauke-consultas' ), (int) ( $f['min'] ?? 1 ), (int) ( $f['max_n'] ?? 999 ) ) );
			case 'textarea':
				$value = mb_substr( self::plain( sanitize_textarea_field( str_replace( "\r\n", "\n", $raw ) ) ), 0, (int) ( $f['max'] ?? 5000 ) );
				return array( $value, '' === $value && $required ? __( 'Contanos tu consulta.', 'lauke-consultas' ) : '' );
			default:
				$value = mb_substr( self::plain( sanitize_text_field( $raw ) ), 0, (int) ( $f['max'] ?? 200 ) );
				$missing = 'name' === ( $f['autocomplete'] ?? '' ) ? __( 'Completá tu nombre y apellido.', 'lauke-consultas' ) : __( 'Completá este dato.', 'lauke-consultas' );
				return array( $value, '' === $value && $required ? $missing : '' );
		}
	}

	/**
	 * Texto plano: sanitize_*_field() quita etiquetas pero deja "<" y "&" como entidades (&lt;, &amp;). Los valores
	 * se guardan sin entidades y se escapan al mostrarlos (esc_html/esc_textarea); el email es texto plano. Sin esto,
	 * "Somos <3" llegaba como "Somos &lt;3" y cada reenvío tras un error lo volvía a codificar.
	 */
	private static function plain( string $value ): string {
		return wp_specialchars_decode( $value, ENT_QUOTES );
	}

	private static function send_email( array $def, array $values, array $labels, string $page, string $origin ): bool {
		$ajustes = (array) get_option( 'lauke_ajustes', array() );
		$to      = sanitize_email( (string) ( $ajustes['email_reservas'] ?? '' ) ) ?: get_option( 'admin_email' );
		$to      = (string) apply_filters( 'lauke_consultas_recipient', $to, $def, $values );

		$lines = array();
		foreach ( $values as $name => $value ) {
			$lines[] = $labels[ $name ] . ': ' . ( '' === $value ? '—' : ( false !== strpos( $value, "\n" ) ? "\n" . $value : $value ) );
		}
		$lines[] = '';
		$lines[] = __( 'Enviado desde:', 'lauke-consultas' ) . ' ' . $page;
		if ( '' !== $origin ) {
			$lines[] = __( 'Origen:', 'lauke-consultas' ) . ' ' . $origin;
		}

		$subject = $def['subject'] . ( ! empty( $values['tema'] ) ? ': ' . $values['tema'] : '' ) . ( ! empty( $values['nombre'] ) ? ' (' . $values['nombre'] . ')' : '' );
		$headers = array();
		if ( ! empty( $values['email'] ) && is_email( $values['email'] ) ) {
			// Responder al email desde el cliente de correo le contesta a quien escribió (como Elementor).
			$headers[] = 'Reply-To: ' . trim( str_replace( array( "\r", "\n", '<', '>', ',', '"', ';' ), '', $values['nombre'] ?? '' ) ) . ' <' . $values['email'] . '>';
		}
		return (bool) wp_mail( $to, $subject, implode( "\n", $lines ), $headers );
	}

	/** Página de origen (mismo sitio): el campo `lc_volver` del formulario, el Referer o, si no hay ninguno, el home. */
	private static function return_url(): string {
		$own = isset( $_POST['lc_volver'] ) ? esc_url_raw( wp_unslash( $_POST['lc_volver'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$ref = $own ?: wp_get_raw_referer();
		$url = $ref ? wp_validate_redirect( $ref, '' ) : '';
		return $url ? remove_query_arg( array( 'consulta', 'ct', 'cf' ), $url ) : home_url( '/' );
	}

	private static function redirect( string $back, string $id, string $status, string $token = '' ): void {
		// Envío por fetch (forms.js, `lc_ajax=1`): misma lógica, respuesta JSON en vez de recargar la página.
		if ( ! empty( $_POST['lc_ajax'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$errors = array();
			if ( $token ) {
				$data   = get_transient( 'lauke_consulta_' . $token );
				$errors = is_array( $data ) ? (array) $data['errors'] : array();
				delete_transient( 'lauke_consulta_' . $token );
			}
			wp_send_json( array( 'ok' => 'enviada' === $status, 'errors' => (object) $errors ) );
		}
		$url = add_query_arg( array_filter( array( 'consulta' => $status, 'cf' => $id, 'ct' => $token ) ), preg_replace( '/#.*$/', '', $back ) );
		wp_safe_redirect( $url . '#consulta-' . $id, 303 );
		exit;
	}

	/** Marca de tiempo firmada: "{unix}.{hmac}". */
	private static function stamp(): string {
		$t = (string) time();
		return $t . '.' . substr( hash_hmac( 'sha256', $t, wp_salt( 'nonce' ) ), 0, 16 );
	}

	/** Firma correcta (no la falsificó nadie). */
	private static function stamp_valid( string $stamp ): bool {
		$parts = explode( '.', $stamp );
		if ( 2 !== count( $parts ) || ! ctype_digit( $parts[0] ) ) {
			return false;
		}
		return hash_equals( substr( hash_hmac( 'sha256', $parts[0], wp_salt( 'nonce' ) ), 0, 16 ), $parts[1] );
	}

	/** Firma correcta y al menos MIN_SECS desde que se dibujó el formulario. */
	private static function stamp_ok( string $stamp ): bool {
		return self::stamp_valid( $stamp ) && time() - (int) strtok( $stamp, '.' ) >= self::MIN_SECS;
	}

	/** Límite de envíos válidos por IP (hash, no se guarda la IP). */
	private static function rate_ok(): bool {
		$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$key = 'lauke_consulta_rate_' . substr( hash_hmac( 'sha256', $ip, wp_salt() ), 0, 20 );
		$n   = (int) get_transient( $key );
		if ( $n >= self::RATE_MAX ) {
			return false;
		}
		set_transient( $key, $n + 1, self::RATE_WIN );
		return true;
	}
}
