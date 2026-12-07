<?php
/**
 * The "Musterbeitrag": one entry that shows every building block the site
 * renders — lead, headings, lists, quote, picture with caption, floated
 * picture, gallery, slider, video, table, Infobox, accordion, buttons and
 * small print — each explained in its own words. It is the editors' template
 * and a source of ideas. There is one per type that has its own single view:
 * a Fachartikel and a News entry.
 *
 * It ships as code, not content: the Handbuch creates it on request, with
 * pictures picked from the site's own media library, so it works the same on
 * every installation. It is private (only logged-in editors see it) and dated
 * far back, so it never surfaces among the newest entries. "Als Vorlage
 * verwenden" copies it into a new draft.
 *
 * @package goldor
 */

const GOLDOR_MUSTER_OPTION = 'goldor_musterbeitrag_id';

/**
 * The types that get a Musterbeitrag, keyed by post type.
 */
function goldor_musterbeitrag_types() {
	return array(
		'artikel' => array(
			'option' => GOLDOR_MUSTER_OPTION,
			'label'  => 'Fachartikel',
			'title'  => 'Musterbeitrag: alle Bausteine auf einen Blick',
		),
		'post'    => array(
			'option' => 'goldor_musterbeitrag_news_id',
			'label'  => 'News',
			'title'  => 'Muster-News: alle Bausteine auf einen Blick',
		),
	);
}

/**
 * A known type from a request value; anything else is the Fachartikel.
 */
function goldor_musterbeitrag_type( $type ) {
	$type = sanitize_key( (string) $type );
	return isset( goldor_musterbeitrag_types()[ $type ] ) ? $type : 'artikel';
}

function goldor_musterbeitrag_id( $type = 'artikel' ) {
	$types = goldor_musterbeitrag_types();
	$id    = (int) get_option( $types[ goldor_musterbeitrag_type( $type ) ]['option'], 0 );
	return $id && get_post( $id ) && 'trash' !== get_post_status( $id ) ? $id : 0;
}

/**
 * The ids of every Musterbeitrag that exists, also trashed or edited ones,
 * so none of them ever surfaces in a list.
 */
function goldor_musterbeitrag_ids() {
	$ids = array();
	foreach ( goldor_musterbeitrag_types() as $type ) {
		$id = (int) get_option( $type['option'], 0 );
		if ( $id ) {
			$ids[] = $id;
		}
	}
	return $ids;
}

/**
 * Pictures from the media library for the template: a large landscape one for
 * the featured image, one for the text, a set for the galleries.
 *
 * @return array{hero: int, inline: int, gallery: int[]}
 */
function goldor_musterbeitrag_pick_images() {
	$ids = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'post_mime_type' => array( 'image/jpeg', 'image/png', 'image/webp' ),
			'posts_per_page' => 400,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		)
	);

	$hero    = 0;
	$picked  = array();
	foreach ( $ids as $id ) {
		$meta = wp_get_attachment_metadata( $id );
		if ( empty( $meta['width'] ) || empty( $meta['height'] ) || goldor_is_cutout_image( $id ) ) {
			continue;
		}
		$ratio = $meta['width'] / $meta['height'];
		if ( ! $hero && goldor_titelbild_suits_full_width( $id ) ) {
			$hero = $id;
			continue;
		}
		if ( $meta['width'] >= 1000 && $ratio >= 1.2 && $ratio <= 1.8 ) {
			$picked[] = $id;
		}
		if ( $hero && count( $picked ) >= 7 ) {
			break;
		}
	}

	return array(
		'hero'    => $hero ? $hero : ( $picked ? array_shift( $picked ) : 0 ),
		'inline'  => $picked ? array_shift( $picked ) : 0,
		'gallery' => array_slice( $picked, 0, 6 ),
	);
}

/**
 * The template's text. Classic HTML first (as the editors write in the
 * "Klassisch" block), then the slider gallery as a block, then the small print.
 */
