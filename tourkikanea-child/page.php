<?php
/**
 * Pages (About, Contact, Sources, Terms...). Replaces the parent's page.php, which printed no title.
 */
defined( 'ABSPATH' ) || exit;
get_header();
?>
<div class="tn-wrap">
	<?php
	while ( have_posts() ) :
		the_post();
		// Elementor-built pages lay themselves out: no reading column or serif body around them.
		$tn_builder = tn_is_elementor_page();
		?>
		<article id="post-<?php the_ID(); ?>" <?php post_class( $tn_builder ? '' : 'tn-page' ); ?>>
			<h1 class="tn-page-title"><?php the_title(); ?></h1>
			<div class="<?php echo $tn_builder ? 'tn-builder' : 'tn-content'; ?>">
				<?php
				the_content();
				wp_link_pages();
				?>
			</div>
			<?php
			if ( comments_open() || get_comments_number() ) {
				comments_template();
			}
			?>
		</article>
	<?php endwhile; ?>
</div>
<?php
get_footer();
