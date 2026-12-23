<?php
/**
 * Public booking inquiry form: renders the form and turns a submission into
 * a customer (matched or created by email) plus a Pending reservation.
 */

defined( 'ABSPATH' ) || exit;

class WR_Inquiry {

	/**
	 * Hooks the form handler for both logged-in and anonymous visitors.
	 */
	public static function init() {
		add_action( 'admin_post_nopriv_wr_inquiry', array( __CLASS__, 'handle' ) );
		add_action( 'admin_post_wr_inquiry', array( __CLASS__, 'handle' ) );
	}

	/**
	 * Returns the result notice for the current request, or null.
	 */
	public static function notice() {
		$result = isset( $_GET['inquiry'] ) ? sanitize_key( wp_unslash( $_GET['inquiry'] ) ) : '';
		if ( '' === $result ) {
			return null;
		}

		$messages = array(
			'success'  => array( 'success', "Thank you! Your inquiry has been received. Our team will review it and get back to you with availability and next steps." ),
			'conflict' => array( 'error', "Sorry, those dates overlap with an existing reservation. Please try different dates or contact us directly." ),
			'dates'    => array( 'error', "Please choose valid dates. The start date must be today or later and the end date cannot be before the start date." ),
			'rate'     => array( 'error', "That rental option isn't available for this workspace." ),
			'invalid'  => array( 'error', "Please check the form and make sure your name, a valid email, phone number and dates are filled in." ),
		);

		$notice = $messages[ $result ] ?? array( 'error', "We couldn't save your inquiry. Please try again or contact us directly." );
		return array(
			'type'    => $notice[0],
			'message' => $notice[1],
		);
	}