function goldor_musterbeitrag_content( $images ) {
	$inline = '';
	if ( $images['inline'] ) {
		$id      = $images['inline'];
		$large   = wp_get_attachment_image_src( $id, 'large' );
		$full    = wp_get_attachment_image_url( $id, 'full' );
		$inline  = sprintf(
			'[caption id="attachment_%1$d" align="alignnone" width="%2$d"]<a href="%3$s"><img class="size-large wp-image-%1$d" src="%4$s" alt="Beispielbild" width="%2$d" height="%5$d" /></a> Bildlegende: Sie steht unter dem Bild. Weil das Bild auf die Mediendatei verlinkt ist, öffnet ein Klick es gross.[/caption]',
			$id,
			$large[1],
			esc_url( $full ),
			esc_url( $large[0] ),
			$large[2]
		);
	}

	$gallery = $images['gallery'] ? '[gallery ids="' . implode( ',', $images['gallery'] ) . '" columns="3"]' : '';

	$slider = '';
	if ( $images['gallery'] ) {
		$figures = '';
		foreach ( array_slice( $images['gallery'], 0, 4 ) as $n => $id ) {
			$src      = wp_get_attachment_image_url( $id, 'large' );
			$figures .= "<!-- wp:image {\"id\":{$id},\"sizeSlug\":\"large\",\"linkDestination\":\"none\"} -->\n"
				. '<figure class="wp-block-image size-large"><img src="' . esc_url( $src ) . '" alt="" class="wp-image-' . $id . '"/><figcaption class="wp-element-caption">Bild ' . ( $n + 1 ) . ' der Bildfolge, mit eigener Legende.</figcaption></figure>' . "\n"
				. "<!-- /wp:image -->\n\n";
		}
		$slider = "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">Bildfolge als Slider</h2>\n<!-- /wp:heading -->\n\n"
			. "<!-- wp:paragraph -->\n<p>Für eine Bildstrecke im Text: Block <strong>„Galerie“</strong> einfügen, Bilder wählen und rechts unter <strong>Stile</strong> „Slider“ anklicken. Die Bilder laufen dann eins nach dem anderen, mit Pfeilen und Wischen; ein Klick öffnet sie gross.</p>\n<!-- /wp:paragraph -->\n\n"
			. "<!-- wp:gallery {\"linkTo\":\"none\",\"className\":\"is-style-slider\"} -->\n"
			. '<figure class="wp-block-gallery has-nested-images columns-default is-cropped is-style-slider">' . $figures . "</figure>\n"
			. "<!-- /wp:gallery -->\n\n";
	}

	$float    = '';
	$float_id = isset( $images['gallery'][4] ) ? $images['gallery'][4] : $images['inline'];
	if ( $float_id ) {
		$src   = wp_get_attachment_image_url( $float_id, 'medium' );
		$float = "<!-- wp:image {\"id\":{$float_id},\"sizeSlug\":\"medium\",\"linkDestination\":\"none\",\"align\":\"right\"} -->\n"
			. '<figure class="wp-block-image alignright size-medium"><img src="' . esc_url( $src ) . '" alt="" class="wp-image-' . $float_id . '"/><figcaption class="wp-element-caption">Kleines Bild rechts, vom Text umflossen.</figcaption></figure>' . "\n"
			. "<!-- /wp:image -->\n\n";
	}

	$home    = esc_url( home_url( '/' ) );
	$classic = <<<HTML
<p><em>Das ist der Lead: der erste Absatz, ganz kursiv und höchstens 400 Zeichen lang. Die Website setzt ihn gross unter den Titel, über das Bild. Er sagt in zwei, drei Sätzen, worum es geht und warum es die Leserin interessiert.</em></p>

<p>Hier beginnt der Text. Ein Absatz trägt einen Gedanken. Wörter lassen sich <strong>fett</strong> oder <em>kursiv</em> hervorheben, und ein <a href="{$home}">Link</a> führt weiter. Lange Wörter wie Schmuckgestalterinnenausbildung werden auf der Website automatisch getrennt, damit der Text ruhig läuft.</p>

<p>Dieser Musterbeitrag zeigt alle Bausteine, die die Website gestaltet. Er ist privat: Nur Angemeldete sehen ihn. Über „Als Vorlage verwenden“ im Handbuch entsteht daraus ein neuer Entwurf.</p>

<h2>Zwischentitel – Format „Überschrift 2“</h2>

<p>Zwischentitel gliedern einen längeren Text in Abschnitte. Sie sind kurz und sagen, was folgt. Im Editor wählt ihr im Klassik-Block das Format <strong>„Überschrift 2“</strong>.</p>

<h3>Kleinerer Zwischentitel – „Überschrift 3“</h3>

<p>Für eine zweite Ebene innerhalb eines Abschnitts, etwa für die einzelnen Preisträger einer Auszeichnung.</p>

<h4>Dritte Ebene – „Überschrift 4“</h4>

<p>Nur selten nötig, etwa für Unterpunkte in einem langen Ratgeber.</p>

<h2>Listen</h2>

<p>Aufzählungen für Gleichrangiges:</p>

<ul>
<li>Gelbgold, Weissgold und Roségold</li>
<li>Farbedelsteine aus Sri Lanka und Madagaskar</li>
<li>Uhren mit Handaufzug</li>
</ul>

<p>Nummerierte Listen für Reihenfolgen:</p>

<ol>
<li>Entwurf zeichnen</li>
<li>Wachsmodell fertigen</li>
<li>Giessen, versäubern, polieren</li>
</ol>

<h2>Zitat</h2>

<blockquote>
<p>«Ein Schmuckstück muss eine eigene Idee, eine erkennbare Haltung und Authentizität besitzen.»</p>
<p>Name Vorname, Funktion</p>
</blockquote>

<p>Ein Zitat hebt eine Aussage aus dem Text heraus. Im Klassik-Block: Text markieren und das Anführungszeichen-Symbol wählen.</p>

<h2>Bild im Text</h2>

{$inline}

<p>Bilder im Text stehen in der Textbreite. Ist ihr Link auf <strong>„Mediendatei“</strong> gesetzt, öffnet ein Klick sie gross; mehrere solche Bilder und das Titelbild lassen sich dann durchblättern.</p>

<h2>Galerie</h2>

<p>Mehrere Bilder als Raster. Ein Klick öffnet ein Bild gross, dann lässt sich mit Pfeilen, Tastatur oder Wischen blättern.</p>

{$gallery}

<h2>Video</h2>

<p>Ein YouTube- oder Vimeo-Link allein auf einer Zeile wird zum Video in voller Textbreite. YouTube setzt erst beim Abspielen Cookies.</p>

https://www.youtube.com/watch?v=k66pvCUjjIM

<h2>Tabelle</h2>

<p>Für Zahlen und Vergleiche. Im Klassik-Block über das Tabellen-Symbol.</p>

<table>
<thead>
<tr><th>Edelstein</th><th>Härte (Mohs)</th><th>Herkunft</th></tr>
</thead>
<tbody>
<tr><td>Saphir</td><td>9</td><td>Sri Lanka</td></tr>
<tr><td>Smaragd</td><td>7,5–8</td><td>Kolumbien</td></tr>
<tr><td>Turmalin</td><td>7–7,5</td><td>Brasilien</td></tr>
</tbody>
</table>
HTML;

	$blocks = <<<HTML
<!-- wp:heading -->
<h2 class="wp-block-heading">Bild links oder rechts im Text</h2>
<!-- /wp:heading -->

{$float}<!-- wp:paragraph -->
<p>Ein kleines Bild kann neben dem Text stehen: Block <strong>„Bild“</strong> einfügen, Grösse „Mittel“ wählen und in der Werkzeugleiste „Rechts ausrichten“. Der Text fliesst dann um das Bild herum. Das passt zu Porträts und Produktbildern, die nicht die ganze Textbreite brauchen. Damit das Bild nicht in den nächsten Abschnitt ragt, sollte daneben genug Text stehen, mindestens zwei Absätze.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>Auf dem Handy steht das Bild über dem Text, weil neben ihm kein Platz bleibt. Eine Legende ist auch hier möglich und steht direkt unter dem Bild.</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">Infobox</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Für Fakten, die neben dem Text stehen: Firmenangaben, Öffnungszeiten, Hintergrund. Block <strong>„Gruppe“</strong> einfügen und rechts unter <strong>Stile</strong> „Infobox“ wählen. Die erste Zeile wird zum kleinen Titel.</p>
<!-- /wp:paragraph -->

<!-- wp:group {"className":"is-style-goldor-note"} -->
<div class="wp-block-group is-style-goldor-note"><!-- wp:paragraph -->
<p>Atelier Muster, Zürich</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>Gegründet 1998, sechs Mitarbeitende. Schwerpunkt: Trauringe und Einzelstücke aus recyceltem Gold. Geöffnet Dienstag bis Samstag.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:heading -->
<h2 class="wp-block-heading">Akkordeon</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Für Fragen und Antworten oder Details, die nicht alle lesen müssen. Block <strong>„Details“</strong> einfügen: Die erste Zeile ist sichtbar, ein Klick klappt den Rest auf.</p>
<!-- /wp:paragraph -->

<!-- wp:details -->
<details class="wp-block-details"><summary>Wie lange dauert die Lehre als Goldschmiedin?</summary><!-- wp:paragraph -->
<p>Vier Jahre, mit dem Abschluss EFZ. Danach sind Weiterbildungen bis zum eidgenössischen Diplom möglich.</p>
<!-- /wp:paragraph --></details>
<!-- /wp:details -->

<!-- wp:details -->
<details class="wp-block-details"><summary>Woran erkenne ich einen echten Edelstein?</summary><!-- wp:paragraph -->
<p>Sicher nur im Labor. Ein Zertifikat eines anerkannten Instituts gibt Auskunft über Art, Herkunft und Behandlung.</p>
<!-- /wp:paragraph --></details>
<!-- /wp:details -->

<!-- wp:heading -->
<h2 class="wp-block-heading">Buttons</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Für einen klaren nächsten Schritt, etwa Anmeldung oder Ticketkauf. Block <strong>„Buttons“</strong>: Der runde Button ist die Hauptaktion, nur einer pro Beitrag. Weitere Buttons bekommen den Stil „Nebenaktion“.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="{$home}">Jetzt anmelden</a></div>
<!-- /wp:button -->

<!-- wp:button {"className":"is-style-secondary"} -->
<div class="wp-block-button is-style-secondary"><a class="wp-block-button__link wp-element-button" href="{$home}">Programm ansehen</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->


HTML;

	$small = <<<HTML

<h5>Titelbild: So steht ein Bildnachweis. Format „Überschrift 5“ – die Website setzt es als Anmerkung, nicht als Überschrift.</h5>

<h5><strong>Über den Autor</strong>
Name Vorname schreibt über Schmuckdesign und junge Ateliers. Auch Hinweise zu einer Serie oder zur Quelle stehen so.</h5>
HTML;

	return $classic . "\n\n" . $slider . $blocks . $small;
}

