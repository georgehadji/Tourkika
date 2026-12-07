<?php
/**
 * Lists: category, tag, date, author, search, blog index.
 */
defined( 'ABSPATH' ) || exit;
get_header();

if ( is_search() ) {
	/* translators: %s: search query */
	$tn_title = sprintf( 'Αποτελέσματα για «%s»', get_search_query() );
	$tn_desc  = '';
} elseif ( is_archive() ) {
	$tn_title = wp_strip_all_tags( get_the_archive_title() );
	$tn_title = preg_replace( '/^[^:]+:\s*/u', '', $tn_title ); // drop "Κατηγορία:" prefix
	$tn_desc  = wp_strip_all_tags( get_the_archive_description() );
} else {
	$tn_title = 'Όλα τα άρθρα';
	$tn_desc  = '';
}
?>
<div class="tn-wrap">
	<header class="tn-archive-head">
		<h1><?php echo esc_html( $tn_title ); ?></h1>
		<?php if ( $tn_desc ) : ?>
			<p><?php echo esc_html( $tn_desc ); ?></p>
		<?php endif; ?>
	</header>
</div>

<div class="tn-wrap tn-layout">
	<div>
		<?php if ( have_posts() ) : ?>
			<div class="tn-river">
				<?php
				$tn_first = ! is_paged();
				while ( have_posts() ) :
					the_post();
					?>
					<article <?php post_class(); ?>>
						<?php tn_thumb( null, 'medium_large', true, $tn_first ); ?>
						<div>
							<?php tn_kicker(); ?>
							<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
							<p class="tn-excerpt"><?php echo esc_html( tn_excerpt( 30 ) ); ?></p>
							<div class="tn-meta"><?php tn_date(); ?></div>
						</div>
					</article>
					<?php
					$tn_first = false;
				endwhile;
				?>
			</div>
			<div class="tn-pagination">
				<?php
				echo paginate_links( array( // phpcs:ignore WordPress.Security.EscapeOutput
					'mid_size'  => 1,
					'prev_text' => '← Νεότερα',
					'next_text' => 'Παλαιότερα →',
				) );
				?>
			</div>
		<?php else : ?>
			<p>Δεν βρέθηκαν άρθρα.</p>
			<?php get_search_form(); ?>
		<?php endif; ?>
	</div>
	<?php get_sidebar(); ?>
</div>
<?php
get_footer();
