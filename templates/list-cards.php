<?php
/**
 * Layout Name: Cards
 *
 * Event cards: big date, title, venue, city and a details link.
 * Use with [events layout="cards"] (or [past_events layout="cards"]).
 *
 * Styles live in assets/css/ot-events.css and inherit the theme's fonts and
 * colors; restyle with the --ot-events-* custom properties (see README §6).
 * A theme can replace this file with yourtheme/outthink-events/list-cards.php.
 *
 * Roll-off markers required by the plugin: $event['attributes'] on each card,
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
?>
<p class="ot-cards__empty" data-ot-empty<?php echo $ot_has_events ? ' hidden' : ''; ?>>
	<?php echo 'past' === ( $args['when'] ?? '' ) ? esc_html__( 'No past events.', 'outthink-events' ) : esc_html__( 'No upcoming events.', 'outthink-events' ); ?>
</p>

<?php if ( $ot_has_events ) : ?>
<div class="ot-cards" data-ot-hide-when-empty>
	<?php
	foreach ( $events as $event ) :
		$ot_private = ! empty( $event['is_private'] );
		$ot_multi   = ! empty( $event['is_multiday'] );
		// Month first, days without a leading zero: "JAN 8", "JAN 12–15", "JAN 30 – FEB 2".
		$ot_parts   = ( $ot_multi && $event['start_month_key'] !== $event['month_key'] )
			? array( array( $event['start_month_short'], $event['start_day'] ), array( $event['month_short'], $event['day'] ) )
			: array( array( $event['month_short'], $ot_multi ? $event['start_day'] . '–' . $event['day'] : $event['day'] ) );
		?>
		<article class="ot-card<?php echo $ot_private ? ' ot-card--private' : ''; ?>"<?php echo $event['attributes']; // phpcs:ignore WordPress.Security.EscapeOutput -- built by prepare_event(). ?>>
			<p class="ot-card__date<?php echo $ot_multi ? ' ot-card__date--range' : ''; ?>">
				<time datetime="<?php echo esc_attr( $event['start_iso_date'] ); ?>">
					<?php foreach ( $ot_parts as $ot_i => $ot_part ) : ?>
						<?php if ( $ot_i ) : ?><span class="ot-card__sep" aria-hidden="true">–</span><?php endif; ?>
						<span class="ot-card__month"><?php echo esc_html( $ot_part[0] ); ?></span>
						<span class="ot-card__day"><?php echo esc_html( $ot_part[1] ); ?></span>
					<?php endforeach; ?>
				</time>
			</p>

			<?php if ( $ot_private ) : ?>
				<h3 class="ot-card__title"><?php esc_html_e( 'Private Event', 'outthink-events' ); ?></h3>
				<?php if ( $event['location'] ) : ?>
					<p class="ot-card__city"><?php echo esc_html( $event['location'] ); ?></p>
				<?php endif; ?>
			<?php else : ?>
				<h3 class="ot-card__title"><?php echo esc_html( $event['title'] ); ?></h3>
				<?php if ( $event['venue'] ) : ?>
					<p class="ot-card__venue"><?php echo esc_html( $event['venue'] ); ?></p>
				<?php endif; ?>
				<?php if ( $event['location'] ) : ?>
					<p class="ot-card__city"><?php echo esc_html( $event['location'] ); ?></p>
				<?php endif; ?>
				<?php if ( $event['time'] ) : ?>
					<p class="ot-card__time"><?php echo esc_html( $event['time'] ); ?></p>
				<?php endif; ?>
				<?php if ( ! empty( $event['summary'] ) ) : // content="full" or "excerpt" ?>
					<div class="ot-card__content"><?php echo $event['summary']; // phpcs:ignore WordPress.Security.EscapeOutput -- the_content output or an escaped excerpt. ?></div>
				<?php endif; ?>
				<?php if ( $event['details_url'] ) : ?>
					<a class="ot-card__link"
						href="<?php echo esc_url( $event['details_url'] ); ?>"
						<?php echo $event['details_external'] ? 'target="_blank" rel="noopener"' : ''; ?>
						aria-label="<?php echo esc_attr( sprintf( /* translators: 1: event title, 2: date */ __( 'Event details: %1$s, %2$s', 'outthink-events' ), $event['title'], $event['date_range_label'] ) ); ?>">
						<?php esc_html_e( 'Event Details', 'outthink-events' ); ?>
						<svg class="ot-card__arrow" aria-hidden="true" width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M2 8h12M9 3l5 5-5 5"/></svg>
					</a>
				<?php endif; ?>
			<?php endif; ?>

			<?php if ( $event['edit_url'] ) : ?>
				<a class="ot-card__edit" href="<?php echo esc_url( $event['edit_url'] ); ?>"><?php esc_html_e( 'Edit', 'outthink-events' ); ?></a>
			<?php endif; ?>
		</article>
	<?php endforeach; ?>
</div>
<?php endif; ?>