/**
 * Creates or refreshes the template, then returns to the Handbuch.
 */
function goldor_musterbeitrag_create() {
	if ( ! current_user_can( 'edit_posts' ) || ! check_admin_referer( 'goldor_musterbeitrag' ) ) {
		wp_die( esc_html__( 'Keine Berechtigung.', 'goldor' ) );
	}

	goldor_musterbeitrag_build( goldor_musterbeitrag_type( isset( $_GET['type'] ) ? wp_unslash( $_GET['type'] ) : '' ) ); // phpcs:ignore WordPress.Security.NonceVerification -- checked above.
	wp_safe_redirect( goldor_handbuch_url( 'muster' ) );
	exit;
}
add_action( 'admin_post_goldor_musterbeitrag', 'goldor_musterbeitrag_create' );

/**
 * Builds the template (or rebuilds it in place) and returns its id.
 */
function goldor_musterbeitrag_build( $type = 'artikel' ) {
	$type   = goldor_musterbeitrag_type( $type );
	$config = goldor_musterbeitrag_types()[ $type ];
	$images = goldor_musterbeitrag_pick_images();
	$data   = array(
		'post_type'      => $type,
		'post_status'    => 'private',
		'post_title'     => $config['title'],
		'post_content'   => goldor_musterbeitrag_content( $images ),
		'post_excerpt'   => 'Der Musterbeitrag zeigt alle Bausteine, die die Website gestaltet – als Vorlage und zur Ideengebung.',
		'post_date'      => '2001-01-01 08:00:00',
		'comment_status' => 'closed',
	);

	$id = goldor_musterbeitrag_id( $type );
	if ( $id ) {
		$data['ID'] = $id;
		wp_update_post( $data );
	} else {
		$data['post_author'] = get_current_user_id();
		$id                  = wp_insert_post( $data );
		update_option( $config['option'], $id, false );
	}

	if ( $id && ! is_wp_error( $id ) ) {
		update_post_meta( $id, 'obertitel', 'Musterbeitrag' );
		update_post_meta( $id, 'titelbild_darstellung', 'auto' );
		update_post_meta( $id, 'topstory', '0' );
		if ( $images['hero'] ) {
			set_post_thumbnail( $id, $images['hero'] );
		}
	}

	return $id;
}

