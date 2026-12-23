<?php
/**
 * Add or edit a workspace.
 *
 * @var array|null $workspace
 * @var array|null $old      Raw POST values after a validation error.
 * @var array      $errors
 * @var array|null $notice
 */

defined( 'ABSPATH' ) || exit;

$is_new = ! $workspace;
$id     = $is_new ? 0 : $workspace['id'];

$val = static function ( $key, $default = '' ) use ( $old, $workspace ) {
	if ( $old ) {
		return $old[ $key ] ?? $default;
	}
	if ( $workspace ) {
		return $workspace[ $key ] ?? $default;
	}
	return $default;
};

$selected_amenities = $old ? (array) ( $old['amenities'] ?? array() ) : ( $workspace['amenities'] ?? array() );

WR_Admin::render_header( 'workspaces', $notice );
?>
<div class="wr-page-head">
	<div>
		<a class="wr-back" href="<?php echo esc_url( WR_Admin::url( 'wr-workspaces' ) ); ?>"><?php wr_the_icon( 'arrow-left', 14 ); ?> Workspaces</a>
		<h1 class="wr-page-title"><?php echo $is_new ? 'Add workspace' : 'Edit workspace'; ?></h1>
		<?php if ( ! $is_new && $workspace['archived'] ) : ?>
			<p class="wr-page-sub"><?php wr_chip( 'archived', 'Archived' ); ?> Hidden from the public site. Restore it from the Workspaces list when it's ready to rent again.</p>
		<?php elseif ( ! $is_new ) : ?>
			<p class="wr-page-sub">Update the listing, rates and photo. Changes appear on the public site immediately.</p>
		<?php else : ?>
			<p class="wr-page-sub">A workspace is one rentable unit. Add its details, rates and a photo to publish it on the public site.</p>
		<?php endif; ?>
	</div>
	<?php if ( ! $is_new && ! $workspace['archived'] ) : ?>
		<div class="wr-actions">
			<a class="wr-btn wr-btn--secondary" href="<?php echo esc_url( $workspace['url'] ); ?>" target="_blank" rel="noopener">
				<?php wr_the_icon( 'external', 16 ); ?>
				View public page
			</a>
		</div>
	<?php endif; ?>
</div>

<?php foreach ( $errors as $error ) : ?>
	<div class="wr-notice wr-notice--error" role="alert">
		<span class="wr-notice__icon" aria-hidden="true"><?php wr_the_icon( 'alert', 16 ); ?></span>
		<span><?php echo esc_html( $error ); ?></span>
	</div>
<?php endforeach; ?>

