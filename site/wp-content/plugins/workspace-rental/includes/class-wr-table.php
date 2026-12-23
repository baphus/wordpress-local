<?php
/**
 * Filament-style data table: a card with a search box, filter selects, sortable
 * column headings and numbered pagination.
 *
 * The server renders the whole table. Each control is a plain GET form (or a
 * link for the tabs, sort headings and page numbers), so the table works
 * without JavaScript; assets/admin.js only adds a debounce to the search box.
 * Every link and form carries the current query string, so search, filters,
 * sort and page survive when one of them changes.
 *
 * Config keys:
 *   id        HTML id of the table card (also namespaces the controls).
 *   label     Accessible name for the table.
 *   rows      Rows to render on this page (already sliced).
 *   total     Number of rows matching the search and filters.
 *   page      Current page (1-based).
 *   per_page  Rows per page.
 *   sort      Current sort key.
 *   dir       Current sort direction, 'asc' or 'desc'.
 *   base      Query args kept on every link and form (page slug, tab, filters).
 *   search    Search term (array with 'q', 'value', 'placeholder').
 *   filters   Filter selects, see below.
 *   columns   Columns, see below.
 *   empty     Empty-state message, buttons and hint.
 *   page_no   Current page number.
 *   pagination Page model from paginate() (items, prev, next, pages).
 *   quick     Quick-filter pills shown next to the Filters button, see below.
 *
 * Filter select: array( 'name', 'label', 'value', 'options' => value => label ).
 * Quick-filter pill: array( 'key', 'label', 'count' => int|null, 'active' => bool,
 *                           'url' => link that applies it, 'active_url' => link that clears it ).
 * Column: array( 'key', 'label', 'sort' => true, 'class' => 'wr-table__actions',
 *                'render' => callable( $row ) returning HTML, or 'label_html' => true
 *                when the heading is markup such as a screen-reader label ).
 */

defined( 'ABSPATH' ) || exit;

class WR_Table {

	/**
	 * Rows per page on the list screens.
	 */
	const PER_PAGE = 10;

	/**
	 * Reads the table state (search, filters, sort, page) from the query string.
	 *
	 * @param array $config {
	 *     @type array  $filters  name => array( 'label', 'options' => value => label ).
	 *     @type array  $sortable Column keys that can be sorted.
	 *     @type string $default  Default sort: 'key:dir'.
	 * }
	 * @return array State to pass to render(), plus 'filters' (name => value).
	 */
	public static function state( $config = array() ) {
		$filters  = isset( $config['filters'] ) ? $config['filters'] : array();
		$sortable = isset( $config['sortable'] ) ? $config['sortable'] : array();
		$default  = isset( $config['default'] ) ? $config['default'] : '';

		$state = array(
			'q'         => isset( $_GET['wr_q'] ) ? trim( sanitize_text_field( wp_unslash( $_GET['wr_q'] ) ) ) : '',
			'filters'   => array(),
			'page'      => max( 1, absint( $_GET['wr_page'] ?? 1 ) ),
			'sort'      => '',
			'dir'       => 'asc',
			'per_page'  => self::PER_PAGE,
			'filter_defs' => $filters,
		);

		foreach ( $filters as $name => $filter ) {
			$value = isset( $_GET[ $name ] ) ? sanitize_key( wp_unslash( $_GET[ $name ] ) ) : '';
			$state['filters'][ $name ] = isset( $filter['options'][ $value ] ) ? $value : '';
		}

		$sort = isset( $_GET['wr_sort'] ) ? sanitize_key( wp_unslash( $_GET['wr_sort'] ) ) : '';
		$dir  = isset( $_GET['wr_dir'] ) ? sanitize_key( wp_unslash( $_GET['wr_dir'] ) ) : '';
		if ( '' !== $sort && in_array( $sort, $sortable, true ) ) {
			$state['sort'] = $sort;
			$state['dir']  = 'desc' === $dir ? 'desc' : 'asc';
		} elseif ( '' !== $default ) {
			$parts         = explode( ':', $default );
			$state['sort'] = $parts[0];
			$state['dir']  = isset( $parts[1] ) && 'desc' === $parts[1] ? 'desc' : 'asc';
		}

		return $state;
	}

