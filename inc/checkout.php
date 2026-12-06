<?php
/**
 * Checkout and order received: the terms wording, the PARQ tick box, and the way back to the hikes.
 *
 * @package lc-bot2026
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether the basket holds a hike (a FooEvents event with a date).
 *
 * @return bool
 */
function lc_bot2026_cart_has_hike() {
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		return false;
	}
	foreach ( WC()->cart->get_cart() as $item ) {
		if ( (int) get_post_meta( $item['product_id'], 'WooCommerceEventsDateTimestamp', true ) ) {
			return true;
		}
	}
	return false;
}

/**
 * The tick box wording for the terms: the page link is added by WooCommerce.
 *
 * @return string
 */
function lc_bot2026_terms_text() {
	return 'I have read and agree to the website [terms], and I understand I take part in hikes at my own risk.';
}
add_filter( 'woocommerce_get_terms_and_conditions_checkbox_text', 'lc_bot2026_terms_text' );

/**
 * A tick box confirming the PARQ health questionnaire, shown only when the PARQ
 * address is set in Site-Wide Settings and the basket holds a hike.
 *
 * @return void
 */
function lc_bot2026_parq_checkbox() {
	$url = lc_bot2026_get_setting( 'parq_url' );
	if ( ! $url || ! lc_bot2026_cart_has_hike() ) {
		return;
	}
	$checked = ! empty( $_POST['parq_confirm'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce checks the nonce on submit.
	?>
	<p class="form-row validate-required parq-confirm">
		<label class="woocommerce-form__label woocommerce-form__label-for-checkbox checkbox">
			<input type="checkbox" class="woocommerce-form__input woocommerce-form__input-checkbox input-checkbox" name="parq_confirm" id="parq_confirm" value="1" <?php checked( $checked ); ?> required>
			<span>I have completed the <a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener">PARQ health questionnaire (opens in a new tab)</a>.</span>&nbsp;<abbr class="required" title="required">*</abbr>
		</label>
	</p>
	<?php
}
add_action( 'woocommerce_review_order_before_submit', 'lc_bot2026_parq_checkbox' );

/**
 * Stop the order when the PARQ box is shown and not ticked.
 *
 * @return void
 */
function lc_bot2026_parq_validate() {
	if ( lc_bot2026_get_setting( 'parq_url' ) && lc_bot2026_cart_has_hike() && empty( $_POST['parq_confirm'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce checks the nonce on submit.
		wc_add_notice( 'Please confirm you have completed the PARQ health questionnaire.', 'error' );
	}
}
add_action( 'woocommerce_checkout_process', 'lc_bot2026_parq_validate' );

/**
 * Keep the confirmation on the order, and show it to the admin.
 *
 * @param WC_Order $order The order being created.
 * @return void
 */
function lc_bot2026_parq_save( $order ) {
	if ( ! empty( $_POST['parq_confirm'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce checks the nonce on submit.
		$order->update_meta_data( '_parq_confirmed', 'yes' );
	}
}
add_action( 'woocommerce_checkout_create_order', 'lc_bot2026_parq_save' );

/**
 * @param WC_Order $order The order being shown.
 * @return void
 */
function lc_bot2026_parq_admin( $order ) {
	if ( 'yes' === $order->get_meta( '_parq_confirmed' ) ) {
		echo '<p><strong>PARQ:</strong> confirmed at checkout</p>';
	}
}
add_action( 'woocommerce_admin_order_data_after_billing_address', 'lc_bot2026_parq_admin' );

/**
 * A way back to the hikes from the order received page.
 *
 * @return void
 */
function lc_bot2026_thankyou_back() {
	echo '<p class="order-back"><a class="btn" href="' . esc_url( home_url( '/hikes/' ) ) . '">Back to hikes</a></p>';
}
add_action( 'woocommerce_thankyou', 'lc_bot2026_thankyou_back', 99 );

/**
 * The ways people hear about Back on Track, for the optional checkout question.
 *
 * @return string[]
 */
function lc_bot2026_heard_options() {
	return array(
		'Search engine',
		'Social media',
		'Friend or family',
		'Newsletter',
		'Another hike or event',
		'Leaflet or poster',
		'Other',
	);
}

/**
 * An optional "How did you hear about us?" drop-down after the order notes.
 *
 * @param WC_Checkout $checkout The checkout.
 * @return void
 */
function lc_bot2026_heard_field( $checkout ) {
	$options = array( '' => 'Choose one (optional)' );
	foreach ( lc_bot2026_heard_options() as $label ) {
		$options[ $label ] = $label;
	}
	woocommerce_form_field(
		'heard_about',
		array(
			'type'     => 'select',
			'label'    => 'How did you hear about us?',
			'required' => false,
			'class'    => array( 'form-row-wide' ),
			'options'  => $options,
		),
		$checkout->get_value( 'heard_about' )
	);
}
add_action( 'woocommerce_after_order_notes', 'lc_bot2026_heard_field' );

/**
 * Keep the answer on the order, only if it is one of the listed choices.
 *
 * @param WC_Order $order The order being created.
 * @return void
 */
function lc_bot2026_heard_save( $order ) {
	$answer = isset( $_POST['heard_about'] ) ? sanitize_text_field( wp_unslash( $_POST['heard_about'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce checks the nonce on submit.
	if ( in_array( $answer, lc_bot2026_heard_options(), true ) ) {
		$order->update_meta_data( '_heard_about', $answer );
	}
}
add_action( 'woocommerce_checkout_create_order', 'lc_bot2026_heard_save' );

/**
 * @param WC_Order $order The order being shown.
 * @return void
 */
function lc_bot2026_heard_admin( $order ) {
	$answer = $order->get_meta( '_heard_about' );
	if ( $answer ) {
		echo '<p><strong>Heard about us:</strong> ' . esc_html( $answer ) . '</p>';
	}
}
add_action( 'woocommerce_admin_order_data_after_billing_address', 'lc_bot2026_heard_admin' );
