<?php
// wp eval-file fixlk.php [go] : after publishing, turns Italian internal links into the language's own. Dry run without "go". Set $L and the id range.
$L = 'fa'; $from = 85998; $to = 86074; $pfx = 'fa';
global $wpdb; $t = $wpdb->prefix . 'icl_translations'; $map = array(); $n = 0; $un = array(); $bak = array(); $go = isset( $args[0] ) && 'go' === $args[0];
foreach ( $wpdb->get_results( "SELECT z.element_type et,z.element_id z,i.element_id i FROM $t z JOIN $t i ON i.trid=z.trid AND i.element_type=z.element_type AND i.language_code='it' WHERE z.language_code='$L' AND z.element_type IN ('post_post','post_page','tax_category')" ) as $r ) {
	$tax = 'tax_category' === $r->et;
	if ( $tax ) foreach ( array( 'z', 'i' ) as $k ) $r->$k = $wpdb->get_var( "SELECT term_id FROM $wpdb->term_taxonomy WHERE term_taxonomy_id=" . (int) $r->$k );
	do_action( 'wpml_switch_language', 'it' ); $a = $tax ? get_term_link( (int) $r->i, 'category' ) : get_permalink( $r->i );
	do_action( 'wpml_switch_language', $L ); $b = $tax ? get_term_link( (int) $r->z, 'category' ) : get_permalink( $r->z );
	if ( is_string( $a ) && is_string( $b ) ) $map[ trim( wp_parse_url( $a, PHP_URL_PATH ), '/' ) ] = trim( wp_parse_url( $b, PHP_URL_PATH ), '/' );
}
$rows = $wpdb->get_results( "SELECT ID,post_content c FROM $wpdb->posts WHERE ID BETWEEN $from AND $to AND post_type IN ('post','page')" ); $new = array();
foreach ( $rows as $p ) {
	$x = preg_replace_callback( '~(href="(?:https?://(?:www\.)?ilbackpacker\.it)?/)([^"?#]*)([^"]*")~', function ( $m ) use ( $map, $pfx, &$n, &$un ) {
		$k = trim( $m[2], '/' ); if ( $k === $pfx || 0 === strpos( $k, $pfx . '/' ) || 0 === strpos( $k, 'wp-content' ) ) return $m[0];
		if ( ! isset( $map[ $k ] ) ) { $un[ $k ] = ( $un[ $k ] ?? 0 ) + 1; return $m[0]; }
		$n++; return $m[1] . $map[ $k ] . ( '/' === substr( $m[2], -1 ) || '' === $m[2] ? '/' : '' ) . $m[3];
	}, $p->c );
	if ( null !== $x && $x !== $p->c ) { $bak[ $p->ID ] = $p->c; $new[ $p->ID ] = $x; }
}
if ( $go ) { file_put_contents( __DIR__ . '/bodies-before-links.json', wp_json_encode( $bak ) ); foreach ( $new as $id => $x ) { $wpdb->update( $wpdb->posts, array( 'post_content' => $x ), array( 'ID' => $id ) ); clean_post_cache( $id ); } }
echo count( $map ) . ' map ' . ( $go ? 'DONE' : 'DRY' ) . " links $n pages " . count( $new ) . ' unmapped ' . wp_json_encode( $un, JSON_UNESCAPED_SLASHES ) . "\n";