	/**
	 * Applies the search term and the filter values to a list of records.
	 *
	 * @param array $rows    Records.
	 * @param array $state   State from state().
	 * @param array $config {
	 *     @type array $search  Row keys the search box matches (strings, or a callable( $row )).
	 *     @type array $filters Row key for each filter name; a callable( $row ) returns the value.
	 * }
	 * @return array Matching records, in their original order.
	 */
	public static function filter( $rows, $state, $config ) {
		$search = isset( $config['search'] ) ? $config['search'] : array();
		$map    = isset( $config['filters'] ) ? $config['filters'] : array();
		$q      = strtolower( $state['q'] );

		$active = array();
		foreach ( $state['filters'] as $name => $value ) {
			if ( '' !== $value && isset( $map[ $name ] ) ) {
				$active[ $name ] = $value;
			}
		}

		if ( '' === $q && ! $active ) {
			return $rows;
		}

		$out = array();
		foreach ( $rows as $row ) {
			if ( '' !== $q ) {
				$match = false;
				foreach ( $search as $field ) {
					$value = is_callable( $field ) ? call_user_func( $field, $row ) : (string) ( $row[ $field ] ?? '' );
					if ( false !== strpos( strtolower( (string) $value ), $q ) ) {
						$match = true;
						break;
					}
				}
				if ( ! $match ) {
					continue;
				}
			}

			$ok = true;
			foreach ( $active as $name => $value ) {
				$field = $map[ $name ];
				if ( is_callable( $field ) ) {
					$actual = call_user_func( $field, $row );
				} elseif ( is_string( $field ) ) {
					$actual = $row[ $field ] ?? '';
				} else {
					$actual = '';
				}
				if ( (string) $actual !== $value ) {
					$ok = false;
					break;
				}
			}
			if ( $ok ) {
				$out[] = $row;
			}
		}

		return $out;
	}

	/**
	 * Sorts records by a column key. Values are compared naturally, so dates
	 * and money sort in the right order. The order is kept for equal values.
	 *
	 * @param array  $rows      Records.
	 * @param string $key       Column key (the 'sort' config of a column).
	 * @param string $dir       'asc' or 'desc'.
	 * @param array  $sort_keys Row key or callable per column key.
	 * @return array Sorted records.
	 */
	public static function sort( $rows, $key, $dir, $sort_keys ) {
		if ( '' === $key || ! isset( $sort_keys[ $key ] ) ) {
			return $rows;
		}

		$getter = $sort_keys[ $key ];
		$decorated = array();
		foreach ( $rows as $index => $row ) {
			if ( is_callable( $getter ) ) {
				$value = call_user_func( $getter, $row );
			} elseif ( is_string( $getter ) ) {
				$value = $row[ $getter ] ?? '';
			} else {
				$value = '';
			}
			$decorated[] = array(
				'value' => $value,
				'index' => $index,
				'row'   => $row,
			);
		}

		$desc = 'desc' === $dir;
		usort(
			$decorated,
			static function ( $a, $b ) use ( $desc ) {
				if ( is_numeric( $a['value'] ) && is_numeric( $b['value'] ) ) {
					$cmp = (float) $a['value'] <=> (float) $b['value'];
				} else {
					$cmp = strnatcasecmp( (string) $a['value'], (string) $b['value'] );
				}
				if ( 0 === $cmp ) {
					return $a['index'] <=> $b['index'];
				}
				return $desc ? -$cmp : $cmp;
			}
		);

		return array_column( $decorated, 'row' );
	}

