/**
 * Rentals dashboard behaviour.
 *
 * - Colour theme: sets data-wr-theme on <html> before first paint (this script
 *   runs in the footer, so the inline bootstrap in WR_Admin::render_header()
 *   handles the first paint and this file takes over the toggle).
 * - Account menu: closes when clicking outside or pressing Escape.
 * - Mobile navigation: the sidebar slides in over a scrim.
 * - Revenue chart: Monthly / Quarterly toggle (data comes from wrAdmin.chart).
 * - Global search: a small command palette over pages, customers and workspaces.
 * - Reservation form: suggests the amount from the workspace rate and dates.
 * - Confirm destructive buttons.
 */
( function () {
	'use strict';

	var THEME_KEY = 'wr-theme';
	var root = document.documentElement;

	/* -----------------------------------------------------------------
	 * Colour theme
	 * -------------------------------------------------------------- */

	function currentTheme() {
		return root.getAttribute( 'data-wr-theme' ) === 'dark' ? 'dark' : 'light';
	}

	function applyTheme( theme ) {
		root.setAttribute( 'data-wr-theme', theme );
		try {
			window.localStorage.setItem( THEME_KEY, theme );
		} catch ( e ) {}
		document.querySelectorAll( '[data-wr-theme-toggle]' ).forEach( function ( btn ) {
			btn.setAttribute( 'aria-pressed', theme === 'dark' ? 'true' : 'false' );
			btn.setAttribute( 'title', theme === 'dark' ? 'Switch to light theme' : 'Switch to dark theme' );
		} );
	}

	// Keep the toggle in sync when the OS preference changes and the user hasn't chosen.
	document.querySelectorAll( '[data-wr-theme-toggle]' ).forEach( function ( btn ) {
		btn.addEventListener( 'click', function () {
			applyTheme( currentTheme() === 'dark' ? 'light' : 'dark' );
		} );
	} );
	applyTheme( currentTheme() );

	/* -----------------------------------------------------------------
	 * Account menu (details/summary)
	 * -------------------------------------------------------------- */

	document.querySelectorAll( '[data-wr-menu]' ).forEach( function ( menu ) {
		menu.addEventListener( 'toggle', function () {
			if ( ! menu.open ) {
				return;
			}
			document.querySelectorAll( '[data-wr-menu]' ).forEach( function ( other ) {
				if ( other !== menu ) {
					other.open = false;
				}
			} );
		} );
	} );

	document.addEventListener( 'click', function ( event ) {
		document.querySelectorAll( '[data-wr-menu][open], [data-wr-filterbox][open]' ).forEach( function ( menu ) {
			if ( ! menu.contains( event.target ) ) {
				menu.open = false;
			}
		} );
	} );

	/* -----------------------------------------------------------------
	 * Mobile navigation
	 * -------------------------------------------------------------- */

	var shell = document.querySelector( '[data-wr-shell]' );
	var toggle = document.querySelector( '[data-wr-menu-toggle]' );
	var scrim = document.querySelector( '[data-wr-scrim]' );

	function setNav( open ) {
		if ( ! shell ) {
			return;
		}
		shell.classList.toggle( 'is-nav-open', open );
		if ( scrim ) {
			scrim.hidden = ! open;
		}
		if ( toggle ) {
			toggle.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		}
		document.body.style.overflow = open ? 'hidden' : '';
	}

	if ( toggle ) {
		toggle.addEventListener( 'click', function () {
			setNav( ! shell.classList.contains( 'is-nav-open' ) );
		} );
	}
	if ( scrim ) {
		scrim.addEventListener( 'click', function () {
			setNav( false );
		} );
	}

	/* -----------------------------------------------------------------
	 * Escape closes anything floating
	 * -------------------------------------------------------------- */

	document.addEventListener( 'keydown', function ( event ) {
		if ( event.key === 'Escape' ) {
			document.querySelectorAll( '[data-wr-menu][open], [data-wr-filterbox][open]' ).forEach( function ( m ) {
				m.open = false;
			} );
			if ( shell && shell.classList.contains( 'is-nav-open' ) ) {
				setNav( false );
			}
			if ( searchPanel ) {
				closeSearch();
			}
		}
		// Cmd/Ctrl + K opens the search palette from anywhere on the page.
		if ( ( event.metaKey || event.ctrlKey ) && ( event.key === 'k' || event.key === 'K' ) ) {
			if ( searchInput ) {
				event.preventDefault();
				searchInput.focus();
				searchInput.select();
			}
		}
	} );

	/* -----------------------------------------------------------------
	 * Revenue chart: Monthly / Quarterly toggle
	 * -------------------------------------------------------------- */

	var chart = document.querySelector( '[data-wr-chart]' );
	var chartData = window.wrAdmin && window.wrAdmin.chart ? window.wrAdmin.chart : null;

	if ( chart && chartData && Array.isArray( chartData.series ) ) {
		var bars = chart.querySelector( '[data-wr-chart-bars]' );
		var totalEl = chart.querySelector( '[data-wr-chart-total]' );
		var peakEl = chart.querySelector( '.wr-chart__peak' );
		var segButtons = chart.querySelectorAll( '[data-wr-chart-mode]' );
		var currency = ( window.wrAdmin && window.wrAdmin.currency ) || '';
		var mode = 'monthly';

		var getSeries = function () {
			return mode === 'quarterly' && chartData.quarterly ? chartData.quarterly : chartData.series;
		};

		var formatMoney = function ( value ) {
			var abs = Math.abs( value );
			if ( abs >= 1000000 ) {
				return currency + ( value / 1000000 ).toFixed( abs >= 10000000 ? 0 : 1 ).replace( /\.0$/, '' ) + 'M';
			}
			if ( abs >= 1000 ) {
				var k = value / 1000;
				return currency + ( k >= 100 ? Math.round( k ) : k.toFixed( k >= 10 ? 0 : 1 ) ).toString().replace( /\.0$/, '' ) + 'k';
			}
			return currency + Math.round( value ).toLocaleString( 'en-US' );
		};

		var renderChart = function () {
			var series = getSeries();
			var max = 0;
			var total = 0;
			series.forEach( function ( point ) {
				max = Math.max( max, point.value );
				total += point.value;
			} );
			max = Math.max( max, 1 );

			var last = series.length - 1;
			bars.innerHTML = '';

			series.forEach( function ( point, index ) {
				var col = document.createElement( 'button' );
				col.type = 'button';
				col.className = 'wr-chart__col' + ( index === last ? ' is-current' : '' );
				col.setAttribute( 'aria-label', point.label + ': ' + formatMoney( point.value ) );

				var heightPct = Math.max( 3, Math.round( ( point.value / max ) * 100 ) );

				var track = document.createElement( 'span' );
				track.className = 'wr-chart__track';

				var bar = document.createElement( 'span' );
				bar.className = 'wr-chart__bar' + ( point.value <= 0 ? ' is-empty' : '' );
				bar.style.height = heightPct + '%';
				bar.style.animationDelay = index * 35 + 'ms';

				var tip = document.createElement( 'span' );
				tip.className = 'wr-chart__tip';
				tip.innerHTML = '<span>' + escapeHtml( formatMoney( point.value ) ) + '</span><small>' + escapeHtml( point.label ) + '</small>';

				track.appendChild( bar );
				track.appendChild( tip );

				var label = document.createElement( 'span' );
				label.className = 'wr-chart__label';
				label.textContent = point.short;

				col.appendChild( track );
				col.appendChild( label );
				bars.appendChild( col );
			} );

			if ( totalEl ) {
				totalEl.textContent = formatMoney( total );
			}
			if ( peakEl ) {
				peakEl.textContent = formatMoney( max );
			}
		};

		var setMode = function ( next ) {
			if ( next === mode ) {
				return;
			}
			mode = next;
			segButtons.forEach( function ( btn ) {
				btn.setAttribute( 'aria-pressed', btn.getAttribute( 'data-wr-chart-mode' ) === mode ? 'true' : 'false' );
			} );
			renderChart();
		};

		segButtons.forEach( function ( btn ) {
			btn.addEventListener( 'click', function () {
				setMode( btn.getAttribute( 'data-wr-chart-mode' ) );
			} );
		} );

		// The server already rendered the bars; only redraw when switching modes.
		if ( ! bars.children.length ) {
			renderChart();
		}
	}

	/* -----------------------------------------------------------------
	 * Global search palette
	 * -------------------------------------------------------------- */

	var search = document.querySelector( '[data-wr-search]' );
	var searchInput = search ? search.querySelector( '[data-wr-search-input]' ) : null;
	var searchPanel = search ? search.querySelector( '[data-wr-search-panel]' ) : null;

	var escapeHtml = function ( value ) {
		return String( value ).replace( /[&<>"']/g, function ( c ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ];
		} );
	};

	function closeSearch() {
		if ( ! searchPanel ) {
			return;
		}
		searchPanel.hidden = true;
		searchPanel.innerHTML = '';
	}

	if ( search && searchInput && searchPanel ) {
		var index = window.wrAdmin && window.wrAdmin.index ? window.wrAdmin.index : [];
		var selected = -1;

		var renderSearch = function ( query ) {
			var q = query.trim().toLowerCase();
			selected = -1;

			if ( q.length < 2 ) {
				searchPanel.hidden = true;
				searchPanel.innerHTML = '';
				return;
			}

			var results = [];
			index.forEach( function ( item ) {
				var haystack = ( item.title + ' ' + ( item.sub || '' ) ).toLowerCase();
				if ( haystack.indexOf( q ) !== -1 ) {
					results.push( item );
				}
			} );

			// Group by type, pages first.
			var groups = { page: [], customer: [], workspace: [], reservation: [] };
			results.forEach( function ( item ) {
				if ( groups[ item.type ] ) {
					groups[ item.type ].push( item );
				}
			} );

			var labels = { page: 'Pages', customer: 'Customers', workspace: 'Workspaces', reservation: 'Reservations' };
			var html = '';
			Object.keys( groups ).forEach( function ( type ) {
				if ( ! groups[ type ].length ) {
					return;
				}
				html += '<div class="wr-search__group">' + escapeHtml( labels[ type ] ) + '</div>';
				groups[ type ].slice( 0, 6 ).forEach( function ( item ) {
					html += '<a class="wr-search__item" href="' + escapeHtml( item.url ) + '" role="option">' +
						'<span class="wr-search__item-icon" aria-hidden="true">' + escapeHtml( ( item.title || '?' ).charAt( 0 ).toUpperCase() ) + '</span>' +
						'<span class="wr-search__item-text"><span class="wr-search__item-title">' + escapeHtml( item.title ) + '</span>' +
						( item.sub ? '<span class="wr-search__item-sub">' + escapeHtml( item.sub ) + '</span>' : '' ) +
						'</span></a>';
				} );
			} );

			searchPanel.innerHTML = html || '<div class="wr-search__empty">' + escapeHtml( ( window.wrAdmin && window.wrAdmin.i18n && window.wrAdmin.i18n.noResults ) || 'No results.' ) + '</div>';
			searchPanel.hidden = false;
		};

		var moveSelection = function ( delta ) {
			var items = Array.prototype.slice.call( searchPanel.querySelectorAll( '.wr-search__item' ) );
			if ( ! items.length ) {
				return;
			}
			items.forEach( function ( item ) { item.setAttribute( 'aria-selected', 'false' ); } );
			selected = ( selected + delta + items.length ) % items.length;
			items[ selected ].setAttribute( 'aria-selected', 'true' );
			items[ selected ].scrollIntoView( { block: 'nearest' } );
		};

		searchInput.addEventListener( 'input', function () {
			renderSearch( searchInput.value );
		} );

		searchInput.addEventListener( 'focus', function () {
			if ( searchInput.value.trim().length >= 2 ) {
				renderSearch( searchInput.value );
			}
		} );

		searchInput.addEventListener( 'keydown', function ( event ) {
			if ( searchPanel.hidden ) {
				return;
			}
			if ( event.key === 'ArrowDown' ) {
				event.preventDefault();
				moveSelection( 1 );
			} else if ( event.key === 'ArrowUp' ) {
				event.preventDefault();
				moveSelection( -1 );
			} else if ( event.key === 'Enter' ) {
				var items = searchPanel.querySelectorAll( '.wr-search__item' );
				if ( items.length ) {
					event.preventDefault();
					items[ selected >= 0 ? selected : 0 ].click();
				}
			}
		} );

		document.addEventListener( 'click', function ( event ) {
			if ( ! search.contains( event.target ) ) {
				closeSearch();
			}
		} );
	}

	/* -----------------------------------------------------------------
	 * Reservation form: suggest the amount
	 * -------------------------------------------------------------- */

	var form = document.querySelector( '[data-reservation-form]' );
	if ( ! form || ! window.wrAdmin ) {
		// Still wire up the confirm buttons below.
	} else {
		var workspaceEl = form.querySelector( '#wr-workspace' );
		var typeEl = form.querySelector( '#wr-type' );
		var startEl = form.querySelector( '#wr-start' );
		var endEl = form.querySelector( '#wr-end' );
		var amountEl = form.querySelector( '#wr-amount' );
		var hintEl = form.querySelector( '#wr-rate-hint' );

		if ( workspaceEl && typeEl && startEl && endEl && amountEl && hintEl ) {
			// Editing an existing reservation starts "touched" so a custom quote is never overwritten.
			var touched = amountEl.value.trim() !== '';

			var parseDate = function ( value ) {
				if ( ! /^\d{4}-\d{2}-\d{2}$/.test( value ) ) {
					return null;
				}
				var parts = value.split( '-' ).map( Number );
				var date = new Date( parts[ 0 ], parts[ 1 ] - 1, parts[ 2 ] );
				return isNaN( date.getTime() ) ? null : date;
			};

			// Mirrors WR_Reservations::units(): inclusive days, whole months with a minimum of 1.
			var units = function ( type, start, end ) {
				if ( type === 'day' ) {
					return Math.round( ( end - start ) / 86400000 ) + 1;
				}
				var months = ( end.getFullYear() - start.getFullYear() ) * 12 + ( end.getMonth() - start.getMonth() );
				if ( end.getDate() < start.getDate() ) {
					months -= 1;
				}
				return Math.max( 1, months );
			};

			var money = function ( value ) {
				return ( window.wrAdmin.currency || '' ) + value.toLocaleString( 'en-US', { maximumFractionDigits: 2 } );
			};

			var update = function () {
				var workspace = window.wrAdmin.workspaces[ workspaceEl.value ] || null;
				var type = typeEl.value;
				var rate = 0;

				if ( workspace ) {
					var rates = [];
					if ( workspace.day > 0 ) {
						rates.push( money( workspace.day ) + ' / day' );
					}
					if ( workspace.month > 0 ) {
						rates.push( money( workspace.month ) + ' / month' );
					}
					rate = type === 'day' ? workspace.day : workspace.month;
					hintEl.textContent = rates.join( ' · ' ) + ( rate > 0 ? '' : ' — no ' + ( type === 'day' ? 'daily' : 'monthly' ) + ' rate set for this workspace' );
					hintEl.classList.toggle( 'is-error', rate <= 0 );
				} else {
					hintEl.textContent = '';
					hintEl.classList.remove( 'is-error' );
				}

				if ( ! touched ) {
					var start = parseDate( startEl.value );
					var end = parseDate( endEl.value );
					if ( rate > 0 && start && end && end >= start ) {
						amountEl.value = String( Math.round( rate * units( type, start, end ) * 100 ) / 100 );
					} else {
						amountEl.value = '';
					}
				}
			};

			// Keep the end date on or after the start date.
			startEl.addEventListener( 'change', function () {
				if ( startEl.value ) {
					endEl.min = startEl.value;
					if ( endEl.value && endEl.value < startEl.value ) {
						endEl.value = startEl.value;
					}
				}
				update();
			} );

			[ workspaceEl, typeEl, endEl ].forEach( function ( el ) {
				el.addEventListener( 'change', update );
			} );

			amountEl.addEventListener( 'input', function () {
				touched = amountEl.value.trim() !== '';
			} );

			update();
		}
	}

	/* -----------------------------------------------------------------
	 * Table search: submit the GET form after typing stops
	 * -------------------------------------------------------------- */

	document.querySelectorAll( '[data-wr-table-search]' ).forEach( function ( input ) {
		var form = input.form;
		if ( ! form ) {
			return;
		}
		var timer = 0;
		var last = input.value;

		input.addEventListener( 'input', function () {
			window.clearTimeout( timer );
			timer = window.setTimeout( function () {
				if ( input.value === last ) {
					return;
				}
				last = input.value;
				// Empty the page number so a new search starts at page 1.
				var pageInput = form.querySelector( 'input[name="wr_page"]' );
				if ( pageInput ) {
					pageInput.remove();
				}
				form.submit();
			}, 400 );
		} );

		// Enter submits straight away; cancel the pending timer.
		input.addEventListener( 'keydown', function ( event ) {
			if ( event.key === 'Enter' ) {
				window.clearTimeout( timer );
			}
		} );
	} );

	/* -----------------------------------------------------------------
	 * Confirm destructive buttons
	 * -------------------------------------------------------------- */

	document.querySelectorAll( '.wr-admin form' ).forEach( function ( f ) {
		f.addEventListener( 'submit', function ( event ) {
			var button = event.submitter || f.querySelector( 'button[type="submit"]' );
			var message = button ? button.getAttribute( 'data-confirm' ) : null;
			if ( message && ! window.confirm( message ) ) {
				event.preventDefault();
			}
		} );
	} );
}() );
