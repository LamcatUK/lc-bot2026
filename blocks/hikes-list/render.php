<?php
/**
 * Upcoming Hikes: FooEvents products from today on, grouped by month. Each row
 * is one link (the title's link is stretched over the row).
 *
 * @package lc-bot2026
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'lc_bot2026_upcoming_hikes' ) ) {
	return;
}
$category = sanitize_title( $attributes['category'] ?? '' );
$past_only = ! empty( $attributes['pastOnly'] );
$hikes    = $past_only ? array() : lc_bot2026_upcoming_hikes( $category ? array( $category ) : array(), (int) ( $attributes['count'] ?? 0 ) );
$surface  = lc_bot2026_surface( $attributes['surface'] ?? 'surface' );
$images   = ! isset( $attributes['showImages'] ) || ! empty( $attributes['showImages'] );
$groups   = array();
foreach ( $hikes as $product ) {
	$facts = lc_bot2026_hike_facts( $product );
	if ( ! $facts['ts'] ) {
		continue;
	}
	$groups[ wp_date( 'F Y', $facts['ts'] ) ][] = array( $product, $facts );
}
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => 'hikes-list section' . ( $images ? ' hikes-list--images' : '' ) . lc_bot2026_section_extras( $attributes ), 'data-surface' => $surface ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<div class="container">
		<?php if ( ! empty( $attributes['title'] ) ) { ?>
			<h2><?php echo esc_html( $attributes['title'] ); ?></h2>
		<?php } ?>
		<?php if ( ! $groups && ! $past_only ) { ?>
			<p class="hikes-list__empty lead">No hikes are listed just now. New dates are added regularly, so check back soon or sign up to the newsletter to hear first.</p>
		<?php } ?>
		<?php foreach ( $groups as $month => $rows ) { ?>
			<div class="hikes-list__month">
				<h3><?php echo esc_html( $month ); ?></h3>
				<ul class="hikes-list__list">
					<?php foreach ( $rows as list( $product, $facts ) ) { ?>
						<li class="hikes-list__item" data-status="<?php echo esc_attr( $facts['status'] ); ?>">
							<div class="hikes-list__date" aria-hidden="true">
								<span class="hikes-list__dow"><?php echo esc_html( wp_date( 'D', $facts['ts'] ) ); ?></span>
								<span class="hikes-list__day"><?php echo esc_html( wp_date( 'j', $facts['ts'] ) ); ?></span>
								<span class="hikes-list__mon"><?php echo esc_html( wp_date( 'M', $facts['ts'] ) ); ?></span>
							</div>
							<?php if ( $images ) { ?>
								<div class="hikes-list__thumb" aria-hidden="true">
									<?php
									$thumb_id = (int) get_post_thumbnail_id( $product->get_id() );
									if ( $thumb_id ) {
										lc_bot2026_image( $thumb_id, '', '', 'medium', 'lazy' );
									}
									?>
								</div>
							<?php } ?>
							<div class="hikes-list__body">
								<h4><a class="hikes-list__link" href="<?php echo esc_url( get_permalink( $product->get_id() ) ); ?>"><?php echo esc_html( $product->get_name() ); ?></a></h4>
								<p class="hikes-list__meta">
									<span class="hikes-list__sr-date visually-hidden"><?php echo esc_html( $facts['date'] ); ?>. </span>
									<span class="hikes-list__fulldate"><?php echo esc_html( wp_date( 'l jS F', $facts['ts'] ) ); ?></span>
									<?php if ( $facts['time'] ) { ?>
										<span class="hikes-list__time"><span class="hikes-list__label"><?php echo $facts['end'] ? 'Time' : 'Start time'; ?>: </span><?php echo esc_html( $facts['range'] ); ?></span>
									<?php } ?>
									<?php if ( $product->get_price_html() ) { ?>
										<span class="hikes-list__price"><span class="hikes-list__label">Fee: </span><?php echo wp_kses_post( $product->get_price_html() ); ?></span>
									<?php } ?>
									<?php if ( $facts['location'] ) { ?>
										<span class="hikes-list__where"><span class="hikes-list__label">Starting from: </span><?php echo esc_html( $facts['location'] ); ?></span>
									<?php } ?>
								</p>
								<?php if ( $product->get_short_description() ) { ?>
									<div class="hikes-list__desc"><?php echo wp_kses_post( wp_trim_words( wp_strip_all_tags( $product->get_short_description() ), 24 ) ); ?></div>
								<?php } ?>
							</div>
							<?php if ( 'sold-out' === $facts['status'] || 'nearly-full' === $facts['status'] ) { ?>
								<div class="hikes-list__side">
									<?php if ( 'sold-out' === $facts['status'] ) { ?>
										<span class="hikes-list__tag hikes-list__tag--sold">Sold out</span>
									<?php } else { ?>
										<span class="hikes-list__tag"><?php echo esc_html( 'Only ' . $facts['left'] . ' left' ); ?></span>
									<?php } ?>
								</div>
							<?php } ?>
							<span class="hikes-list__go" aria-hidden="true">Find out more <svg width="14" height="14" viewBox="0 0 14 14" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 7h11M8 3l4 4-4 4"/></svg></span>
						</li>
					<?php } ?>
				</ul>
			</div>
		<?php } ?>
		<?php
		$past_count = $past_only ? 0 : max( 1, (int) ( $attributes['pastCount'] ?? 6 ) );
		$previous   = ( $past_only || ! empty( $attributes['showPast'] ) ) ? lc_bot2026_upcoming_hikes( $category ? array( $category ) : array(), $past_count, true ) : array();
		if ( $previous ) {
			?>
			<div class="hikes-list__past<?php echo $past_only ? ' hikes-list__past--only' : ''; ?>">
				<?php if ( ! $past_only ) { ?>
					<h3>Previous hikes</h3>
				<?php } ?>
				<ul>
					<?php
					foreach ( $previous as $product ) {
						$facts = lc_bot2026_hike_facts( $product );
						if ( ! $facts['ts'] ) {
							continue;
						}
						?>
						<li>
							<span class="hikes-list__past-date"><?php echo esc_html( wp_date( 'j M Y', $facts['ts'] ) ); ?></span>
							<span class="hikes-list__past-name"><?php echo esc_html( $product->get_name() ); ?></span>
						</li>
					<?php } ?>
				</ul>
				<?php if ( ! $past_only && ! empty( $attributes['pastUrl'] ) ) { ?>
					<p class="hikes-list__past-more"><a href="<?php echo esc_url( $attributes['pastUrl'] ); ?>">See all previous hikes</a></p>
				<?php } ?>
			</div>
		<?php } elseif ( $past_only ) { ?>
			<p class="hikes-list__empty lead">No previous hikes are listed yet.</p>
		<?php } ?>
		<?php if ( ! empty( $attributes['seeAllUrl'] ) ) { ?>
			<p class="hikes-list__more"><?php lc_bot2026_link( $attributes['seeAllText'] ?: 'See all hikes', $attributes['seeAllUrl'], 'btn' ); ?></p>
		<?php } ?>
	</div>
</section>
