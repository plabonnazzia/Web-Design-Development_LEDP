<?php
/**
 * Uninstall routine — runs only when the plugin is DELETED from the dashboard.
 *
 * Deliberate policy:
 *   - remove our own options (they are configuration, not content)
 *   - KEEP the admissions table and every row in it
 *
 * Rationale: an application record is a client's data. Deleting a plugin is a
 * maintenance decision, not a data-retention decision. If the site owner wants
 * the table gone, they can drop it deliberately.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'shikkha_core_version' );

// Also remove the version guard used by older copies (harmless if absent)
delete_option( 'shikkha_core_db_version' );

// Do NOT drop {$wpdb->prefix}shikkha_admissions — see the note above.