	/**
	 * Renders the booking inquiry form for a workspace.
	 * Returns an empty string when the workspace can't be booked right now.
	 */
	public static function render_form( $workspace_id = 0 ) {
		$workspace = WR_Workspaces::get( $workspace_id );
		if ( ! $workspace || $workspace['archived'] || 'available' !== $workspace['status'] ) {
			return '';
		}

		$types = array();
		if ( $workspace['day_rate'] > 0 ) {
			$types['day'] = 'Daily';
		}
		if ( $workspace['month_rate'] > 0 ) {
			$types['month'] = 'Monthly';
		}
		if ( ! $types ) {
			return '';
		}

		$notice = self::notice();
		$today  = wr_today();

		ob_start();
		?>
		<div id="inquiry" class="inquiry">
			<div class="inquiry__head">
				<p class="overline">Booking inquiry</p>
				<h2 class="section-title">Ask about <?php echo esc_html( $workspace['name'] ); ?></h2>
				<p class="muted">Tell us when you'd like to move in. We'll confirm availability and the final rate before anything is booked. No payment is taken online.</p>
			</div>

			<?php if ( $notice ) : ?>
				<div class="alert alert--<?php echo esc_attr( $notice['type'] ); ?>" role="status"><?php echo esc_html( $notice['message'] ); ?></div>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="form" novalidate>
				<input type="hidden" name="action" value="wr_inquiry">
				<input type="hidden" name="workspace_id" value="<?php echo esc_attr( $workspace['id'] ); ?>">
				<?php wp_nonce_field( 'wr_inquiry', 'wr_nonce' ); ?>

				<p class="hp" aria-hidden="true">
					<label for="wr-website">Leave this field empty</label>
					<input type="text" id="wr-website" name="wr_website" tabindex="-1" autocomplete="off">
				</p>

				<div class="form__row">
					<div class="field">
						<label for="inq-name">Full name</label>
						<input type="text" id="inq-name" name="name" required autocomplete="name">
					</div>
					<div class="field">
						<label for="inq-email">Email</label>
						<input type="email" id="inq-email" name="email" required autocomplete="email">
					</div>
				</div>

				<div class="form__row">
					<div class="field">
						<label for="inq-phone">Phone</label>
						<input type="tel" id="inq-phone" name="phone" required autocomplete="tel">
					</div>
					<div class="field">
						<label for="inq-type">Rental type</label>
						<select id="inq-type" name="rental_type">
							<?php foreach ( $types as $key => $label ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>">
									<?php
									echo esc_html(
										'day' === $key
											? sprintf( '%s — %s / day', $label, wr_money( $workspace['day_rate'] ) )
											: sprintf( '%s — %s / month', $label, wr_money( $workspace['month_rate'] ) )
									);
									?>
								</option>
							<?php endforeach; ?>
						</select>
					</div>
				</div>

				<div class="form__row">
					<div class="field">
						<label for="inq-start">Start date</label>
						<input type="date" id="inq-start" name="start" min="<?php echo esc_attr( $today ); ?>" required>
					</div>
					<div class="field">
						<label for="inq-end">End date</label>
						<input type="date" id="inq-end" name="end" min="<?php echo esc_attr( $today ); ?>" required>
					</div>
				</div>

				<div class="field">
					<label for="inq-message">Message <span class="optional">(optional)</span></label>
					<textarea id="inq-message" name="message" rows="4" placeholder="Team size, move-in plans, questions about the space…"></textarea>
				</div>

				<div class="form__actions">
					<button type="submit" class="btn btn--primary btn--lg">Send booking inquiry</button>
					<span class="muted small">We usually reply within one business day.</span>
				</div>
			</form>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Handles a submitted inquiry, then redirects back to the workspace page.
	 */
	public static function handle() {
		$workspace_id = absint( $_POST['workspace_id'] ?? 0 );
		$back         = $workspace_id ? get_permalink( $workspace_id ) : '';
		if ( ! $back ) {
			$back = home_url( '/' );
		}

		$fail = static function ( $reason ) use ( $back ) {
			wp_safe_redirect( add_query_arg( 'inquiry', $reason, $back ) . '#inquiry' );
			exit;
		};

		$nonce = isset( $_POST['wr_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['wr_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'wr_inquiry' ) ) {
			$fail( 'invalid' );
		}

		// Honeypot: silently pretend success without saving anything.
		if ( '' !== trim( (string) wp_unslash( $_POST['wr_website'] ?? '' ) ) ) {
			wp_safe_redirect( add_query_arg( 'inquiry', 'success', $back ) . '#inquiry' );
			exit;
		}

		$workspace = WR_Workspaces::get( $workspace_id );
		if ( ! $workspace || $workspace['archived'] || 'available' !== $workspace['status'] ) {
			$fail( 'invalid' );
		}

		$name    = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
		$email   = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
		$phone   = sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) );
		$type    = sanitize_key( wp_unslash( $_POST['rental_type'] ?? '' ) );
		$start   = sanitize_text_field( wp_unslash( $_POST['start'] ?? '' ) );
		$end     = sanitize_text_field( wp_unslash( $_POST['end'] ?? '' ) );
		$message = sanitize_textarea_field( wp_unslash( $_POST['message'] ?? '' ) );

		if ( '' === $name || ! is_email( $email ) || '' === $phone ) {
			$fail( 'invalid' );
		}

		if ( ! isset( WR_Reservations::TYPES[ $type ] ) || WR_Reservations::rate_for( $type, $workspace ) <= 0 ) {
			$fail( 'rate' );
		}

		if ( ! wr_valid_date( $start ) || ! wr_valid_date( $end ) || $end < $start || $start < wr_today() ) {
			$fail( 'dates' );
		}

		if ( WR_Reservations::has_conflict( $workspace_id, $start, $end ) ) {
			$fail( 'conflict' );
		}

		$customer_id = WR_Customers::find_by_email( $email );
		if ( ! $customer_id ) {
			$customer_id = WR_Customers::save(
				array(
					'name'    => $name,
					'email'   => $email,
					'phone'   => $phone,
					'company' => '',
					'notes'   => '',
				)
			);
			if ( is_wp_error( $customer_id ) ) {
				$fail( 'failed' );
			}
		}

		$reservation_id = WR_Reservations::save(
			array(
				'customer_id'  => $customer_id,
				'workspace_id' => $workspace_id,
				'rental_type'  => $type,
				'start'        => $start,
				'end'          => $end,
				'amount'       => '',
				'status'       => 'pending',
				'notes'        => $message,
			)
		);
		if ( is_wp_error( $reservation_id ) ) {
			$fail( 'conflict' === $reservation_id->get_error_code() ? 'conflict' : 'failed' );
		}

		wp_safe_redirect( add_query_arg( 'inquiry', 'success', $back ) . '#inquiry' );
		exit;
	}
}
