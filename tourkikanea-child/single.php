<?php
defined( 'ABSPATH' ) || exit;
get_header();
?>
<div class="tn-wrap tn-layout">
	<div>
		<?php
		while ( have_posts() ) :
			the_post();
			$tn_url   = rawurlencode( get_permalink() );
			$tn_title = rawurlencode( get_the_title() );
			?>
			<article id="post-<?php the_ID(); ?>" <?php post_class( 'tn-article' ); ?>>
				<header class="tn-article-head">
					<?php tn_kicker(); ?>
					<h1><?php the_title(); ?></h1>
					<div class="tn-meta">
						<?php tn_date(); ?>
						<?php if ( get_the_modified_date( 'Ymd' ) !== get_the_date( 'Ymd' ) ) : ?>
							<span>Ενημερώθηκε: <?php echo esc_html( get_the_modified_date( 'j F Y' ) ); ?></span>
						<?php endif; ?>
					</div>
				</header>

				<?php if ( has_post_thumbnail() && ! tn_content_has_lead_media() ) : ?>
					<figure class="tn-featured">
						<?php the_post_thumbnail( 'large', array( 'loading' => 'eager', 'fetchpriority' => 'high' ) ); ?>
						<?php if ( get_the_post_thumbnail_caption() ) : ?>
							<figcaption><?php the_post_thumbnail_caption(); ?></figcaption>
						<?php endif; ?>
					</figure>
				<?php endif; ?>

				<div class="tn-content">
					<?php
					the_content();
					wp_link_pages();
					?>
				</div>

				<?php the_tags( '<ul class="tn-tags"><li>', '</li><li>', '</li></ul>' ); ?>

				<div class="tn-share">
					<span>Κοινοποίηση</span>
					<a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo $tn_url; // phpcs:ignore -- rawurlencoded ?>" target="_blank" rel="noopener">Facebook</a>
					<a href="https://twitter.com/intent/tweet?url=<?php echo $tn_url; ?>&amp;text=<?php echo $tn_title; // phpcs:ignore ?>" target="_blank" rel="noopener">X</a>
					<a href="https://api.whatsapp.com/send?text=<?php echo $tn_title . '%20' . $tn_url; // phpcs:ignore ?>" target="_blank" rel="noopener">WhatsApp</a>
					<a href="viber://forward?text=<?php echo $tn_title . '%20' . $tn_url; // phpcs:ignore ?>">Viber</a>
					<a href="mailto:?subject=<?php echo $tn_title; ?>&amp;body=<?php echo $tn_url; // phpcs:ignore ?>">Email</a>
				</div>

				<nav class="tn-postnav" aria-label="Άλλα άρθρα">
					<div class="prev"><?php previous_post_link( '%link', '<small>← Προηγούμενο</small>%title' ); ?></div>
					<div class="next"><?php next_post_link( '%link', '<small>Επόμενο →</small>%title' ); ?></div>
				</nav>
			</article>

			<?php
			$tn_cat = tn_primary_cat();
			if ( $tn_cat ) :
				$tn_rel = tn_query( array( 'cat' => $tn_cat->term_id, 'posts_per_page' => 3, 'post__not_in' => array( get_the_ID() ) ) );
				if ( $tn_rel->have_posts() ) :
					?>
					<section class="tn-related">
						<div class="tn-section-head">
							<h2 class="tn-section-title">Σχετικά: <?php echo esc_html( $tn_cat->name ); ?></h2>
						</div>
						<div class="tn-grid">
							<?php
							while ( $tn_rel->have_posts() ) :
								$tn_rel->the_post();
								tn_card();
							endwhile;
							?>
						</div>
					</section>
					<?php
				endif;
				wp_reset_postdata();
			endif;

			if ( comments_open() || get_comments_number() ) {
				comments_template();
			}
		endwhile;
		?>
	</div>
	<?php get_sidebar(); ?>
</div>
<?php
get_footer();
