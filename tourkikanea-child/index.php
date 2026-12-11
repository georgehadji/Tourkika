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
	$tn_title = wp_strip_all_tags( get_the_archive_title() ); // its "Κατηγορία:" prefix is dropped in functions.php
	$tn_desc  = wp_strip_all_tags( get_the_archive_description() );
} elseif ( tn_is_videos() ) {
	$tn_title = 'Βίντεο';
	$tn_desc  = '';
} else {
	$tn_title = 'Όλα τα άρθρα';
	$tn_desc  = '';
}
?>
<div class="tn-wrap">
	<header class="tn-archive-head">
		<?php tn_breadcrumb_nav(); ?>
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
					<?php $tn_lead = $tn_first && is_category(); // a category's newest story leads its first page, as on the front page ?>
					<article <?php post_class( $tn_lead ? 'tn-river-lead' : '' ); ?>>
						<?php tn_thumb( null, $tn_lead ? 'large' : 'medium_large', true, $tn_first ); ?>
						<div>
							<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
							<p class="tn-excerpt"><?php echo esc_html( tn_excerpt( 30 ) ); ?></p>
							<?php tn_meta(); ?>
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
					'prev_text' => 'Νεότερα',
					'next_text' => 'Παλαιότερα',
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
