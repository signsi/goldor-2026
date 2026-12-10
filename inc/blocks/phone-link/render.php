<?php
/**
 * The phone icon in the header: a tel: link to the office, named by its
 * tooltip ("Gold'Or anrufen") and, for screen readers, by the same text.
 *
 * @package goldor
 */

$number = preg_replace( '/[^0-9+]/', '', $attributes['number'] ?? '' );
if ( ! $number ) {
	return;
}
$label = __( 'Gold’Or anrufen', 'goldor' );
?>
<a <?php echo get_block_wrapper_attributes( array( 'class' => 'phone-link' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?> href="<?php echo esc_url( 'tel:' . $number, array( 'tel' ) ); ?>" title="<?php echo esc_attr( $label ); ?>">
	<span class="screen-reader-text"><?php echo esc_html( $label ); ?></span>
	<svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6.6 3.5h2.6l1.4 4.1-2 1.4a11.5 11.5 0 0 0 6.4 6.4l1.4-2 4.1 1.4v2.6a2 2 0 0 1-2.1 2A16.5 16.5 0 0 1 4.6 5.6a2 2 0 0 1 2-2.1Z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg>
</a>
