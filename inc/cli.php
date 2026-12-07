<?php
/**
 * `wp goldor nachfuehren`: brings a freshly pulled database up to what the
 * theme expects, after "Holen" in WPorbit has replaced the local one with
 * Live's. Safe to run any number of times.
 *
 * It creates what the theme can create on its own and only reports what
 * needs a person (a page to publish, a choice to make). EINRICHTUNG.md,
 * section 16, describes the same steps by hand.
 *
 * @package goldor
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	return;
}

/**
 * Führt nach dem Holen der Live-Datenbank nach, was das Theme in der Datenbank erwartet.
 *
 * ## OPTIONS
 *
 * [--testdaten]
 * : Setzt zusätzlich die Testinhalte dieser Entwicklungsrunde (Obertitel der Coverstory).
 *
 * ## EXAMPLES
 *
 *     wp goldor nachfuehren
 *     wp goldor nachfuehren --testdaten
 *
 * @when after_wp_load
 */
function goldor_cli_nachfuehren( $args, $assoc ) {
	$todo = array();

	// The admin the created content is attributed to.
	$admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
	if ( $admins ) {
		wp_set_current_user( (int) $admins[0] );
	}

	WP_CLI::log( 'Gold’Or: nachführen' );

	// 1. Musterbeiträge (Fachartikel und News).
	foreach ( goldor_musterbeitrag_types() as $type => $config ) {
		$label = 'Musterbeitrag ' . $config['label'];
		if ( goldor_musterbeitrag_id( $type ) ) {
			WP_CLI::log( '  ✓ ' . $label . ' vorhanden (#' . goldor_musterbeitrag_id( $type ) . ')' );
		} else {
			$id = goldor_musterbeitrag_build( $type );
			WP_CLI::log( $id ? '  + ' . $label . ' angelegt (#' . $id . ', privat)' : '  ! ' . $label . ' konnte nicht angelegt werden' );
		}
	}

	// 2. Empfehlungen: stamp the current picks so /empfohlen/ lists them.
	$picks = goldor_home_editor_picks();
	if ( $picks ) {
		goldor_stamp_unmarked_picks( $picks );
		WP_CLI::log( '  ✓ Empfehlungen markiert (' . count( $picks ) . ')' );
	} else {
		$todo[] = 'Menü „Startseite“: „Von der Redaktion empfohlen“ ist leer – drei Beiträge wählen (EINRICHTUNG.md, 9).';
	}

	// 3. Rewrite rules for /empfohlen/ and the ad URLs: rebuilt on the next
	// request by their own version checks; doing it now saves that request.
	delete_option( 'goldor_empfohlen_rewrite' );
	goldor_empfohlen_rewrite();
	goldor_ad_flush_old_rewrites();
	WP_CLI::log( '  ✓ Adressen /empfohlen/ und /fr/recommandations/ eingerichtet' );

	// 4. Test content of this development round, on request only.
	if ( ! empty( $assoc['testdaten'] ) ) {
		$cover = 87193;
		if ( get_post( $cover ) && '' === (string) get_post_meta( $cover, 'obertitel', true ) ) {
			update_post_meta( $cover, 'obertitel', 'Victor-Mayer-Preis 2026' );
			WP_CLI::log( '  + Testdaten: Obertitel „Victor-Mayer-Preis 2026“ auf #' . $cover );
		} else {
			WP_CLI::log( '  ✓ Testdaten: Obertitel auf #' . $cover . ' schon gesetzt oder Beitrag fehlt' );
		}
	}

	// 5. Checks that need a person.
	$overrides = get_posts(
		array(
			'post_type'      => array( 'wp_template', 'wp_template_part' ),
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'tax_query'      => array( array( 'taxonomy' => 'wp_theme', 'field' => 'name', 'terms' => get_stylesheet() ) ),
		)
	);
	if ( $overrides ) {
		$todo[] = count( $overrides ) . ' Vorlage(n) im Website-Editor gespeichert – sie überschreiben die Theme-Dateien. Zurücksetzen (EINRICHTUNG.md, 13).';
	}

	if ( ! get_option( 'goldor_home_settings' ) ) {
		$todo[] = 'Menü „Startseite“ einmal im Backend öffnen, damit die Einstellungen angelegt werden (EINRICHTUNG.md, 9).';
	}

	// Pages the templates link to; on the French site a draft translation
	// means the link stays German.
	foreach ( array( 'goldor-bestellen', 'ueber-uns', 'werbeformate-und-preise', 'faq', 'kontakt', 'datenschutz', 'impressum' ) as $path ) {
		$page = get_page_by_path( $path );
		if ( ! $page || 'publish' !== $page->post_status ) {
			$todo[] = 'Seite /' . $path . '/ fehlt oder ist nicht veröffentlicht – Header oder Footer verlinken sie.';
			continue;
		}
		$fr = (int) apply_filters( 'wpml_object_id', $page->ID, 'page', false, 'fr' );
		if ( ! $fr || 'publish' !== get_post_status( $fr ) ) {
			$todo[] = 'Französische Fassung von /' . $path . '/ fehlt oder ist Entwurf – auf /fr/ führt der Link auf die deutsche Seite.';
		}
	}

	if ( $todo ) {
		WP_CLI::log( '' );
		WP_CLI::log( 'Von Hand prüfen:' );
		foreach ( $todo as $item ) {
			WP_CLI::log( '  – ' . $item );
		}
	}

	WP_CLI::success( 'Fertig.' );
}
WP_CLI::add_command( 'goldor nachfuehren', 'goldor_cli_nachfuehren' );

