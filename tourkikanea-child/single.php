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
			$tn_title = rawurlencode( html_entity_decode( wp_strip_all_tags( get_the_title() ), ENT_QUOTES, 'UTF-8' ) ); // "–" and "&", not "&#8211;" and "&#038;", in the shared text
			$tn_live  = (string) get_post_meta( get_the_ID(), 'tn_live', true );
			?>
			<article id="post-<?php the_ID(); ?>" <?php post_class( 'live' === $tn_live || 'ended' === $tn_live ? 'tn-article tn-live' : 'tn-article' ); ?> data-tn-view="<?php echo esc_url( rest_url( 'tn/v1/view/' . get_the_ID() ) ); ?>">
				<header class="tn-article-head">
					<?php tn_breadcrumb_nav(); ?>
					<h1><?php the_title(); ?></h1>
					<?php $tn_orig = get_post_meta( get_the_ID(), 'tn_original_title', true ); ?>
					<?php if ( $tn_orig ) : ?>
						<?php $tn_src = tn_source_link(); // the original headline leads to the original article, so a reader can check the translation ?>
						<p class="tn-orig" lang="<?php echo esc_attr( tn_title_lang( $tn_orig ) ); ?>"><?php echo $tn_src ? '<a href="' . esc_url( $tn_src ) . '" rel="nofollow noopener">' . esc_html( $tn_orig ) . '</a>' : esc_html( $tn_orig ); ?></p>
					<?php endif; ?>
					<div class="tn-meta-row">
						<?php if ( 'live' === $tn_live ) : ?>
							<span class="tn-live-badge">Ζωντανή ενημέρωση</span>
						<?php elseif ( 'ended' === $tn_live ) : ?>
							<span class="tn-meta">Η ζωντανή ενημέρωση ολοκληρώθηκε</span>
						<?php endif; ?>
						<?php tn_meta( 'time', 'span', ! tn_primary_cat() ); // the trail above the headline already names the category ?>
						<?php
						// Edited 15 minutes or more after publishing: say when, as news sites do.
						$tn_mod = get_post_datetime( null, 'modified' );
						$tn_pub = get_post_datetime();
						if ( $tn_mod && $tn_pub && $tn_mod->getTimestamp() - $tn_pub->getTimestamp() >= 15 * MINUTE_IN_SECONDS ) :
							?>
							<span class="tn-meta">Ενημερώθηκε <time datetime="<?php echo esc_attr( $tn_mod->format( 'c' ) ); ?>" data-rel><?php echo esc_html( tn_greek_date( $tn_mod, 'time' ) ); ?></time></span>
						<?php endif; ?>
						<?php $tn_read = $tn_live ? '' : tn_read_time(); ?>
						<?php if ( $tn_read ) : ?>
							<span class="tn-meta"><?php echo esc_html( $tn_read ); ?></span>
						<?php endif; ?>
					</div>
				</header>

				<?php if ( has_post_thumbnail() && ! tn_content_has_lead_media() ) : ?>
					<figure class="tn-featured">
						<?php
						// Search engines read the featured image's alt: the media file's own, else the headline.
						$tn_alt = get_post_meta( get_post_thumbnail_id(), '_wp_attachment_image_alt', true );
						the_post_thumbnail( 'large', array( 'loading' => 'eager', 'fetchpriority' => 'high', 'alt' => $tn_alt ? $tn_alt : wp_strip_all_tags( get_the_title() ) ) );
						?>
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
					<button class="tn-share-native" type="button" hidden>Κοινοποίηση στο κινητό</button>
					<a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo $tn_url; // phpcs:ignore -- rawurlencoded ?>" target="_blank" rel="noopener">Facebook</a>
					<a href="https://twitter.com/intent/tweet?url=<?php echo $tn_url; ?>&amp;text=<?php echo $tn_title; // phpcs:ignore ?>" target="_blank" rel="noopener">X</a>
					<a href="https://api.whatsapp.com/send?text=<?php echo $tn_title . '%20' . $tn_url; // phpcs:ignore ?>" target="_blank" rel="noopener">WhatsApp</a>
					<a href="viber://forward?text=<?php echo $tn_title . '%20' . $tn_url; // phpcs:ignore ?>">Viber</a>
					<button class="tn-save" type="button" aria-pressed="false" data-title="<?php echo esc_attr( wp_strip_all_tags( get_the_title() ) ); ?>" hidden>Αποθήκευση</button>
				</div>

				<?php tn_newsletter_block(); ?>

				<nav class="tn-postnav" aria-label="Άλλα άρθρα">
					<div class="prev"><?php previous_post_link( '%link', '<small>Προηγούμενο</small>%title' ); ?></div>
					<div class="next"><?php next_post_link( '%link', '<small>Επόμενο</small>%title' ); ?></div>
				</nav>
			</article>

			<?php
			echo tn_ad( 'after' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in tn_ad()
			$tn_cat = tn_primary_cat();
			$tn_ids = tn_related_ids( get_the_ID() ); // the same three the in-article «Διαβάστε επίσης» leaves out
			if ( $tn_cat && count( $tn_ids ) >= 2 ) :
				$tn_rel = tn_query( array( 'post__in' => $tn_ids, 'orderby' => 'post__in', 'posts_per_page' => 3 ) );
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
