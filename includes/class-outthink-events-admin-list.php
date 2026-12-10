<?php
/**
 * The Events list in the admin (Events → All Events).
 *
 * Adds columns for every event field, sorting by event date, venue and
 * location, "Upcoming" and "Past" views, a category filter, and the event
 * fields in Quick Edit. Quick Edit saves through the same handler as the
 * editor box (Outthink_Events::save_postdata()).
 *
 * @package OutthinkEvents
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin list table for events.
 */
class Outthink_Events_Admin_List {

	const TYPE = Outthink_Events::POST_TYPE;

	/** Query var for the Upcoming / Past views. */
	const WHEN = 'ot_when';

	public function __construct() {
		if ( ! is_admin() ) {
			return;
		}
		add_filter( 'manage_' . self::TYPE . '_posts_columns', array( $this, 'columns' ) );
		add_action( 'manage_' . self::TYPE . '_posts_custom_column', array( $this, 'column_content' ), 10, 2 );
		add_filter( 'manage_edit-' . self::TYPE . '_sortable_columns', array( $this, 'sortable_columns' ) );
		add_action( 'pre_get_posts', array( $this, 'sort_and_filter' ) );
		add_filter( 'views_edit-' . self::TYPE, array( $this, 'views' ) );
		add_action( 'restrict_manage_posts', array( $this, 'category_filter' ), 10, 2 );
		add_action( 'quick_edit_custom_box', array( $this, 'quick_edit_fields' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/* ---------------------------------------------------------------------
	 * Columns
	 * ------------------------------------------------------------------ */

	/**
	 * @param array $columns Default columns.
	 * @return array
	 */
	public function columns( $columns ) {
		$new = array();
		foreach ( $columns as $key => $label ) {
			if ( 'title' === $key ) {
				$new['ot_event_date'] = __( 'Event Date', 'outthink-events' );
				$new[ $key ]          = __( 'Event', 'outthink-events' );
				$new['ot_time']       = __( 'Time', 'outthink-events' );
				$new['ot_venue']      = __( 'Venue', 'outthink-events' );
				$new['ot_location']   = __( 'Location', 'outthink-events' );
				$new['ot_link_to']    = __( 'Details Link', 'outthink-events' );
				continue;
			}
			if ( 'date' === $key ) {
				$label = __( 'Published', 'outthink-events' );
			}
			$new[ $key ] = $label;
		}
		return $new;
	}

	/**
	 * @param string $column  Column key.
	 * @param int    $post_id Event ID.
	 */
	public function column_content( $column, $post_id ) {
		switch ( $column ) {
			case 'ot_event_date':
				$timestamp = (int) get_post_meta( $post_id, 'ot_e_date', true );
				$start     = (int) get_post_meta( $post_id, 'ot_e_start_date', true );
				$multiday  = $start && $timestamp && $start < $timestamp;
				if ( ! $timestamp ) {
					echo '<span class="ot-events-missing">' . esc_html__( 'No date', 'outthink-events' ) . '</span>';
				} else {
					$past = $timestamp < Outthink_Events::today();
					if ( $past ) {
						$note = __( 'Past', 'outthink-events' );
					} elseif ( $multiday ) {
						/* translators: %d: number of days */
						$note = sprintf( __( '%d days', 'outthink-events' ), (int) round( ( $timestamp - $start ) / DAY_IN_SECONDS ) + 1 );
					} else {
						$note = wp_date( 'l', $timestamp, new DateTimeZone( 'UTC' ) );
					}
					printf(
						'<time datetime="%1$s" class="%2$s"><strong>%3$s</strong><br>%4$s</time>',
						esc_attr( gmdate( 'Y-m-d', $multiday ? $start : $timestamp ) ),
						$past ? 'ot-events-past' : '',
						esc_html( Outthink_Events::date_range( $start, $timestamp )['label'] ),
						esc_html( $note )
					);
				}
				// Current values for Quick Edit (read by assets/js/ot-events-admin-list.js).
				printf(
					'<div class="hidden ot-events-inline-data" data-venue="%1$s" data-location="%2$s" data-date="%3$s" data-time="%4$s" data-link="%5$s" data-link-to="%6$s" data-start-date="%7$s"></div>',
					esc_attr( get_post_meta( $post_id, 'ot_e_venue', true ) ),
					esc_attr( get_post_meta( $post_id, 'ot_e_location', true ) ),
					esc_attr( $timestamp ? wp_date( 'F j, Y', $timestamp, new DateTimeZone( 'UTC' ) ) : '' ),
					esc_attr( get_post_meta( $post_id, 'ot_e_time', true ) ),
					esc_attr( get_post_meta( $post_id, 'ot_e_link', true ) ),
					esc_attr( Outthink_Events::get_link_to( $post_id ) ),
					esc_attr( $multiday ? wp_date( 'F j, Y', $start, new DateTimeZone( 'UTC' ) ) : '' )
				);
				break;

			case 'ot_time':
				self::text_or_dash( get_post_meta( $post_id, 'ot_e_time', true ) );
				break;

			case 'ot_venue':
				self::text_or_dash( get_post_meta( $post_id, 'ot_e_venue', true ) );
				break;

			case 'ot_location':
				self::text_or_dash( get_post_meta( $post_id, 'ot_e_location', true ) );
				break;

			case 'ot_link_to':
				$link    = (string) get_post_meta( $post_id, 'ot_e_link', true );
				$link_to = Outthink_Events::get_link_to( $post_id );
				if ( Outthink_Events_Privacy::is_private( $post_id ) ) {
					echo '<span class="ot-events-badge">' . esc_html__( 'Private: no link', 'outthink-events' ) . '</span>';
				} elseif ( 'none' === $link_to ) {
					echo '<span class="ot-events-badge">' . esc_html__( 'No link', 'outthink-events' ) . '</span>';
				} elseif ( 'venue' === $link_to ) {
					esc_html_e( 'Venue link', 'outthink-events' );
				} else {
					esc_html_e( 'Event page', 'outthink-events' );
				}
				if ( $link ) {
					printf(
						'<br><a href="%1$s" target="_blank" rel="noopener" class="ot-events-url" title="%1$s">%2$s</a>',
						esc_url( $link ),
						esc_html( wp_parse_url( $link, PHP_URL_HOST ) ? wp_parse_url( $link, PHP_URL_HOST ) : $link )
					);
				}
				break;
		}
	}

	/**
	 * @param mixed $value Text.
	 */
	private static function text_or_dash( $value ) {
		echo '' !== (string) $value ? esc_html( $value ) : '<span aria-hidden="true">—</span>';
	}

	/**
	 * @param array $columns Sortable columns.
	 * @return array
	 */
	public function sortable_columns( $columns ) {
		$columns['ot_event_date'] = array( 'ot_event_date', true );
		$columns['ot_venue']      = 'ot_venue';
		$columns['ot_location']   = 'ot_location';
		return $columns;
	}

	/* ---------------------------------------------------------------------
	 * Sorting, views and filters
	 * ------------------------------------------------------------------ */

	/**
	 * Sort by event date by default and apply the Upcoming / Past views.
	 *
	 * @param WP_Query $query Query.
	 */
	public function sort_and_filter( $query ) {
		global $pagenow;
		if ( 'edit.php' !== $pagenow || ! $query->is_main_query() || self::TYPE !== $query->get( 'post_type' ) ) {
			return;
		}

		$when    = self::current_view();
		$orderby = $query->get( 'orderby' );
		$order   = strtoupper( (string) $query->get( 'order' ) );

		// Upcoming / Past go by the end date; the list is sorted by start date.
		$meta_query = array();
		if ( 'upcoming' === $when ) {
			$meta_query['event_date']  = self::date_clause( '>=' );
			$meta_query['event_start'] = array(
				'key'     => 'ot_e_start_date',
				'compare' => 'EXISTS',
				'type'    => 'NUMERIC',
			);
		} elseif ( 'past' === $when ) {
			$meta_query['event_date']  = self::date_clause( '<' );
			$meta_query['event_start'] = array(
				'key'     => 'ot_e_start_date',
				'compare' => 'EXISTS',
				'type'    => 'NUMERIC',
			);
		} else {
			// Keep undated events in the list while still sorting by date.
			$meta_query = array(
				'relation'    => 'OR',
				'event_start' => array(
					'key'     => 'ot_e_start_date',
					'compare' => 'EXISTS',
					'type'    => 'NUMERIC',
				),
				'no_date'     => array(
					'key'     => 'ot_e_start_date',
					'compare' => 'NOT EXISTS',
				),
			);
		}

		if ( in_array( $orderby, array( 'ot_venue', 'ot_location' ), true ) ) {
			$key                    = 'ot_venue' === $orderby ? 'ot_e_venue' : 'ot_e_location';
			$meta_query             = array(
				'relation' => 'AND',
				$meta_query,
				array(
					'relation' => 'OR',
					'sort'     => array(
						'key'     => $key,
						'compare' => 'EXISTS',
					),
					'no_sort'  => array(
						'key'     => $key,
						'compare' => 'NOT EXISTS',
					),
				),
			);
			$query->set( 'orderby', array( 'sort' => 'ASC' === $order ? 'ASC' : 'DESC' ) );
		} elseif ( ! $orderby || 'ot_event_date' === $orderby ) {
			// Default: soonest first for upcoming, most recent first otherwise.
			if ( ! $orderby ) {
				$order = 'upcoming' === $when ? 'ASC' : 'DESC';
			}
			$query->set(
				'orderby',
				array(
					'event_start' => 'ASC' === $order ? 'ASC' : 'DESC',
					'title'       => 'ASC',
				)
			);
		}

		$query->set( 'meta_query', $meta_query );
	}

	/**
	 * @param string $compare Comparison against today.
	 * @return array
	 */
	private static function date_clause( $compare ) {
		return array(
			'key'     => 'ot_e_date',
			'value'   => Outthink_Events::today(),
			'compare' => $compare,
			'type'    => 'NUMERIC',
		);
	}

	/**
	 * @return string 'upcoming', 'past' or ''.
	 */
	private static function current_view() {
		$when = isset( $_GET[ self::WHEN ] ) ? sanitize_key( wp_unslash( $_GET[ self::WHEN ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only list filter.
		return in_array( $when, array( 'upcoming', 'past' ), true ) ? $when : '';
	}

	/**
	 * Add "Upcoming" and "Past" next to All / Published / Drafts.
	 *
	 * @param array $views View links.
	 * @return array
	 */
	public function views( $views ) {
		$current = self::current_view();
		$added   = array();
		foreach ( array(
			'upcoming' => __( 'Upcoming', 'outthink-events' ),
			'past'     => __( 'Past', 'outthink-events' ),
		) as $when => $label ) {
			$count = ( new WP_Query(
				array(
					'post_type'      => self::TYPE,
					'post_status'    => array( 'publish', 'future', 'draft', 'pending', 'private' ),
					'posts_per_page' => 1,
					'fields'         => 'ids',
					'meta_query'     => array( self::date_clause( 'upcoming' === $when ? '>=' : '<' ) ),
				)
			) )->found_posts;

			$added[ 'ot_' . $when ] = sprintf(
				'<a href="%1$s"%2$s>%3$s <span class="count">(%4$s)</span></a>',
				esc_url( add_query_arg( array( 'post_type' => self::TYPE, self::WHEN => $when ), admin_url( 'edit.php' ) ) ),
				$current === $when ? ' class="current" aria-current="page"' : '',
				esc_html( $label ),
				esc_html( number_format_i18n( $count ) )
			);
		}

		if ( $current && isset( $views['all'] ) ) {
			// "All" is not the current view when Upcoming or Past is.
			$views['all'] = str_replace( array( ' class="current"', ' aria-current="page"' ), '', $views['all'] );
		}

		// Right after "All".
		$all = isset( $views['all'] ) ? array( 'all' => $views['all'] ) : array();
		return $all + $added + $views;
	}

	/**
	 * Category dropdown above the list.
	 *
	 * @param string $post_type Post type.
	 * @param string $which     top or bottom.
	 */
	public function category_filter( $post_type, $which = 'top' ) {
		if ( self::TYPE !== $post_type || 'top' !== $which ) {
			return;
		}
		$when = self::current_view();
		if ( $when ) {
			printf( '<input type="hidden" name="%s" value="%s">', esc_attr( self::WHEN ), esc_attr( $when ) );
		}
		wp_dropdown_categories(
			array(
				'taxonomy'          => Outthink_Events::TAXONOMY,
				'name'              => Outthink_Events::TAXONOMY,
				'value_field'       => 'slug',
				'selected'          => isset( $_GET[ Outthink_Events::TAXONOMY ] ) ? sanitize_title( wp_unslash( $_GET[ Outthink_Events::TAXONOMY ] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				// An empty value, so "All categories" doesn't filter by a slug of "0".
				'show_option_none'  => __( 'All categories', 'outthink-events' ),
				'option_none_value' => '',
				'hide_empty'        => false,
				'hierarchical'      => true,
				'orderby'           => 'name',
			)
		);
	}

	/* ---------------------------------------------------------------------
	 * Quick Edit
	 * ------------------------------------------------------------------ */

	/**
	 * Event fields in Quick Edit. WordPress calls this once per custom column;
	 * the fields are printed once.
	 *
	 * @param string $column    Column key.
	 * @param string $post_type Post type.
	 */
	public function quick_edit_fields( $column, $post_type ) {
		if ( self::TYPE !== $post_type || 'ot_event_date' !== $column ) {
			return;
		}
		wp_nonce_field( 'ot_events_save', Outthink_Events::NONCE );
		?>
		<fieldset class="inline-edit-col-right ot-events-quick-edit">
			<div class="inline-edit-col">
				<span class="title inline-edit-categories-label"><?php esc_html_e( 'Event Details', 'outthink-events' ); ?></span>
				<input type="hidden" name="ot_e_multiday" value="1">
				<label>
					<span class="title"><?php esc_html_e( 'Start date', 'outthink-events' ); ?></span>
					<span class="input-text-wrap"><input type="text" name="ot_e_start_date" autocomplete="off" placeholder="<?php esc_attr_e( 'Multi-day events only', 'outthink-events' ); ?>"></span>
				</label>
				<label>
					<span class="title"><?php esc_html_e( 'Date', 'outthink-events' ); ?></span>
					<span class="input-text-wrap"><input type="text" name="ot_e_date" autocomplete="off" placeholder="<?php esc_attr_e( 'e.g. March 14, 2027', 'outthink-events' ); ?>"></span>
				</label>
				<label>
					<span class="title"><?php esc_html_e( 'Time', 'outthink-events' ); ?></span>
					<span class="input-text-wrap"><input type="text" name="ot_e_time"></span>
				</label>
				<label>
					<span class="title"><?php esc_html_e( 'Venue', 'outthink-events' ); ?></span>
					<span class="input-text-wrap"><input type="text" name="ot_e_venue"></span>
				</label>
				<label>
					<span class="title"><?php esc_html_e( 'Location', 'outthink-events' ); ?></span>
					<span class="input-text-wrap"><input type="text" name="ot_e_location"></span>
				</label>
				<label>
					<span class="title"><?php esc_html_e( 'Link', 'outthink-events' ); ?></span>
					<span class="input-text-wrap"><input type="url" name="ot_e_link" placeholder="https://"></span>
				</label>
				<label>
					<span class="title"><?php esc_html_e( 'Link to', 'outthink-events' ); ?></span>
					<select name="ot_e_link_to">
						<option value="local"><?php esc_html_e( 'Local details page', 'outthink-events' ); ?></option>
						<option value="venue"><?php esc_html_e( 'Venue link', 'outthink-events' ); ?></option>
						<option value="none"><?php esc_html_e( 'No link', 'outthink-events' ); ?></option>
					</select>
				</label>
				<p class="description"><?php esc_html_e( 'Dates can be typed in any common format. For a multi-day event, Date is the last day; leave Start date empty for a single-day event. An unreadable date keeps the saved one.', 'outthink-events' ); ?></p>
			</div>
		</fieldset>
		<?php
	}

	/**
	 * @param string $hook_suffix Admin page.
	 */
	public function enqueue( $hook_suffix ) {
		if ( 'edit.php' !== $hook_suffix || self::TYPE !== get_current_screen()->post_type ) {
			return;
		}
		wp_enqueue_style( 'ot-events-admin-list', OT_EVENTS_URL . 'assets/css/ot-events-admin-list.css', array(), OT_EVENTS_VERSION );
		wp_enqueue_script( 'ot-events-admin-list', OT_EVENTS_URL . 'assets/js/ot-events-admin-list.js', array( 'inline-edit-post' ), OT_EVENTS_VERSION, true );
	}
}
