<?php
/**
 * WordPress Abilities API support.
 *
 * Registers abilities to create, update, list and trash events, so AI agents
 * can manage events through the MCP Adapter (or the REST API at
 * /wp-json/wp-abilities/v1/). Does nothing on WordPress versions without the
 * Abilities API.
 *
 * @package OutthinkEvents
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Event abilities.
 */
class Outthink_Events_Abilities {

	const CATEGORY = 'outthink-events';

	/**
	 * Ability input name => event meta key.
	 */
	const META_MAP = array(
		'venue'      => 'ot_e_venue',
		'location'   => 'ot_e_location',
		'start_date' => 'ot_e_start_date',
		'date'       => 'ot_e_date',
		'time'       => 'ot_e_time',
		'link'       => 'ot_e_link',
		'link_to'    => 'ot_e_link_to',
	);

	public function __construct() {
		if ( ! function_exists( 'wp_register_ability' ) ) {
			return;
		}
		add_action( 'wp_abilities_api_categories_init', array( $this, 'register_category' ) );
		add_action( 'wp_abilities_api_init', array( $this, 'register_abilities' ) );
	}

	public function register_category() {
		wp_register_ability_category(
			self::CATEGORY,
			array(
				'label'       => __( 'Events', 'outthink-events' ),
				'description' => __( 'Create, update, list and remove events managed by Out:Think Events.', 'outthink-events' ),
			)
		);
	}

	public function register_abilities() {
		$fields = self::field_schema();

		wp_register_ability(
			'outthink-events/create-event',
			array(
				'label'               => __( 'Create event', 'outthink-events' ),
				'description'         => __( 'Create an event. Dates are YYYY-MM-DD; for a multi-day event, "date" is the last day and "start_date" the first. New events are drafts unless status is "publish"; only published events appear in event lists on the site. Category slugs that do not exist yet are created. Call list-events first to avoid duplicates.', 'outthink-events' ),
				'category'            => self::CATEGORY,
				'input_schema'        => array(
					'type'                 => 'object',
					'properties'           => $fields,
					'required'             => array( 'title', 'date' ),
					'additionalProperties' => false,
				),
				'output_schema'       => self::event_schema( true ),
				'execute_callback'    => array( $this, 'create_event' ),
				'permission_callback' => array( $this, 'can_create' ),
				'meta'                => self::meta( array( 'readonly' => false, 'destructive' => false, 'idempotent' => false ) ),
			)
		);

		wp_register_ability(
			'outthink-events/update-event',
			array(
				'label'               => __( 'Update event', 'outthink-events' ),
				'description'         => __( 'Update an event by ID. Only the fields passed are changed; pass an empty string to clear venue, location, time or link. Passing categories replaces the event\'s categories.', 'outthink-events' ),
				'category'            => self::CATEGORY,
				'input_schema'        => array(
					'type'                 => 'object',
					'properties'           => array(
						'id' => array(
							'type'        => 'integer',
							'description' => __( 'Event ID.', 'outthink-events' ),
							'minimum'     => 1,
						),
					) + $fields,
					'required'             => array( 'id' ),
					'additionalProperties' => false,
				),
				'output_schema'       => self::event_schema( true ),
				'execute_callback'    => array( $this, 'update_event' ),
				'permission_callback' => array( $this, 'can_edit' ),
				'meta'                => self::meta( array( 'readonly' => false, 'destructive' => false, 'idempotent' => true ) ),
			)
		);

		wp_register_ability(
			'outthink-events/list-events',
			array(
				'label'               => __( 'List events', 'outthink-events' ),
				'description'         => __( 'List events, ordered by start date (multi-day events have start_date before date). Use it to check for duplicates before creating an event. Includes drafts and private events.', 'outthink-events' ),
				'category'            => self::CATEGORY,
				'input_schema'        => array(
					'type'                 => 'object',
					'properties'           => array(
						'upcoming_only' => array(
							'type'        => 'boolean',
							'description' => __( 'Only events dated today or later. Default true.', 'outthink-events' ),
							'default'     => true,
						),
						'category'      => array(
							'type'        => 'string',
							'description' => __( 'Event category slug, or several separated by commas.', 'outthink-events' ),
						),
						'status'        => array(
							'type'        => 'string',
							'enum'        => array( 'publish', 'draft', 'any' ),
							'description' => __( 'Post status. Default "any" (published, drafts, pending, scheduled and private; not trashed).', 'outthink-events' ),
							'default'     => 'any',
						),
						'limit'         => array(
							'type'        => 'integer',
							'minimum'     => 1,
							'maximum'     => 200,
							'description' => __( 'Maximum number of events. Default 50.', 'outthink-events' ),
							'default'     => 50,
						),
					),
					'additionalProperties' => false,
					'default'              => array(),
				),
				'output_schema'       => array(
					'type'       => 'object',
					'properties' => array(
						'count'  => array( 'type' => 'integer' ),
						'events' => array(
							'type'  => 'array',
							'items' => self::event_schema( false ),
						),
					),
				),
				'execute_callback'    => array( $this, 'list_events' ),
				'permission_callback' => array( $this, 'can_create' ),
				'meta'                => self::meta( array( 'readonly' => true, 'destructive' => false, 'idempotent' => true ) ),
			)
		);

		wp_register_ability(
			'outthink-events/delete-event',
			array(
				'label'               => __( 'Delete event', 'outthink-events' ),
				'description'         => __( 'Move an event to the trash. It can be restored from Events → Trash in the WordPress admin.', 'outthink-events' ),
				'category'            => self::CATEGORY,
				'input_schema'        => array(
					'type'                 => 'object',
					'properties'           => array(
						'id' => array(
							'type'        => 'integer',
							'description' => __( 'Event ID.', 'outthink-events' ),
							'minimum'     => 1,
						),
					),
					'required'             => array( 'id' ),
					'additionalProperties' => false,
				),
				'output_schema'       => array(
					'type'       => 'object',
					'properties' => array(
						'id'     => array( 'type' => 'integer' ),
						'title'  => array( 'type' => 'string' ),
						'status' => array( 'type' => 'string' ),
					),
				),
				'execute_callback'    => array( $this, 'delete_event' ),
				'permission_callback' => array( $this, 'can_delete' ),
				'meta'                => self::meta( array( 'readonly' => false, 'destructive' => true, 'idempotent' => true ) ),
			)
		);
	}

