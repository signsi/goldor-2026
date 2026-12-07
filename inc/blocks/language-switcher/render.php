<?php
/**
 * DE · FR. Each language links to the page being read in that language;
 * where an entry has no translation, WPML hands back that language's home
 * page instead, so the switch never leads nowhere. Renders nothing without
 * WPML or with only one language.
 *
 * The header part holds it twice, but only one ever renders: the service
 * bar's while the bar is on (on phones the main menu then carries the other
 * language, see goldor_nav_service_links()), the header's while it is off.
 *
 * @package goldor
 */

$placement = isset( $attributes['placement'] ) ? $attributes['placement'] : 'bar';
if ( 'header' === $placement && goldor_service_bar_enabled() ) {
	return;
}

$languages = goldor_languages();
if ( ! $languages ) {
	return;
}

$current = apply_filters( 'wpml_current_language', null );
?>
<nav <?php echo get_block_wrapper_attributes( array( 'class' => 'lang-switch' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?> aria-label="<?php echo esc_attr( 'fr' === $current ? 'Langue' : 'Sprache' ); ?>">
	<?php foreach ( $languages as $language ) : ?>
		<?php if ( ! empty( $language['active'] ) ) : ?>
			<span class="lang-switch__item is-current" lang="<?php echo esc_attr( $language['code'] ); ?>" title="<?php echo esc_attr( $language['native_name'] ); ?>"><?php echo esc_html( strtoupper( $language['code'] ) ); ?></span>
		<?php else : ?>
			<a class="lang-switch__item" href="<?php echo esc_url( $language['url'] ); ?>" hreflang="<?php echo esc_attr( $language['code'] ); ?>" lang="<?php echo esc_attr( $language['code'] ); ?>" title="<?php echo esc_attr( $language['native_name'] ); ?>"><?php echo esc_html( strtoupper( $language['code'] ) ); ?></a>
		<?php endif; ?>
	<?php endforeach; ?>
</nav>
