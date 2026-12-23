<?php
/**
 * Messages list: contact messages from the public contact form in a
 * Filament-style table with search, sortable headings and pagination.
 *
 * @var array  $messages   Rows on the current page.
 * @var array  $pagination Page model from WR_Table::paginate().
 * @var int    $total      Rows matching the search.
 * @var array  $state      Table state from WR_Table::state().
 * @var array  $table_base Query args kept on links.
 * @var array|null $notice
 */

defined( 'ABSPATH' ) || exit;

WR_Admin::render_header( 'messages', $notice );
?>
<div class="wr-page-head">
	<div>
		<h1 class="wr-page-title">Messages</h1>
	</div>
</div>

<?php
WR_Table::render(
	array(
		'id'      => 'wr-messages-table',
		'label'   => 'Messages',
		'page'    => 'wr-messages',
		'base'    => $table_base,
		'total'   => $total,
		'rows'    => $messages,
		'page_no' => $pagination['page'],
		'per_page'=> $state['per_page'],
		'sort'    => $state['sort'],
		'dir'     => $state['dir'],
		'search'  => array(
			'q'           => $state['q'],
			'value'       => $state['q'],
			'label'       => 'Search messages',
			'placeholder' => 'Search by name, email, subject or message…',
		),
		'filters'    => array(),
		'empty'      => array(
			'icon'        => 'inbox',
			'title'       => 'No messages yet.',
			'hint'        => 'Messages from the contact page will show up here.',
			'no_results'  => 'No messages match your search.',
		),
		'pagination' => $pagination,
		'columns'    => array(
			array(
				'key'    => 'name',
				'label'  => 'From',
				'sort'   => true,
				'render' => static function ( $message ) {
					ob_start();
					?>
					<div class="wr-table__person">
						<span class="wr-avatar" aria-hidden="true"><?php echo esc_html( wr_initials( $message['name'] ) ); ?></span>
						<span class="wr-table__person-text">
							<span class="wr-table__title"><?php echo esc_html( $message['name'] ); ?></span>
							<a class="wr-sub" href="mailto:<?php echo esc_attr( $message['email'] ); ?>" title="Reply to <?php echo esc_attr( $message['name'] ); ?>"><?php echo esc_html( $message['email'] ); ?></a>
						</span>
					</div>
					<?php
					return ob_get_clean();
				},
			),
			array(
				'key'    => 'subject',
				'label'  => 'Message',
				'sort'   => true,
				'render' => static function ( $message ) {
					$html = '';
					if ( $message['subject'] ) {
						$html .= '<span class="wr-table__title">' . esc_html( $message['subject'] ) . '</span>';
					}
					$html .= '<span class="wr-sub wr-msg__excerpt">' . esc_html( wp_trim_words( $message['message'], 18, '…' ) ) . '</span>';
					return $html;
				},
			),
			array(
				'key'    => 'phone',
				'label'  => 'Phone',
				'class'  => 'wr-nowrap',
				'render' => static function ( $message ) {
					return esc_html( $message['phone'] ?: '—' );
				},
			),
			array(
				'key'    => 'created',
				'label'  => 'Received',
				'sort'   => true,
				'class'  => 'wr-nowrap',
				'render' => static function ( $message ) {
					return esc_html( $message['created'] );
				},
			),
			array(
				'key'        => 'actions',
				'label'      => '<span class="screen-reader-text">Actions</span>',
				'label_html' => true,
				'class'      => 'wr-table__actions',
				'render'     => static function ( $message ) {
					ob_start();
					?>
					<a class="wr-btn wr-btn--sm wr-btn--ghost" href="mailto:<?php echo esc_attr( $message['email'] ); ?>" title="Reply to <?php echo esc_attr( $message['name'] ); ?>">Reply</a>
					<form method="post" class="wr-inline" action="<?php echo esc_url( WR_Admin::url( 'wr-messages' ) ); ?>">
						<?php wp_nonce_field( 'wr_item_action' ); ?>
						<input type="hidden" name="wr_action" value="delete_message">
						<input type="hidden" name="id" value="<?php echo esc_attr( $message['id'] ); ?>">
						<button type="submit" class="wr-btn wr-btn--sm wr-btn--danger" data-confirm="Delete this message permanently?">Delete</button>
					</form>
					<?php
					return ob_get_clean();
				},
			),
		),
	)
);
?>
<?php WR_Admin::render_footer(); ?>