	/* ---------------------------------------------------------------------
	 * Schemas
	 * ------------------------------------------------------------------ */

	/**
	 * @param array $annotations Ability annotations.
	 * @return array
	 */
	private static function meta( array $annotations ) {
		return array(
			'annotations'  => $annotations,
			'mcp'          => array( 'public' => true ),
			'show_in_rest' => true,
		);
	}

	/**
	 * Editable event fields, shared by create and update.
	 *
	 * @return array
	 */
	private static function field_schema() {
		return array(
			'title'       => array(
				'type'        => 'string',
				'description' => __( 'Event title.', 'outthink-events' ),
				'minLength'   => 1,
			),
			'description' => array(
				'type'        => 'string',
				'description' => __( 'Event description as HTML; saved as the event page content.', 'outthink-events' ),
			),
			'excerpt'     => array(
				'type'        => 'string',
				'description' => __( 'Short summary.', 'outthink-events' ),
			),
			'venue'       => array(
				'type'        => 'string',
				'description' => __( 'Venue name, e.g. "The Fox Theatre".', 'outthink-events' ),
			),
			'location'    => array(
				'type'        => 'string',
				'description' => __( 'City and state, e.g. "St. Louis, MO".', 'outthink-events' ),
			),
			'date'        => array(
				'type'        => 'string',
				'description' => __( 'Event date as YYYY-MM-DD. For a multi-day event, the last day (it controls when the event drops off the upcoming list).', 'outthink-events' ),
				'pattern'     => '^[0-9]{4}-[0-9]{2}-[0-9]{2}$',
			),
			'start_date'  => array(
				'type'        => 'string',
				'description' => __( 'First day of a multi-day event, YYYY-MM-DD. Omit, or pass an empty string, for a single-day event.', 'outthink-events' ),
				'pattern'     => '^([0-9]{4}-[0-9]{2}-[0-9]{2})?$',
			),
			'time'        => array(
				'type'        => 'string',
				'description' => __( 'Free text, e.g. "7pm ET" or "9am–5pm".', 'outthink-events' ),
			),
			'link'        => array(
				'type'        => 'string',
				'description' => __( 'Venue or ticket URL (https://…). Empty string clears it.', 'outthink-events' ),
			),
			'link_to'     => array(
				'type'        => 'string',
				'enum'        => Outthink_Events::LINK_TO,
				'description' => __( 'Where "details" links go: "local" (the event\'s own page), "venue" (the link URL) or "none" (no link and no event page).', 'outthink-events' ),
			),
			'categories'  => array(
				'type'        => 'array',
				'items'       => array( 'type' => 'string' ),
				'description' => __( 'Event category slugs. Missing ones are created. The "private" category hides the event\'s details on the site.', 'outthink-events' ),
			),
			'status'      => array(
				'type'        => 'string',
				'enum'        => array( 'publish', 'draft' ),
				'description' => __( 'Publish now, or save as a draft. Create defaults to "draft".', 'outthink-events' ),
			),
		);
	}

