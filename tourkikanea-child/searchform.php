<?php
/**
 * get_search_form() markup (404, empty results). Replaces the parent's form, whose
 * label pointed at nothing and whose button had no name.
 */
defined( 'ABSPATH' ) || exit;
$tn_id = wp_unique_id( 'tn-s-' ); // the header already has a search box on the page
?>
<form class="tn-searchform" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label class="screen-reader-text" for="<?php echo esc_attr( $tn_id ); ?>">Αναζήτηση</label>
	<input id="<?php echo esc_attr( $tn_id ); ?>" type="search" name="s" placeholder="Αναζήτηση…" value="<?php echo esc_attr( get_search_query() ); ?>">
	<button type="submit">Αναζήτηση</button>
</form>
