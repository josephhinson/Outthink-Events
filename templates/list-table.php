<?php
/**
 * Layout Name: Table
 *
 * One row per event: date | city, then venue · title · time | details link.
 * Stacks on phones. Use with [events layout="table"] (or [past_events layout="table"]).
 *
 * Styles live in assets/css/ot-events.css and inherit the theme's fonts and
 * colors; restyle with the --ot-events-* custom properties (see README §6).
 * A theme can replace this file with yourtheme/outthink-events/list-table.php.
 *
 * Private events show the date, "Private Event" and the city only.
 *
 * Roll-off markers required by the plugin: $event['attributes'] on each row,
 * data-ot-empty and data-ot-hide-when-empty.
 *
 * @var array $events Prepared events (see Outthink_Events::prepare_event()).
 * @var array $args   Normalized list arguments (limit, category, view, layout, when, timeframe).
 *
 * @package Outthink_Events
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ot_has_events = ! empty( $events );
$ot_pad        = static function ( $day ) {
	return str_pad( (string) $day, 2, '0', STR_PAD_LEFT );
};
?>
<p class="ot-rows__empty" data-ot-empty<?php echo $ot_has_events ? ' hidden' : ''; ?>>
	<?php echo 'past' === ( $args['when'] ?? '' ) ? esc_html__( 'No past events.', 'outthink-events' ) : esc_html__( 'No upcoming events.', 'outthink-events' ); ?>
</p>

<?php if ( $ot_has_events ) : ?>
<div class="ot-rows" role="list" data-ot-hide-when-empty>
	<?php
	foreach ( $events as $event ) :
		$ot_private = ! empty( $event['is_private'] );
		$ot_multi   = ! empty( $event['is_multiday'] );
		$ot_day     = $ot_multi ? $ot_pad( $event['start_day'] ) . '–' . $ot_pad( $event['day'] ) : $ot_pad( $event['day'] );
		// Location leads; the title moves to the line underneath. With no location, the title stays on top.
		$ot_top  = $event['location'] ? $event['location'] : ( $ot_private ? __( 'Private Event', 'outthink-events' ) : $event['title'] );
		$ot_meta = array_filter( array( $event['location'] ? $event['title'] : '', $event['time'] ) );
		?>
		<article class="ot-row<?php echo $ot_private ? ' is-private' : ''; ?>" role="listitem"<?php echo $event['attributes']; // phpcs:ignore WordPress.Security.EscapeOutput -- built by prepare_event(). ?>>
			<p class="ot-row__date<?php echo $ot_multi ? ' ot-row__date--range' : ''; ?>">
				<time datetime="<?php echo esc_attr( $event['start_iso_date'] ); ?>">
					<span class="ot-row__day"><?php echo esc_html( $ot_day ); ?></span>
					<span class="ot-row__month"><?php echo esc_html( $event['month_range'] ); ?></span>
				</time>
			</p>

			<div class="ot-row__details">
				<h3 class="ot-row__title"><?php echo esc_html( $ot_top ); ?></h3>
				<?php if ( $ot_private ) : ?>
					<?php if ( $event['location'] ) : ?>
						<p class="ot-row__meta ot-row__sub"><?php esc_html_e( 'Private Event', 'outthink-events' ); ?></p>
					<?php endif; ?>
				<?php elseif ( $event['venue'] || $ot_meta ) : ?>
					<p class="ot-row__meta">
						<?php if ( $event['venue'] ) : ?>
							<strong><?php echo esc_html( $event['venue'] ); ?></strong>
						<?php endif; ?>
						<?php if ( $ot_meta ) : ?>
							<span class="ot-row__sub"><?php echo ( $event['venue'] ? '&middot; ' : '' ) . esc_html( implode( ' · ', $ot_meta ) ); ?></span>
						<?php endif; ?>
					</p>
				<?php endif; ?>
			</div>

			<?php if ( ! $ot_private && $event['details_url'] ) : ?>
				<a class="ot-row__link"
					href="<?php echo esc_url( $event['details_url'] ); ?>"
					<?php echo $event['details_external'] ? 'target="_blank" rel="noopener"' : ''; ?>
					aria-label="<?php echo esc_attr( sprintf( /* translators: 1: event title, 2: date */ __( 'Event details: %1$s, %2$s', 'outthink-events' ), $event['title'], $event['date_range_label'] ) ); ?>">
					<?php esc_html_e( 'Event details', 'outthink-events' ); ?>
					<span aria-hidden="true"><?php echo $event['details_external'] ? '↗' : '→'; ?></span>
				</a>
			<?php endif; ?>

			<?php if ( $event['edit_url'] ) : ?>
				<a class="ot-row__edit" href="<?php echo esc_url( $event['edit_url'] ); ?>"><?php esc_html_e( 'Edit', 'outthink-events' ); ?></a>
			<?php endif; ?>
		</article>
	<?php endforeach; ?>
</div>
<?php endif; ?>
