<?php
/**
 * Self-updates from GitHub.
 *
 * Uses the bundled Plugin Update Checker library (MIT, YahnisElsts) to look
 * for new versions in the GitHub repository. A new version is published by
 * creating a GitHub release (or pushing a tag) such as "v1.6.0" whose
 * ot_events.php header carries that version. Sites then show the update on
 * the normal Plugins / Updates screens.
 *
 * Optional constants for wp-config.php:
 * - OT_EVENTS_GITHUB_TOKEN    A read-only GitHub token. Needed only if the
 *                             repository becomes private; also raises the
 *                             GitHub API rate limit.
 * - OT_EVENTS_DISABLE_UPDATES Set to true to turn update checks off (for
 *                             example on a site that deploys from git).
 *
 * @package OutthinkEvents
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use YahnisElsts\PluginUpdateChecker\v6\PucFactory;

if ( defined( 'OT_EVENTS_DISABLE_UPDATES' ) && OT_EVENTS_DISABLE_UPDATES ) {
	return;
}

require_once OT_EVENTS_DIR . 'lib/plugin-update-checker/plugin-update-checker.php';

$ot_events_update_checker = PucFactory::buildUpdateChecker(
	apply_filters( 'ot_events_update_repository', 'https://github.com/josephhinson/Outthink-Events/' ),
	OT_EVENTS_FILE,
	'outthink-events'
);

if ( defined( 'OT_EVENTS_GITHUB_TOKEN' ) && OT_EVENTS_GITHUB_TOKEN ) {
	$ot_events_update_checker->setAuthentication( OT_EVENTS_GITHUB_TOKEN );
}
