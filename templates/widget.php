<?php
/**
 * Structure du widget. Le contenu interactif est construit par assets/js/front.js.
 * Pour personnaliser ce gabarit, copiez-le dans votre thème : concourio/widget.php
 *
 * @var int     $id
 * @var WP_Post $post
 * @var array   $s
 * @var array   $cfg
 * @var bool    $is_cal
 * @var string  $accent
 */
defined( 'ABSPATH' ) || exit;

$concourio_theme_tpl = locate_template( 'concourio/widget.php' );
if ( $concourio_theme_tpl && __FILE__ !== $concourio_theme_tpl ) {
	include $concourio_theme_tpl;
	return;
}
?>
<section class="mdc<?php echo $is_cal ? ' mdc--calendar' : ''; ?>" id="mdc-<?php echo (int) $id; ?>" style="--mdc-accent:<?php echo esc_attr( $accent ); ?>" data-mdc="<?php echo esc_attr( wp_json_encode( $cfg ) ); ?>" aria-label="<?php /* translators: %s: giveaway title. */ echo esc_attr( sprintf( __( 'Giveaway: %s', 'concourio' ), get_the_title( $id ) ) ); ?>">
	<?php if ( 'publish' !== $post->post_status ) : ?>
		<p class="mdc-draft"><?php esc_html_e( 'Preview: this giveaway is not published, only editors can see it.', 'concourio' ); ?></p>
	<?php endif; ?>

	<div class="mdc-hero">
		<span class="mdc-kicker"><?php echo esc_html( $is_cal ? __( 'Giveaway calendar', 'concourio' ) : __( 'Giveaway', 'concourio' ) ); ?></span>
		<h2 class="mdc-title"><?php echo esc_html( get_the_title( $id ) ); ?></h2>
		<?php if ( has_post_thumbnail( $id ) ) : ?>
			<figure class="mdc-hero-img"><?php echo get_the_post_thumbnail( $id, 'large', array( 'loading' => 'lazy', 'sizes' => '(max-width: 900px) 100vw, 840px' ) ); ?></figure>
		<?php endif; ?>
		<?php $concourio_dates = Concourio_Front::dates_label( $s ); ?>
		<?php $concourio_prize = Concourio_Front::prize_label( $id, $s ); ?>
		<?php if ( $concourio_prize || $concourio_dates ) : ?>
			<div class="mdc-meta">
				<?php if ( $concourio_prize ) : ?>
					<span class="mdc-chip mdc-value"><span aria-hidden="true">🎁</span> <?php echo esc_html( $concourio_prize ); ?></span>
				<?php endif; ?>
				<?php if ( $concourio_dates ) : ?>
					<span class="mdc-chip mdc-dates"><span aria-hidden="true">📅</span> <?php echo esc_html( $concourio_dates ); ?></span>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</div>

	<?php if ( trim( $post->post_content ) ) : ?>
		<div class="mdc-desc"><?php echo wp_kses_post( wpautop( $post->post_content ) ); ?></div>
	<?php endif; ?>

	<div class="mdc-stats" aria-live="polite">
		<div class="mdc-stat"><span class="mdc-stat-n" data-mdc-countdown>–</span><span class="mdc-stat-l" data-mdc-countdown-label><?php esc_html_e( 'Time left', 'concourio' ); ?></span></div>
		<div class="mdc-stat"><span class="mdc-stat-n" data-mdc-mine>0</span><span class="mdc-stat-l"><?php esc_html_e( 'Your entries', 'concourio' ); ?></span></div>
		<?php if ( $s['show_count'] ) : ?>
			<div class="mdc-stat"><span class="mdc-stat-n" data-mdc-total>–</span><span class="mdc-stat-l"><?php esc_html_e( 'Total entries', 'concourio' ); ?></span></div>
		<?php endif; ?>
	</div>

	<div class="mdc-body">
		<p class="mdc-loading"><?php esc_html_e( 'Loading the giveaway…', 'concourio' ); ?></p>
		<noscript><p><?php esc_html_e( 'Enable JavaScript to enter this giveaway.', 'concourio' ); ?></p></noscript>
	</div>

	<?php $concourio_zone = Concourio_Geo::allowed( $id ); ?>
	<?php $concourio_rules = Concourio_Rules::get( $id ); ?>
	<?php if ( $concourio_zone || $concourio_rules['mode'] ) : ?>
	<footer class="mdc-footer">
	<?php endif; ?>
	<?php if ( $concourio_zone ) : ?>
		<p class="mdc-foot mdc-zone"><span aria-hidden="true">🌍</span> <?php /* translators: %s: allowed countries. */ echo esc_html( sprintf( __( 'Giveaway open to residents of: %s.', 'concourio' ), Concourio_Geo::names( $concourio_zone ) ) ); ?></p>
	<?php endif; ?>

	<?php if ( 'text' === $concourio_rules['mode'] ) : ?>
		<p class="mdc-foot"><span aria-hidden="true">📄</span> <button type="button" class="mdc-link" data-mdc-rules><?php esc_html_e( 'Contest rules', 'concourio' ); ?></button></p>
		<template class="mdc-rules-tpl"><?php echo Concourio_Rules::render( $id, get_permalink() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- filtré par wp_kses_post. ?></template>
	<?php elseif ( $concourio_rules['mode'] ) : ?>
		<p class="mdc-foot"><span aria-hidden="true">📄</span> <a href="<?php echo esc_url( $concourio_rules['url'] ); ?>" target="_blank" rel="noopener" data-mdc-rules><?php esc_html_e( 'Contest rules', 'concourio' ); ?></a></p>
	<?php endif; ?>
	<?php if ( $concourio_zone || $concourio_rules['mode'] ) : ?>
	</footer>
	<?php endif; ?>
</section>