	/**
	 * The current page of a row list, plus the pagination model.
	 *
	 * @return array( 'rows' => array, 'pagination' => array ).
	 */
	public static function paginate( $rows, $page, $per_page ) {
		$total  = count( $rows );
		$pages  = max( 1, (int) ceil( $total / max( 1, $per_page ) ) );
		$page   = min( max( 1, (int) $page ), $pages );
		$offset = ( $page - 1 ) * $per_page;

		$items = array();
		if ( $total > 0 ) {
			$first = $offset + 1;
			$last  = min( $total, $offset + $per_page );
			$items[] = array( 'type' => 'text', 'label' => sprintf( '%d–%d of %d', $first, $last, $total ) );

			foreach ( self::page_window( $page, $pages ) as $number ) {
				if ( null === $number ) {
					$items[] = array( 'type' => 'gap' );
				} else {
					$items[] = array(
						'type'   => 'page',
						'page'   => $number,
						'label'  => (string) $number,
						'active' => $number === $page,
					);
				}
			}
		}

		return array(
			'rows'       => $total > 0 ? array_slice( $rows, $offset, $per_page ) : array(),
			'pagination' => array(
				'page'  => $page,
				'pages' => $pages,
				'prev'  => $page > 1 ? $page - 1 : 0,
				'next'  => $page < $pages ? $page + 1 : 0,
				'items' => $items,
			),
		);
	}

	/**
	 * Page numbers to show: the first, the last and the two either side of the
	 * current page, with null for the gaps. Matches Filament's pagination.
	 */
	private static function page_window( $page, $pages ) {
		$window = range( max( 1, $page - 2 ), min( $pages, $page + 2 ) );
		$window = array_merge( array( 1 ), $window, array( $pages ) );
		$window = array_values( array_unique( $window ) );
		sort( $window );

		$out  = array();
		$prev = 0;
		foreach ( $window as $number ) {
			if ( $prev && $number > $prev + 1 ) {
				$out[] = null;
			}
			$out[] = $number;
			$prev  = $number;
		}
		return $out;
	}

	/**
	 * Builds a URL for one of our pages that keeps the table state.
	 *
	 * @param string $page     Page slug.
	 * @param array  $base     Query args kept on every URL (tab, filters).
	 * @param array  $over     State args to set; a value of '' or 0 removes the arg.
	 * @param array  $defaults State args left out of the URL when they equal their default.
	 */
	public static function url( $page, $base, $over = array(), $defaults = array() ) {
		$args = array_merge( $base, $over );

		foreach ( $args as $key => $value ) {
			if ( '' === $value || null === $value || 0 === $value ) {
				unset( $args[ $key ] );
				continue;
			}
			if ( isset( $defaults[ $key ] ) && (string) $defaults[ $key ] === (string) $value ) {
				unset( $args[ $key ] );
			}
		}

		return WR_Admin::url( $page, $args );
	}