	/**
	 * Schema for one event as returned by the abilities.
	 *
	 * @param bool $full Include description and excerpt.
	 * @return array
	 */
	private static function event_schema( $full ) {
		$properties = array(
			'id'         => array( 'type' => 'integer' ),
			'title'      => array( 'type' => 'string' ),
			'status'     => array( 'type' => 'string' ),
			'start_date' => array( 'type' => 'string', 'description' => 'First day, YYYY-MM-DD (same as date for single-day events), or empty' ),
			'date'       => array( 'type' => 'string', 'description' => 'Last day, YYYY-MM-DD, or empty' ),
			'time'       => array( 'type' => 'string' ),
			'venue'      => array( 'type' => 'string' ),
			'location'   => array( 'type' => 'string' ),
			'link'       => array( 'type' => 'string' ),
			'link_to'    => array( 'type' => 'string' ),
			'categories' => array(
				'type'  => 'array',
				'items' => array( 'type' => 'string' ),
			),
			'permalink'  => array( 'type' => 'string' ),
		);
		if ( $full ) {
			$properties['description'] = array( 'type' => 'string' );
			$properties['excerpt']     = array( 'type' => 'string' );
		}
		return array(
			'type'       => 'object',
			'properties' => $properties,
		);
	}

	/* ---------------------------------------------------------------------
	 * Permissions
	 * ------------------------------------------------------------------ */

	/**
	 * @return bool
	 */
	public function can_create() {
		return current_user_can( 'edit_posts' );
	}

	/**
	 * @param array $input Ability input.
	 * @return bool
	 */
	public function can_edit( $input = array() ) {
		$id = (int) ( $input['id'] ?? 0 );
		return $id > 0 && current_user_can( 'edit_post', $id );
	}

	/**
	 * Trashing also needs WordPress's own delete permission for the post.
	 *
	 * @param array $input Ability input.
	 * @return bool
	 */
	public function can_delete( $input = array() ) {
		$id = (int) ( $input['id'] ?? 0 );
		return $id > 0 && current_user_can( 'edit_post', $id ) && current_user_can( 'delete_post', $id );
	}

	/* ---------------------------------------------------------------------
	 * Callbacks
	 * ------------------------------------------------------------------ */

	/**
	 * @param array $input Ability input.
	 * @return array|WP_Error
	 */
	public function create_event( $input ) {
		$input = (array) $input;
		if ( empty( $input['status'] ) ) {
			$input['status'] = 'draft';
		}
		return $this->save_event( 0, $input );
	}

	/**
	 * @param array $input Ability input.
	 * @return array|WP_Error
	 */
	public function update_event( $input ) {
		$input = (array) $input;
		$post  = self::get_event( $input['id'] ?? 0 );
		if ( is_wp_error( $post ) ) {
			return $post;
		}
		return $this->save_event( $post->ID, $input );
	}

	/**
	 * @param array $input Ability input.
	 * @return array
	 */
	public function list_events( $input = array() ) {
		$input         = (array) $input;
		$upcoming_only = array_key_exists( 'upcoming_only', $input ) ? (bool) $input['upcoming_only'] : true;
		$status        = in_array( $input['status'] ?? '', array( 'publish', 'draft' ), true ) ? $input['status'] : 'any';
		$limit         = max( 1, min( 200, (int) ( $input['limit'] ?? 50 ) ) );

		$query = array(
			'post_type'      => Outthink_Events::POST_TYPE,
			'post_status'    => $status,
			'posts_per_page' => $limit,
			'no_found_rows'  => true,
			Outthink_Events_Privacy::INCLUDE_PRIVATE => true,
			'meta_query'     => array(
				'event_date' => $upcoming_only
					? array(
						'key'     => 'ot_e_date',
						'value'   => Outthink_Events::today(),
						'compare' => '>=',
						'type'    => 'NUMERIC',
					)
					: array(
						'key'     => 'ot_e_date',
						'compare' => 'EXISTS',
						'type'    => 'NUMERIC',
					),
			),
			'orderby'        => array(
				'event_start' => 'ASC',
				'title'       => 'ASC',
			),
		);
		// Sorted by when events begin; undated events can't be upcoming, so EXISTS is safe here.
		$query['meta_query']['event_start'] = array(
			'key'     => 'ot_e_start_date',
			'compare' => 'EXISTS',
			'type'    => 'NUMERIC',
		);

		$categories = array_filter( array_map( 'sanitize_title', explode( ',', (string) ( $input['category'] ?? '' ) ) ) );
		if ( $categories ) {
			$query['tax_query'] = array(
				array(
					'taxonomy' => Outthink_Events::TAXONOMY,
					'field'    => 'slug',
					'terms'    => array_values( $categories ),
				),
			);
		}

		$events = array();
		foreach ( get_posts( $query ) as $post ) {
			// Skip events this user can't edit (e.g. other authors' drafts).
			if ( current_user_can( 'edit_post', $post->ID ) || 'publish' === $post->post_status ) {
				$events[] = self::format_event( $post, false );
			}
		}

		return array(
			'count'  => count( $events ),
			'events' => $events,
		);
	}