/**
 * "Als Vorlage verwenden": a new draft with the template's text, featured
 * image and fields, opened in the editor.
 */
function goldor_musterbeitrag_copy() {
	$type   = goldor_musterbeitrag_type( isset( $_GET['type'] ) ? wp_unslash( $_GET['type'] ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification -- checked below.
	$source = goldor_musterbeitrag_id( $type );
	if ( ! $source || ! current_user_can( 'edit_posts' ) || ! check_admin_referer( 'goldor_musterbeitrag_copy' ) ) {
		wp_die( esc_html__( 'Keine Berechtigung.', 'goldor' ) );
	}

	$post = get_post( $source );
	$id   = wp_insert_post(
		array(
			'post_type'    => $type,
			'post_status'  => 'draft',
			'post_title'   => 'Neuer Beitrag (aus Vorlage)',
			'post_content' => $post->post_content,
			'post_author'  => get_current_user_id(),
		)
	);

	if ( $id && ! is_wp_error( $id ) ) {
		update_post_meta( $id, 'obertitel', '' );
		update_post_meta( $id, 'titelbild_darstellung', 'auto' );
		$thumb = get_post_thumbnail_id( $source );
		if ( $thumb ) {
			set_post_thumbnail( $id, $thumb );
		}
		wp_safe_redirect( get_edit_post_link( $id, 'raw' ) );
		exit;
	}

	wp_safe_redirect( goldor_handbuch_url( 'muster' ) );
	exit;
}
add_action( 'admin_post_goldor_musterbeitrag_copy', 'goldor_musterbeitrag_copy' );

/**
 * The Handbuch section: what the template holds and the buttons for it.
 */
function goldor_musterbeitrag_section_html() {
	$html = '<p>Je ein Fachartikel und eine News, die alle Bausteine zeigen, die die Website gestaltet – jeder mit einem kurzen Satz, wie ihr ihn im Editor setzt. Als Vorlage für neue Beiträge und zur Ideengebung.</p>'
		. '<ul class="gd-hb__list">'
		. '<li>Obertitel, Lead und Titelbild (automatische Darstellung)</li>'
		. '<li>Text mit Hervorhebungen und Link, Zwischentitel 2, 3 und 4</li>'
		. '<li>Aufzählung und nummerierte Liste, Zitat</li>'
		. '<li>Bild im Text mit Legende, Bild vom Text umflossen, Galerie, Bildfolge als Slider – alle mit Lightbox</li>'
		. '<li>Video, Tabelle, Infobox, Akkordeon, Buttons</li>'
		. '<li>Bildnachweis und „Über den Autor“ als Kleingedrucktes</li>'
		. '</ul>';

	foreach ( goldor_musterbeitrag_types() as $type => $config ) {
		$id     = goldor_musterbeitrag_id( $type );
		$create = wp_nonce_url( admin_url( 'admin-post.php?action=goldor_musterbeitrag&type=' . $type ), 'goldor_musterbeitrag' );
		$copy   = wp_nonce_url( admin_url( 'admin-post.php?action=goldor_musterbeitrag_copy&type=' . $type ), 'goldor_musterbeitrag_copy' );

		$html .= '<h3>' . esc_html( $config['label'] ) . '</h3>';
		if ( $id ) {
			$html .= '<p class="gd-hb__actions">'
				. '<a class="button button-primary" href="' . esc_url( get_permalink( $id ) ) . '" target="_blank" rel="noopener">Ansehen</a> '
				. '<a class="button" href="' . esc_url( $copy ) . '">Als Vorlage verwenden</a> '
				. '<a class="button" href="' . esc_url( get_edit_post_link( $id ) ) . '">Im Editor öffnen</a> '
				. '<a class="button-link" href="' . esc_url( $create ) . '">Neu aufbauen</a>'
				. '</p>';
		} else {
			$html .= '<p class="gd-hb__actions"><a class="button button-primary" href="' . esc_url( $create ) . '">' . esc_html( $config['label'] ) . '-Muster anlegen</a></p>';
		}
	}

	$html .= '<p class="gd-hb__note">Die Musterbeiträge sind privat: Nur Angemeldete sehen sie, sie erscheinen in keiner Liste der Website. „Als Vorlage verwenden“ legt einen neuen Entwurf mit Text und Titelbild an. „Neu aufbauen“ stellt einen Musterbeitrag wieder her, falls er verändert wurde.</p>';

	return $html;
}

/**
 * Private entries show up in lists for logged-in editors; the template is
 * kept out of every list and query on the site, reachable only at its own
 * address.
 */
function goldor_musterbeitrag_exclude( $query ) {
	if ( is_admin() || $query->is_singular() ) {
		return;
	}
	$ids = goldor_musterbeitrag_ids();
	if ( $ids ) {
		$query->set( 'post__not_in', array_merge( (array) $query->get( 'post__not_in' ), $ids ) );
	}
}
add_action( 'pre_get_posts', 'goldor_musterbeitrag_exclude' );

/**
 * WordPress prefixes private titles with "Privat:"; the template's title is
 * its own name.
 */
function goldor_musterbeitrag_title_format( $format, $post ) {
	return $post && in_array( (int) $post->ID, goldor_musterbeitrag_ids(), true ) ? '%s' : $format;
}
add_filter( 'private_title_format', 'goldor_musterbeitrag_title_format', 10, 2 );