	/**
	 * Renders the table card.
	 */
	public static function render( $config ) {
		$id       = $config['id'];
		$label    = $config['label'];
		$rows     = $config['rows'];
		$total    = (int) $config['total'];
		$page_no  = isset( $config['page_no'] ) ? (int) $config['page_no'] : 1;
		$pag      = isset( $config['pagination'] ) ? $config['pagination'] : null;
		$sort     = $config['sort'];
		$dir      = $config['dir'];
		$base     = $config['base'];
		$search   = isset( $config['search'] ) ? $config['search'] : array( 'q' => '', 'value' => '', 'placeholder' => 'Search' );
		$filters  = isset( $config['filters'] ) ? $config['filters'] : array();
		$columns  = $config['columns'];
		$empty    = isset( $config['empty'] ) ? $config['empty'] : array();

		// The query string kept on every link and form, so state survives navigation.
		$keep = $base;
		if ( '' !== $search['value'] ) {
			$keep['wr_q'] = $search['value'];
		}
		foreach ( $filters as $filter ) {
			if ( '' !== $filter['value'] ) {
				$keep[ $filter['name'] ] = $filter['value'];
			}
		}
		if ( '' !== $sort ) {
			$keep['wr_sort'] = $sort;
			$keep['wr_dir']  = $dir;
		}

		$is_filtered = '' !== $search['value'];
		foreach ( $filters as $filter ) {
			if ( '' !== $filter['value'] ) {
				$is_filtered = true;
			}
		}
		// A quick-filter pill counts as an active filter too.
		$has_active_pill = false;
		foreach ( isset( $config['quick'] ) ? $config['quick'] : array() as $pill ) {
			if ( ! empty( $pill['active'] ) ) {
				$has_active_pill = true;
				$is_filtered     = true;
			}
		}
		// Reset only shows when something is actually narrowing the list.
		$show_reset = $is_filtered;

		// Reset goes back to the default view: no search, no filters, no quick pill,
		// and the default sort. Only the page slug is kept.
		$reset_url = self::url( $config['page'], array() );

		// Switching a filter, a search or a sort starts again at page 1.
		$filter_form_action = self::url( $config['page'], $base );

		// The toolbar shows when there is a search box, filters or quick pills.
		$show_search  = isset( $search['show'] ) ? (bool) $search['show'] : true;
		$quick        = isset( $config['quick'] ) ? $config['quick'] : array();
		$show_toolbar = $show_search || $filters || $quick;
		?>
		<section class="wr-card wr-table-card" id="<?php echo esc_attr( $id ); ?>">
			<?php if ( $show_toolbar ) : ?>
				<div class="wr-table__toolbar">
					<?php if ( $show_search ) : ?>
						<form class="wr-table__search" method="get" action="<?php echo esc_url( $filter_form_action ); ?>" role="search">
							<label class="screen-reader-text" for="<?php echo esc_attr( $id . '-q' ); ?>"><?php echo esc_html( $search['label'] ?? 'Search' ); ?></label>
							<span class="wr-table__search-icon" aria-hidden="true"><?php wr_the_icon( 'search', 16 ); ?></span>
							<input
								class="wr-table__search-input"
								id="<?php echo esc_attr( $id . '-q' ); ?>"
								type="search"
								name="wr_q"
								value="<?php echo esc_attr( $search['value'] ); ?>"
								placeholder="<?php echo esc_attr( $search['placeholder'] ); ?>"
								autocomplete="off"
								data-wr-table-search
							>
							<?php foreach ( $base as $key => $value ) : ?>
								<input type="hidden" name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( $value ); ?>">
							<?php endforeach; ?>
							<?php foreach ( $filters as $filter ) : ?>
								<?php if ( '' !== $filter['value'] ) : ?>
									<input type="hidden" name="<?php echo esc_attr( $filter['name'] ); ?>" value="<?php echo esc_attr( $filter['value'] ); ?>">
								<?php endif; ?>
							<?php endforeach; ?>
							<?php if ( '' !== $sort ) : ?>
								<input type="hidden" name="wr_sort" value="<?php echo esc_attr( $sort ); ?>">
								<input type="hidden" name="wr_dir" value="<?php echo esc_attr( $dir ); ?>">
							<?php endif; ?>
							<button type="submit" class="wr-table__search-btn" aria-label="Search"><?php wr_the_icon( 'arrow-right', 15 ); ?></button>
						</form>
					<?php endif; ?>

					<?php if ( $quick ) : ?>
						<nav class="wr-table__quick" aria-label="Quick filters">
							<?php foreach ( $quick as $pill ) : ?>
								<a class="wr-pill<?php echo ! empty( $pill['active'] ) ? ' is-active' : ''; ?>" href="<?php echo esc_url( ! empty( $pill['active'] ) ? $pill['active_url'] : $pill['url'] ); ?>"<?php echo ! empty( $pill['active'] ) ? ' aria-current="true"' : ''; ?>>
									<span><?php echo esc_html( $pill['label'] ); ?></span>
									<?php if ( isset( $pill['count'] ) && null !== $pill['count'] ) : ?>
										<span class="wr-pill__count"><?php echo esc_html( $pill['count'] ); ?></span>
									<?php endif; ?>
								</a>
							<?php endforeach; ?>
						</nav>
					<?php endif; ?>

					<?php if ( $filters ) : ?>
						<?php
						$active_count = 0;
						foreach ( $filters as $filter ) {
							if ( '' !== $filter['value'] ) {
								$active_count++;
							}
						}
						?>
						<form class="wr-table__filters" method="get" action="<?php echo esc_url( $filter_form_action ); ?>" aria-label="Filter the list">
							<?php foreach ( $base as $key => $value ) : ?>
								<input type="hidden" name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( $value ); ?>">
							<?php endforeach; ?>
							<?php if ( '' !== $search['value'] ) : ?>
								<input type="hidden" name="wr_q" value="<?php echo esc_attr( $search['value'] ); ?>">
							<?php endif; ?>
							<?php if ( '' !== $sort ) : ?>
								<input type="hidden" name="wr_sort" value="<?php echo esc_attr( $sort ); ?>">
								<input type="hidden" name="wr_dir" value="<?php echo esc_attr( $dir ); ?>">
							<?php endif; ?>

							<details class="wr-table__filterbox" data-wr-filterbox>
								<summary class="wr-table__filterbtn<?php echo $active_count ? ' is-active' : ''; ?>">
									<?php wr_the_icon( 'filter', 15 ); ?>
									<span>Filters</span>
									<?php if ( $active_count ) : ?>
										<span class="wr-table__filtercount"><?php echo esc_html( $active_count ); ?></span>
									<?php endif; ?>
									<?php wr_the_icon( 'chevron-down', 14 ); ?>
								</summary>

								<div class="wr-table__filterpanel">
									<div class="wr-table__filterpanel-head">
										<span>Filter</span>
										<a class="wr-table__filterclear<?php echo $active_count ? '' : ' is-disabled'; ?>" href="<?php echo esc_url( $reset_url ); ?>">Clear all</a>
									</div>

									<?php foreach ( $filters as $filter ) : ?>
										<label class="wr-table__filterfield">
											<span class="wr-table__filterfield-label"><?php echo esc_html( $filter['label'] ); ?></span>
											<span class="wr-table__filterfield-control">
												<select class="wr-table__select" name="<?php echo esc_attr( $filter['name'] ); ?>">
													<?php foreach ( $filter['options'] as $value => $option_label ) : ?>
														<option value="<?php echo esc_attr( $value ); ?>"<?php selected( (string) $filter['value'], (string) $value ); ?>><?php echo esc_html( $option_label ); ?></option>
													<?php endforeach; ?>
												</select>
											</span>
										</label>
									<?php endforeach; ?>

									<div class="wr-table__filterpanel-actions">
										<button type="submit" class="wr-btn wr-btn--primary wr-btn--sm">Apply filters</button>
									</div>
								</div>
							</details>
						</form>
					<?php endif; ?>

					<?php if ( $show_reset ) : ?>
						<a class="wr-table__reset" href="<?php echo esc_url( $reset_url ); ?>">
							<?php wr_the_icon( 'x', 13 ); ?>
							Reset
						</a>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<?php if ( $total < 1 ) : ?>
				<div class="wr-empty">
					<?php if ( ! empty( $empty['icon'] ) ) : ?>
						<span class="wr-empty__icon"><?php wr_the_icon( $empty['icon'], 20 ); ?></span>
					<?php endif; ?>
					<p><?php echo esc_html( $is_filtered ? ( $empty['no_results'] ?? 'No results match your search.' ) : ( $empty['title'] ?? 'Nothing here yet.' ) ); ?></p>
					<?php if ( $is_filtered ) : ?>
						<a class="wr-btn wr-btn--secondary" href="<?php echo esc_url( $reset_url ); ?>">Clear search and filters</a>
					<?php else : ?>
						<?php if ( ! empty( $empty['hint'] ) ) : ?>
							<p class="wr-muted"><?php echo esc_html( $empty['hint'] ); ?></p>
						<?php endif; ?>
						<?php if ( ! empty( $empty['action'] ) ) : ?>
							<a class="wr-btn wr-btn--secondary" href="<?php echo esc_url( $empty['action']['url'] ); ?>"><?php echo esc_html( $empty['action']['label'] ); ?></a>
						<?php endif; ?>
					<?php endif; ?>
				</div>
			<?php else : ?>
				<div class="wr-table-wrap">
					<table class="wr-table wr-table--rows wr-table--stack" aria-label="<?php echo esc_attr( $label ); ?>">
						<thead>
							<tr>
								<?php foreach ( $columns as $column ) : ?>
									<?php
									$key       = isset( $column['key'] ) ? $column['key'] : '';
									$sortable  = ! empty( $column['sort'] ) && '' !== $key;
									$is_sorted = $sortable && $sort === $key;
									$th_class  = isset( $column['class'] ) ? $column['class'] : '';
									$aria_sort = $is_sorted ? ( 'asc' === $dir ? 'ascending' : 'descending' ) : '';
									?>
									<th scope="col" class="<?php echo esc_attr( $th_class ); ?>"<?php echo $aria_sort ? ' aria-sort="' . esc_attr( $aria_sort ) . '"' : ''; ?>>
										<?php if ( $sortable ) : ?>
											<?php
											$next_dir = $is_sorted && 'asc' === $dir ? 'desc' : 'asc';
											$sort_url = self::url(
												$config['page'],
												$keep,
												array(
													'wr_sort' => $key,
													'wr_dir'  => $next_dir,
												)
											);
											?>
											<a class="wr-table__sort<?php echo $is_sorted ? ' is-sorted is-' . esc_attr( $dir ) : ''; ?>" href="<?php echo esc_url( $sort_url ); ?>">
												<span><?php echo esc_html( $column['label'] ); ?></span>
												<span class="wr-table__sort-icon" aria-hidden="true"><?php wr_the_icon( 'chevrons-up-down', 13 ); ?></span>
											</a>
										<?php elseif ( ! empty( $column['label_html'] ) ) : ?>
											<?php echo $column['label']; // phpcs:ignore WordPress.Security.EscapeOutput -- static markup set by the view. ?>
										<?php else : ?>
											<?php echo esc_html( $column['label'] ); ?>
										<?php endif; ?>
									</th>
								<?php endforeach; ?>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $rows as $row ) : ?>
								<tr>
									<?php foreach ( $columns as $column ) : ?>
										<?php
										$class = isset( $column['class'] ) ? $column['class'] : '';
										$label = isset( $column['label'] ) ? $column['label'] : '';
										?>
										<td class="<?php echo esc_attr( $class ); ?>"<?php echo $label && false === strpos( $class, 'wr-table__actions' ) ? ' data-label="' . esc_attr( $label ) . '"' : ''; ?>>
											<?php echo call_user_func( $column['render'], $row ); // phpcs:ignore WordPress.Security.EscapeOutput -- the column renderer escapes its own output. ?>
										</td>
									<?php endforeach; ?>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>