	/**
	 * @param array $input Ability input.
	 * @return array|WP_Error
	 */
	public function delete_event( $input ) {
		$post = self::get_event( ( (array) $input )['id'] ?? 0 );
		if ( is_wp_error( $post ) ) {
			return $post;
		}
		if ( ! wp_trash_post( $post->ID ) ) {
			return new WP_Error( 'ot_events_trash_failed', __( 'The event could not be moved to the trash.', 'outthink-events' ) );
		}
		return array(
			'id'     => $post->ID,
			'title'  => (string) $post->post_title,
			'status' => 'trash',
		);
	}

	/* ---------------------------------------------------------------------
	 * Helpers
	 * ------------------------------------------------------------------ */

	/**
	 * Create (post ID 0) or update an event from ability input. Only keys
	 * present in the input are written.
	 *
	 * @param int   $post_id Event ID, or 0 to create.
	 * @param array $input   Ability input.
	 * @return array|WP_Error
	 */
	private function save_event( $post_id, array $input ) {
		// Check everything before writing anything.
		$raw = array();
		foreach ( self::META_MAP as $name => $key ) {
			if ( array_key_exists( $name, $input ) ) {
				$raw[ $key ] = $input[ $name ];
			}
		}
		if ( isset( $raw['ot_e_start_date'] ) && '' !== $raw['ot_e_start_date'] && ! self::is_valid_date( $raw['ot_e_start_date'] ) ) {
			return new WP_Error( 'ot_events_invalid_date', __( 'The start date must be a real calendar date written as YYYY-MM-DD.', 'outthink-events' ), array( 'status' => 400 ) );
		}
		if ( isset( $raw['ot_e_date'] ) && ! self::is_valid_date( $raw['ot_e_date'] ) ) {
			return new WP_Error( 'ot_events_invalid_date', __( 'The date must be a real calendar date written as YYYY-MM-DD.', 'outthink-events' ), array( 'status' => 400 ) );
		}
		$fields = Outthink_Events::sanitize_fields( $raw );
		if ( isset( $raw['ot_e_link'] ) && '' !== trim( (string) $raw['ot_e_link'] ) && '' === $fields['ot_e_link'] ) {
			return new WP_Error( 'ot_events_invalid_link', __( 'The link is not a valid URL.', 'outthink-events' ), array( 'status' => 400 ) );
		}

		if ( isset( $input['status'] ) && 'publish' === $input['status'] && ! current_user_can( get_post_type_object( Outthink_Events::POST_TYPE )->cap->publish_posts ) ) {
			return new WP_Error( 'ot_events_cannot_publish', __( 'You are not allowed to publish events; use status "draft".', 'outthink-events' ), array( 'status' => 403 ) );
		}

		$term_ids = null;
		if ( array_key_exists( 'categories', $input ) ) {
			$term_ids = self::resolve_categories( (array) $input['categories'] );
			if ( is_wp_error( $term_ids ) ) {
				return $term_ids;
			}
		}

		// Post fields.
		$postarr = array();
		if ( array_key_exists( 'title', $input ) ) {
			$postarr['post_title'] = sanitize_text_field( $input['title'] );
			if ( '' === $postarr['post_title'] ) {
				return new WP_Error( 'ot_events_empty_title', __( 'The title cannot be empty.', 'outthink-events' ), array( 'status' => 400 ) );
			}
		}
		if ( array_key_exists( 'description', $input ) ) {
			$postarr['post_content'] = wp_kses_post( (string) $input['description'] );
		}
		if ( array_key_exists( 'excerpt', $input ) ) {
			$postarr['post_excerpt'] = sanitize_textarea_field( (string) $input['excerpt'] );
		}
		if ( isset( $input['status'] ) ) {
			$postarr['post_status'] = $input['status'];
		}

		if ( $post_id ) {
			if ( $postarr ) {
				$postarr['ID'] = $post_id;
				$result        = wp_update_post( wp_slash( $postarr ), true );
			} else {
				$result = $post_id;
			}
		} else {
			$postarr['post_type'] = Outthink_Events::POST_TYPE;
			$result               = wp_insert_post( wp_slash( $postarr ), true );
		}
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		$post_id = (int) $result;

		Outthink_Events::save_fields( $post_id, $fields );
		if ( null !== $term_ids ) {
			wp_set_object_terms( $post_id, $term_ids, Outthink_Events::TAXONOMY );
		}

		// Meta and terms are written after the post, so caches keyed on save_post need a nudge.
		clean_post_cache( $post_id );
		if ( class_exists( 'Outthink_Events_Privacy' ) ) {
			Outthink_Events_Privacy::flush_cache();
		}

		return self::format_event( get_post( $post_id ), true );
	}

