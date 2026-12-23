<?php
/**
 * Contact messages from the public contact form, newest first.
 *
 * @var array $messages
 * @var array|null $notice
 */

defined( 'ABSPATH' ) || exit;

WR_Admin::render_header( 'messages', $notice );
?>
<div class="wr-page-head">
	<div>
		<p class="wr-overline">Inbox</p>
		<h1 class="wr-page-title">Messages</h1>
		<p class="wr-page-sub">Notes sent through the contact form on the public site. Reply by email or phone — nothing is sent automatically.</p>
	</div>
</div>

<section class="wr-card">
	<?php if ( empty( $messages ) ) : ?>
		<div class="wr-empty">
			<span class="wr-empty__icon"><?php wr_the_icon( 'inbox', 20 ); ?></span>
			<p>No messages yet.</p>
			<p class="wr-muted">Messages from the contact page will show up here.</p>
		</div>
	<?php else : ?>
		<?php foreach ( $messages as $message ) : ?>
			<article class="wr-msg">
				<span class="wr-avatar wr-avatar--lg" aria-hidden="true"><?php echo esc_html( wr_initials( $message['name'] ) ); ?></span>

				<div class="wr-msg__body">
					<div class="wr-msg__top">
						<span class="wr-msg__name"><?php echo esc_html( $message['name'] ); ?></span>
						<span class="wr-msg__when"><?php echo esc_html( $message['created'] ); ?></span>
					</div>
					<?php if ( $message['subject'] ) : ?>
						<p class="wr-msg__subject"><?php echo esc_html( $message['subject'] ); ?></p>
					<?php endif; ?>
					<p class="wr-msg__text"><?php echo nl2br( esc_html( $message['message'] ) ); ?></p>
					<div class="wr-msg__contact">
						<a href="mailto:<?php echo esc_attr( $message['email'] ); ?>" title="Reply to <?php echo esc_attr( $message['name'] ); ?>">
							<?php wr_the_icon( 'mail', 14 ); ?>
							<?php echo esc_html( $message['email'] ); ?>
						</a>
						<?php if ( $message['phone'] ) : ?>
							<span><?php wr_the_icon( 'phone', 14 ); ?><?php echo esc_html( $message['phone'] ); ?></span>
						<?php endif; ?>
					</div>
				</div>

				<div class="wr-msg__actions">
					<form method="post" class="wr-inline" action="<?php echo esc_url( WR_Admin::url( 'wr-messages' ) ); ?>">
						<?php wp_nonce_field( 'wr_item_action' ); ?>
						<input type="hidden" name="wr_action" value="delete_message">
						<input type="hidden" name="id" value="<?php echo esc_attr( $message['id'] ); ?>">
						<button type="submit" class="wr-btn wr-btn--sm wr-btn--ghost wr-btn--icon" aria-label="Delete message from <?php echo esc_attr( $message['name'] ); ?>" title="Delete message" data-confirm="Delete this message permanently?"><?php wr_the_icon( 'trash', 16 ); ?></button>
					</form>
				</div>
			</article>
		<?php endforeach; ?>
	<?php endif; ?>
</section>
<?php WR_Admin::render_footer(); ?>