<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( $is_new ? WR_Admin::url( 'wr-workspaces', array( 'action' => 'new' ) ) : WR_Admin::url( 'wr-workspaces', array( 'action' => 'edit', 'id' => $id ) ) ); ?>" class="wr-form-layout">
	<?php wp_nonce_field( 'wr_save_workspace' ); ?>
	<input type="hidden" name="wr_action" value="save_workspace">

	<div class="wr-form-main">
		<section class="wr-card wr-card--pad">
			<h2 class="wr-card__title">Details</h2>

			<div class="wr-field">
				<label for="wr-name">Workspace name</label>
				<input class="wr-input" type="text" id="wr-name" name="name" value="<?php echo esc_attr( $val( 'name' ) ); ?>" required placeholder="e.g. Private Office A">
			</div>

			<div class="wr-field-row">
				<div class="wr-field">
					<label for="wr-type">Type</label>
					<select class="wr-input" id="wr-type" name="type">
						<?php foreach ( WR_Workspaces::TYPES as $key => $label ) : ?>
							<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $val( 'type', 'private_office' ), $key ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="wr-field">
					<label for="wr-capacity">Capacity <span class="wr-optional">(people)</span></label>
					<input class="wr-input" type="number" id="wr-capacity" name="capacity" min="1" step="1" value="<?php echo esc_attr( $val( 'capacity', 1 ) ); ?>" required>
				</div>
			</div>

			<div class="wr-field">
				<label for="wr-description">Description</label>
				<textarea class="wr-input" id="wr-description" name="description" rows="5" placeholder="What makes this space a good fit? Size, location in the building, natural light…"><?php echo esc_textarea( $val( 'description' ) ); ?></textarea>
			</div>

			<fieldset class="wr-fieldset">
				<legend>Amenities</legend>
				<div class="wr-checks">
					<?php foreach ( WR_Workspaces::AMENITIES as $key => $label ) : ?>
						<label class="wr-check">
							<input type="checkbox" name="amenities[]" value="<?php echo esc_attr( $key ); ?>" <?php checked( in_array( $key, $selected_amenities, true ) ); ?>>
							<span><?php echo esc_html( $label ); ?></span>
						</label>
					<?php endforeach; ?>
				</div>
			</fieldset>
		</section>
	</div>

	<div class="wr-form-side">
		<section class="wr-card wr-card--pad">
			<h2 class="wr-card__title">Status</h2>
			<div class="wr-field">
				<label for="wr-status">Public status</label>
				<select class="wr-input" id="wr-status" name="status">
					<?php foreach ( WR_Workspaces::STATUSES as $key => $label ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $val( 'status', 'available' ), $key ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
				<p class="wr-hint">Available spaces accept booking inquiries. Occupied and Maintenance spaces are shown as unavailable.</p>
			</div>
		</section>

		<section class="wr-card wr-card--pad">
			<h2 class="wr-card__title">Rental rates</h2>
			<div class="wr-field">
				<label for="wr-day-rate">Daily rate (<?php echo esc_html( wr_currency() ); ?>)</label>
				<input class="wr-input" type="number" id="wr-day-rate" name="day_rate" min="0" step="0.01" value="<?php echo esc_attr( $val( 'day_rate' ) ); ?>" placeholder="Leave blank if not offered">
			</div>
			<div class="wr-field">
				<label for="wr-month-rate">Monthly rate (<?php echo esc_html( wr_currency() ); ?>)</label>
				<input class="wr-input" type="number" id="wr-month-rate" name="month_rate" min="0" step="0.01" value="<?php echo esc_attr( $val( 'month_rate' ) ); ?>" placeholder="Leave blank if not offered">
				<p class="wr-hint">At least one rate is required. Blank means that rental option isn't offered.</p>
			</div>
		</section>

		<section class="wr-card wr-card--pad">
			<h2 class="wr-card__title">Photo</h2>
			<?php if ( ! $is_new && $workspace['photo_url'] ) : ?>
				<img class="wr-photo-preview" src="<?php echo esc_url( $workspace['photo_url'] ); ?>" alt="Current photo for <?php echo esc_attr( $workspace['name'] ); ?>">
				<label class="wr-check wr-check--plain">
					<input type="checkbox" name="remove_photo" value="1">
					<span>Remove current photo</span>
				</label>
			<?php endif; ?>
			<div class="wr-field">
				<label for="wr-photo"><?php echo ( ! $is_new && $workspace['photo_url'] ) ? 'Replace photo' : 'Upload photo'; ?></label>
				<input class="wr-input wr-input--file" type="file" id="wr-photo" name="photo" accept="image/jpeg,image/png,image/gif,image/webp">
				<p class="wr-hint">JPG, PNG, GIF or WebP. Shown on the public workspace cards and detail page.</p>
			</div>
		</section>
	</div>

	<div class="wr-form-actions">
		<button type="submit" class="wr-btn wr-btn--primary"><?php echo $is_new ? 'Create workspace' : 'Save changes'; ?></button>
		<a class="wr-btn wr-btn--secondary" href="<?php echo esc_url( WR_Admin::url( 'wr-workspaces' ) ); ?>">Cancel</a>
	</div>
</form>
<?php WR_Admin::render_footer(); ?>