	/**
	 * Term IDs for category slugs, creating missing ones.
	 *
	 * @param string[] $slugs Category slugs.
	 * @return int[]|WP_Error
	 */
	private static function resolve_categories( array $slugs ) {
		$taxonomy = get_taxonomy( Outthink_Events::TAXONOMY );
		$ids      = array();
		foreach ( $slugs as $slug ) {
			$slug = sanitize_title( (string) $slug );
			if ( '' === $slug ) {
				continue;
			}
			$term = get_term_by( 'slug', $slug, Outthink_Events::TAXONOMY );
			if ( $term ) {
				$ids[] = (int) $term->term_id;
				continue;
			}
			if ( ! current_user_can( $taxonomy->cap->edit_terms ) ) {
				/* translators: %s: category slug */
				return new WP_Error( 'ot_events_cannot_create_category', sprintf( __( 'The event category "%s" does not exist and you are not allowed to create categories.', 'outthink-events' ), $slug ), array( 'status' => 403 ) );
			}
			$created = wp_insert_term( ucwords( str_replace( '-', ' ', $slug ) ), Outthink_Events::TAXONOMY, array( 'slug' => $slug ) );
			if ( is_wp_error( $created ) ) {
				return $created;
			}
			$ids[] = (int) $created['term_id'];
		}
		return array_values( array_unique( $ids ) );
	}

	/**
	 * @param mixed $value Date input.
	 * @return bool
	 */
	private static function is_valid_date( $value ) {
		if ( ! is_string( $value ) || ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m ) ) {
			return false;
		}
		return checkdate( (int) $m[2], (int) $m[3], (int) $m[1] );
	}

	/**
	 * @param int $id Event ID.
	 * @return WP_Post|WP_Error
	 */
	private static function get_event( $id ) {
		$post = get_post( (int) $id );
		if ( ! $post || Outthink_Events::POST_TYPE !== $post->post_type || 'trash' === $post->post_status ) {
			return new WP_Error( 'ot_events_not_found', __( 'No event with that ID.', 'outthink-events' ), array( 'status' => 404 ) );
		}
		return $post;
	}

	/**
	 * @param WP_Post $post Event.
	 * @param bool    $full Include description and excerpt.
	 * @return array
	 */
	private static function format_event( $post, $full ) {
		$timestamp = (int) get_post_meta( $post->ID, 'ot_e_date', true );
		$start     = (int) get_post_meta( $post->ID, 'ot_e_start_date', true );
		$start     = $start && $start < $timestamp ? $start : $timestamp;
		$terms     = wp_get_object_terms( $post->ID, Outthink_Events::TAXONOMY, array( 'fields' => 'slugs' ) );

		$event = array(
			'id'         => (int) $post->ID,
			'title'      => (string) $post->post_title,
			'status'     => $post->post_status,
			'start_date' => $start ? gmdate( 'Y-m-d', $start ) : '',
			'date'       => $timestamp ? gmdate( 'Y-m-d', $timestamp ) : '',
			'time'       => (string) get_post_meta( $post->ID, 'ot_e_time', true ),
			'venue'      => (string) get_post_meta( $post->ID, 'ot_e_venue', true ),
			'location'   => (string) get_post_meta( $post->ID, 'ot_e_location', true ),
			'link'       => (string) get_post_meta( $post->ID, 'ot_e_link', true ),
			'link_to'    => Outthink_Events::get_link_to( $post->ID ),
			'categories' => is_wp_error( $terms ) ? array() : array_values( $terms ),
			'permalink'  => (string) get_permalink( $post ),
		);
		if ( $full ) {
			$event['description'] = (string) $post->post_content;
			$event['excerpt']     = (string) $post->post_excerpt;
		}
		return $event;
	}
}
