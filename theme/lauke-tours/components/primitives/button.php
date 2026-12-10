<?php
/**
 * Primitive: Button / enlace con aspecto de botón (handoff §6.2).
 *
 * $args: label (req), url (si hay → <a>, si no → <button>), variant 'primary'|'outline',
 *        icon (id de sprite, default 'arrow'; '' sin icono), type, attrs (array extra), disabled.
 * Regla: si la acción solo navega, usar url (es un enlace).
 */
defined( 'ABSPATH' ) || exit;

$args = wp_parse_args( $args, array(
	'label'    => '',
	'url'      => '',
	'variant'  => 'primary',
	'icon'     => 'arrow',
	'type'     => 'button',
	'attrs'    => array(),
	'disabled' => false,
) );
if ( '' === $args['label'] ) {
	return;
}

$attrs = $args['attrs'];
$attrs['class'] = trim( 'button button--' . $args['variant'] . ' ' . ( $attrs['class'] ?? '' ) );
$tag   = '' !== $args['url'] ? 'a' : 'button';
if ( 'a' === $tag ) {
	$attrs['href'] = $args['url'];
	if ( $args['disabled'] ) {
		$attrs['aria-disabled'] = 'true';
	}
} else {
	$attrs['type'] = $args['type'];
	if ( $args['disabled'] ) {
		$attrs['disabled'] = 'disabled';
	}
}

$html = '';
foreach ( $attrs as $k => $v ) {
	$html .= ' ' . esc_attr( $k ) . '="' . ( 'href' === $k ? esc_url( $v ) : esc_attr( $v ) ) . '"';
}

printf(
	'<%1$s%2$s><span>%3$s</span>%4$s</%1$s>',
	$tag, // phpcs:ignore WordPress.Security.EscapeOutput -- literal 'a'|'button'
	$html, // phpcs:ignore WordPress.Security.EscapeOutput -- escapado arriba
	esc_html( $args['label'] ),
	'' !== $args['icon'] ? lauke_icon( $args['icon'] ) : '' // phpcs:ignore WordPress.Security.EscapeOutput
);
