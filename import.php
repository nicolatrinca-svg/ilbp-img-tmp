<?php // wp eval-file import.php <cats|posts|menu|imgs|check|publish> [go]. Persian, modelled on the Thai twins; only adds bn items, re-runnable.
global $wpdb; $t = $wpdb->prefix . 'icl_translations'; $L = 'fa'; $M = 'th'; $do = $args[0]; $go = ( $args[1] ?? '' ) === 'go';
$B = json_decode( file_get_contents( __DIR__ . '/bundle.json' ), true ); if ( ! $B ) die( "no bundle\n" );
if ( ! $wpdb->get_var( "SELECT 1 FROM {$wpdb->prefix}icl_languages WHERE code='$L' AND active=1" ) ) die( "fa not active in WPML\n" );
do_action( 'wpml_switch_language', $L ); kses_remove_filters(); wp_defer_term_counting( true );
$tt = function ( $term ) use ( $wpdb ) { return (int) $wpdb->get_var( "SELECT term_taxonomy_id FROM $wpdb->term_taxonomy WHERE taxonomy='category' AND term_id=" . (int) $term ); };
$tm = function ( $ttid ) use ( $wpdb ) { return (int) $wpdb->get_var( "SELECT term_id FROM $wpdb->term_taxonomy WHERE term_taxonomy_id=" . (int) $ttid ); };
$tr = function ( $el, $type ) use ( $wpdb, $t ) { return (int) $wpdb->get_var( "SELECT trid FROM $t WHERE element_id=" . (int) $el . " AND element_type='$type'" ); };
$tw = function ( $trid, $type, $l ) use ( $wpdb, $t ) { return $trid ? (int) $wpdb->get_var( "SELECT element_id FROM $t WHERE trid=$trid AND element_type='$type' AND language_code='$l'" ) : 0; };
$set = function ( $el, $type, $trid, $src = 'it' ) use ( $L ) { do_action( 'wpml_set_element_language_details', array( 'element_id' => $el, 'element_type' => $type, 'trid' => $trid ?: false, 'language_code' => $L, 'source_language_code' => $src ) ); };
$bnterm = function ( $thterm ) use ( $tt, $tm, $tr, $tw, $L ) { $x = $tw( $tr( $tt( $thterm ), 'tax_category' ), 'tax_category', $L ); return $x ? $tm( $x ) : 0; };
$n = 0; $skip = 0; $err = array();
if ( 'cats' === $do ) {
	$left = $B['cats']; $guard = 0;
	while ( $left && $guard++ < 6 ) foreach ( $left as $k => $c ) {
		$trid = $tr( $tt( $c[0] ), 'tax_category' ); $th = $tm( $tw( $trid, 'tax_category', $M ) ); if ( ! $th ) { $err[] = "no twin $c[0]"; unset( $left[ $k ] ); continue; }
		if ( $tw( $trid, 'tax_category', $L ) ) { $skip++; unset( $left[ $k ] ); continue; }
		$tp = (int) $wpdb->get_var( "SELECT parent FROM $wpdb->term_taxonomy WHERE term_id=$th AND taxonomy='category'" ); $par = $tp ? $bnterm( $tp ) : 0;
		if ( $tp && ! $par && $go ) continue;
		unset( $left[ $k ] ); $n++; if ( ! $go ) continue;
		$r = wp_insert_term( $c[1], 'category', array( 'slug' => $c[2], 'parent' => $par ) ); if ( is_wp_error( $r ) ) { $err[] = $c[0] . $r->get_error_message(); continue; }
		$set( $r['term_taxonomy_id'], 'tax_category', $trid );
		foreach ( $wpdb->get_results( "SELECT meta_key k,meta_value v FROM $wpdb->termmeta WHERE term_id=$th AND meta_key IN('immagine','_immagine')" ) as $m ) update_term_meta( $r['term_id'], $m->k, $m->v );
		$s = $wpdb->get_var( "SELECT slug FROM $wpdb->terms WHERE term_id=" . $r['term_id'] ); if ( $s !== $c[2] ) $err[] = "slug $s";
	}
	foreach ( $left as $c ) $err[] = "left $c[0]";
}
if ( 'posts' === $do ) foreach ( $B['pages'] as $it => $p ) {
	$it = (int) $it; $o = get_post( $it ); $type = 'post_' . $o->post_type; $trid = $tr( $it, $type ); $th = $tw( $trid, $type, $M ); if ( ! $th ) { $err[] = "no twin $it"; continue; }
	if ( $tw( $trid, $type, $L ) ) { $skip++; continue; }
	$z = $wpdb->get_row( "SELECT * FROM $wpdb->posts WHERE ID=$th" ); $cats = array();
	if ( 'post' === $o->post_type ) foreach ( $wpdb->get_col( "SELECT x.term_id FROM $wpdb->term_relationships r JOIN $wpdb->term_taxonomy x USING(term_taxonomy_id) WHERE x.taxonomy='category' AND r.object_id=$th" ) as $c ) { $b = $bnterm( $c ); if ( $b ) $cats[] = $b; else $err[] = "cat $it/$c"; }
	$ts = $wpdb->get_var( "SELECT 1 FROM $wpdb->postmeta WHERE post_id=$th AND meta_key='_aioseo_title' AND meta_value<>''" ); if ( $ts && empty( $p['t'] ) ) $err[] = "seo? $it";
	if ( $z->post_date !== $o->post_date ) $err[] = "date $it"; $n++; if ( ! $go ) continue;
	$id = wp_insert_post( wp_slash( array( 'post_type' => $o->post_type, 'post_status' => 'draft', 'post_title' => $p['title'], 'post_name' => $p['slug'], 'post_excerpt' => $p['e'] ?? '', 'post_content' => $p['html'], 'post_author' => $z->post_author, 'post_date' => $z->post_date, 'post_date_gmt' => $z->post_date_gmt, 'comment_status' => $z->comment_status, 'ping_status' => $z->ping_status, 'menu_order' => $z->menu_order, 'post_category' => $cats ) ), true );
	if ( is_wp_error( $id ) ) { $err[] = $it . $id->get_error_message(); continue; }
	$set( $id, $type, $trid );
	foreach ( $wpdb->get_results( "SELECT meta_key k,meta_value v FROM $wpdb->postmeta WHERE post_id=$th" ) as $m ) {
		if ( preg_match( '/^(_aioseo|_encloseme|_pingme|_edit_|_wp_old|_wpml)/', $m->k ) ) continue;
		$v = $p['meta'][ $m->k ] ?? $m->v; if ( preg_match( '/\p{Thai}|\/th\//u', $v ) ) { $err[] = "thai meta $it $m->k"; continue; }
		update_post_meta( $id, $m->k, wp_slash( maybe_unserialize( $v ) ) );
	}
	if ( ! empty( $p['t'] ) ) { $a = \AIOSEO\Plugin\Common\Models\Post::getPost( $id ); $a->set( array( 'post_id' => $id, 'title' => $p['t'], 'description' => $p['d'] ) ); $a->save(); update_post_meta( $id, '_aioseo_title', wp_slash( $p['t'] ) ); update_post_meta( $id, '_aioseo_description', wp_slash( $p['d'] ) ); }
	$wpdb->update( $wpdb->posts, array( 'post_content' => $p['html'], 'post_name' => $p['slug'], 'post_date_gmt' => $z->post_date_gmt ), array( 'ID' => $id ) ); clean_post_cache( $id );
}
if ( 'menu' === $do ) {
	$ex = $tw( 5186, 'tax_nav_menu', $L ); $tmenu = $tw( 5186, 'tax_nav_menu', $M ); echo "th menu $tmenu bn $ex\n";
	if ( ! $ex && $go ) {
		$mid = wp_create_nav_menu( 'Menu Header - فارسی' ); if ( is_wp_error( $mid ) ) die( $mid->get_error_message() );
		$mt = (int) $wpdb->get_var( "SELECT term_taxonomy_id FROM $wpdb->term_taxonomy WHERE taxonomy='nav_menu' AND term_id=$mid" ); $set( $mt, 'tax_nav_menu', 5186 ); $pos = 0;
		foreach ( array( 82, 26, 110, 25, 3208, 4962 ) as $trid ) { $s = $tw( $trid, 'post_nav_menu_item', $M ); $g = function ( $k ) use ( $s ) { return get_post_meta( $s, "_menu_item_$k", true ); };
			$obj = 'taxonomy' === $g( 'type' ) ? $bnterm( $g( 'object_id' ) ) : $tw( $tr( $g( 'object_id' ), 'post_page' ), 'post_page', $L ); if ( ! $obj ) { $err[] = "obj $trid"; continue; }
			$i = wp_update_nav_menu_item( $mid, 0, array( 'menu-item-type' => $g( 'type' ), 'menu-item-object' => $g( 'object' ), 'menu-item-object-id' => $obj, 'menu-item-title' => 4962 === $trid ? 'خبرنامه' : '', 'menu-item-position' => ++$pos, 'menu-item-status' => 'publish' ) );
			$set( $i, 'post_nav_menu_item', $trid ); update_post_meta( $i, '_menu_item_object_id', $obj );
			if ( ! $wpdb->get_var( "SELECT 1 FROM $wpdb->term_relationships WHERE object_id=$i AND term_taxonomy_id=$mt" ) ) { $wpdb->insert( $wpdb->term_relationships, array( 'object_id' => $i, 'term_taxonomy_id' => $mt ) ); $err[] = "attached $i"; } $n++; }
		$wpdb->update( $wpdb->term_taxonomy, array( 'count' => $n ), array( 'term_taxonomy_id' => $mt ) ); clean_term_cache( $mid, 'nav_menu' ); $ex = $mid; }
	if ( $ex ) foreach ( (array) wp_get_nav_menu_items( $ex ) as $i ) echo "$i->ID $i->title>$i->object_id; ";
}
if ( 'imgs' === $do ) foreach ( $wpdb->get_col( "SELECT ID FROM $wpdb->posts p JOIN $wpdb->postmeta m ON m.post_id=p.ID AND m.meta_key='_wp_attached_file' WHERE p.post_type='attachment' AND m.meta_value LIKE '2026/12/%-fa.jpg'" ) as $i ) { $n++; if ( $go ) $set( $i, 'post_attachment', $tr( $i, 'post_attachment' ), null ); }
if ( 'check' === $do || 'publish' === $do ) { $pub = 0; $bad = 0; $sz = 0;
	if ( 'publish' === $do ) remove_action( 'publish_post', '_publish_post_hook', 5 );
	foreach ( $B['pages'] as $it => $p ) { $type = 'post_' . get_post_type( (int) $it ); $id = $tw( $tr( (int) $it, $type ), $type, $L ); $r = $id ? $wpdb->get_row( "SELECT * FROM $wpdb->posts WHERE ID=$id" ) : null; if ( ! $r ) { $err[] = "missing $it"; continue; } $n++;
		if ( 'publish' === $do && $go && 'draft' === $r->post_status ) { wp_publish_post( $id ); $r = $wpdb->get_row( "SELECT * FROM $wpdb->posts WHERE ID=$id" ); }
		if ( 'publish' === $r->post_status ) { $pub++; $u = trim( wp_parse_url( get_permalink( $id ), PHP_URL_PATH ), '/' ); if ( $u !== $p['path'] ) $err[] = "url $it $u"; }
		if ( md5( $r->post_content ) !== md5( $p['html'] ) && ! strpos( $p['html'], 'FA_INLINE' ) ) { $bad++; $err[] = "body $it"; }
		if ( $r->post_name !== $p['slug'] || $r->post_title !== $p['title'] || $r->post_excerpt !== ( $p['e'] ?? '' ) || $r->post_date !== get_post( (int) $it )->post_date ) $err[] = "fields $it";
		if ( ! empty( $p['t'] ) && $p['t'] . $p['d'] !== $wpdb->get_var( "SELECT CONCAT(title,description) FROM {$wpdb->prefix}aioseo_posts WHERE post_id=$id" ) ) $err[] = "seo $it"; }
	echo "published $pub bad $bad "; foreach ( $wpdb->get_results( "SELECT element_type e,COUNT(*) n,MIN(element_id) a,MAX(element_id) b FROM $t WHERE language_code='$L' GROUP BY 1" ) as $r ) echo "$r->e $r->n ($r->a-$r->b); "; }
wp_defer_term_counting( false );
echo "\n$do " . ( $go ? 'GO' : 'DRY' ) . " done $n skipped $skip notes " . wp_json_encode( $err, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . "\n";