/**
 * Plugins that are gone but left large autoloaded options behind: plugin
 * folders => option name patterns (SQL LIKE).
 */
const GOLDOR_CLI_PLUGIN_RESTE = array(
	'Ultimate Branding'           => array(
		'ordner'   => array( 'ultimate-branding', 'branda-white-labeling' ),
		'optionen' => array( 'ub\_%' ),
	),
	'Admin and Site Enhancements' => array(
		'ordner'   => array( 'admin-site-enhancements', 'admin-site-enhancements-pro' ),
		'optionen' => array( 'admin\_site\_enhancements%' ),
	),
);

/**
 * Räumt die Datenbank auf: alte Revisionen, Autoload-Reste entfernter Plugins, abgelaufene Transients.
 *
 * Ohne --ausfuehren zeigt der Befehl nur, was er tun würde. Vorher in WPorbit
 * eine Sicherung anlegen.
 *
 * ## OPTIONS
 *
 * [--behalten=<anzahl>]
 * : So viele Revisionen bleiben pro Beitrag stehen, die neuesten.
 * ---
 * default: 5
 * ---
 *
 * [--ausfuehren]
 * : Wirklich löschen. Ohne diese Option ändert der Befehl nichts.
 *
 * ## EXAMPLES
 *
 *     wp goldor aufraeumen
 *     wp goldor aufraeumen --ausfuehren
 *
 * @when after_wp_load
 */
function goldor_cli_aufraeumen( $args, $assoc ) {
	global $wpdb;

	$keep = max( 0, (int) $assoc['behalten'] );
	$run  = ! empty( $assoc['ausfuehren'] );

	WP_CLI::log( 'Gold’Or: aufräumen' . ( $run ? '' : ' (Probelauf, nichts wird geändert)' ) );

	// 1. Revisions beyond the newest $keep per post, with their meta (ACF
	// stores every field again for each revision).
	$ids = array_map(
		'intval',
		$wpdb->get_col(
			$wpdb->prepare(
				"SELECT ID FROM (
					SELECT ID, ROW_NUMBER() OVER ( PARTITION BY post_parent ORDER BY post_date DESC, ID DESC ) AS rn
					FROM {$wpdb->posts} WHERE post_type = 'revision'
				) r WHERE rn > %d",
				$keep
			)
		)
	);
	$meta = 0;
	foreach ( array_chunk( $ids, 500 ) as $chunk ) {
		$in    = implode( ',', $chunk );
		$meta += (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE post_id IN ($in)" ); // phpcs:ignore WordPress.DB.PreparedSQL
		if ( $run ) {
			$wpdb->query( "DELETE FROM {$wpdb->postmeta} WHERE post_id IN ($in)" ); // phpcs:ignore WordPress.DB.PreparedSQL
			$wpdb->query( "DELETE FROM {$wpdb->posts} WHERE post_type = 'revision' AND ID IN ($in)" ); // phpcs:ignore WordPress.DB.PreparedSQL
		}
	}
	WP_CLI::log( sprintf( '  %s %d Revisionen (älter als die %d neuesten pro Beitrag), %d Meta-Zeilen', $run ? '−' : '·', count( $ids ), $keep, $meta ) );

	// 2. Meta rows whose post no longer exists.
	$orphans = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->postmeta} m LEFT JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE p.ID IS NULL" );
	if ( $run && $orphans ) {
		$wpdb->query( "DELETE m FROM {$wpdb->postmeta} m LEFT JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE p.ID IS NULL" );
	}
	WP_CLI::log( sprintf( '  %s %d verwaiste Meta-Zeilen', $run ? '−' : '·', $orphans ) );

	// 3. Autoloaded options of plugins that are no longer installed: autoload
	// off, values kept, so a reinstalled plugin finds its settings again.
	foreach ( GOLDOR_CLI_PLUGIN_RESTE as $name => $rest ) {
		$installed = false;
		foreach ( $rest['ordner'] as $dir ) {
			$installed = $installed || file_exists( WP_PLUGIN_DIR . '/' . $dir );
		}
		if ( $installed ) {
			WP_CLI::log( '  ✓ ' . $name . ' ist installiert, Optionen bleiben' );
			continue;
		}
		foreach ( $rest['optionen'] as $like ) {
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT option_name, LENGTH(option_value) AS size FROM {$wpdb->options} WHERE option_name LIKE %s AND autoload IN ( 'yes', 'on', 'auto', 'auto-on' )",
					$like
				)
			);
			if ( ! $rows ) {
				continue;
			}
			if ( $run ) {
				wp_set_option_autoload_values( array_fill_keys( wp_list_pluck( $rows, 'option_name' ), false ) );
			}
			WP_CLI::log( sprintf( '  %s %s: %d Optionen (%d KB) nicht mehr bei jedem Aufruf laden', $run ? '−' : '·', $name, count( $rows ), array_sum( wp_list_pluck( $rows, 'size' ) ) / 1024 ) );
		}
	}

	// 4. Expired transients (WordPress clears them only once a day).
	$expired = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE %s AND option_value < %d", $wpdb->esc_like( '_transient_timeout_' ) . '%', time() ) );
	if ( $run ) {
		delete_expired_transients( true );
	}
	WP_CLI::log( sprintf( '  %s %d abgelaufene Transients', $run ? '−' : '·', $expired ) );

	if ( $run ) {
		wp_cache_flush();
		WP_CLI::success( 'Aufgeräumt.' );
	} else {
		WP_CLI::success( 'Probelauf. Mit --ausfuehren wird gelöscht – vorher in WPorbit sichern.' );
	}
}
WP_CLI::add_command( 'goldor aufraeumen', 'goldor_cli_aufraeumen' );