				<?php if ( $pag && $pag['pages'] > 1 ) : ?>
					<nav class="wr-table__foot" aria-label="Pagination">
						<?php if ( $pag['prev'] ) : ?>
							<a class="wr-pager__btn" href="<?php echo esc_url( self::url( $config['page'], $keep, array( 'wr_page' => $pag['prev'] ) ) ); ?>" rel="prev">
								<?php wr_the_icon( 'chevron-left', 15 ); ?>
								<span>Previous</span>
							</a>
						<?php else : ?>
							<span class="wr-pager__btn is-disabled" aria-disabled="true">
								<?php wr_the_icon( 'chevron-left', 15 ); ?>
								<span>Previous</span>
							</span>
						<?php endif; ?>

						<div class="wr-pager">
							<?php foreach ( $pag['items'] as $item ) : ?>
								<?php if ( 'text' === $item['type'] ) : ?>
									<span class="wr-pager__text"><?php echo esc_html( $item['label'] ); ?></span>
								<?php elseif ( 'gap' === $item['type'] ) : ?>
									<span class="wr-pager__gap" aria-hidden="true">…</span>
								<?php elseif ( $item['active'] ) : ?>
									<span class="wr-pager__page is-active" aria-current="page"><?php echo esc_html( $item['label'] ); ?></span>
								<?php else : ?>
									<a class="wr-pager__page" href="<?php echo esc_url( self::url( $config['page'], $keep, array( 'wr_page' => $item['page'] ) ) ); ?>" aria-label="<?php echo esc_attr( 'Page ' . $item['page'] ); ?>"><?php echo esc_html( $item['label'] ); ?></a>
								<?php endif; ?>
							<?php endforeach; ?>
						</div>

						<?php if ( $pag['next'] ) : ?>
							<a class="wr-pager__btn" href="<?php echo esc_url( self::url( $config['page'], $keep, array( 'wr_page' => $pag['next'] ) ) ); ?>" rel="next">
								<span>Next</span>
								<?php wr_the_icon( 'chevron-right', 15 ); ?>
							</a>
						<?php else : ?>
							<span class="wr-pager__btn is-disabled" aria-disabled="true">
								<span>Next</span>
								<?php wr_the_icon( 'chevron-right', 15 ); ?>
							</span>
						<?php endif; ?>
					</nav>
				<?php endif; ?>
			<?php endif; ?>
		</section>
		<?php
	}
}
