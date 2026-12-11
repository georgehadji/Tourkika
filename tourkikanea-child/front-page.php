<?php
defined( 'ABSPATH' ) || exit;
get_header();

$tn_seen = array();

/* Lead: newest story, then a time-stamped wire of the next six. */
$tn_top = tn_query( array( 'posts_per_page' => 7 ) );
?>
<div class="tn-wrap">
	<section class="tn-lead" aria-label="Κύρια θέματα">
		<?php
		$tn_i = 0;
		while ( $tn_top->have_posts() ) :
			$tn_top->the_post();
			$tn_seen[] = get_the_ID();
			if ( 0 === $tn_i ) :
				?>
				<article class="tn-lead-main">
					<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
					<?php tn_meta( 'time' ); ?>
					<?php tn_thumb( null, 'large', true, true ); ?>
					<?php $tn_orig = get_post_meta( get_the_ID(), 'tn_original_title', true ); ?>
					<?php if ( $tn_orig ) : ?>
						<?php $tn_src = tn_source_link(); ?>
						<blockquote class="tn-press"<?php echo $tn_src ? ' cite="' . esc_url( $tn_src ) . '"' : ''; ?>>
							<p lang="<?php echo esc_attr( tn_title_lang( $tn_orig ) ); ?>"><?php echo $tn_src ? '<a href="' . esc_url( $tn_src ) . '" rel="nofollow noopener">' . esc_html( $tn_orig ) . '</a>' : esc_html( $tn_orig ); ?></p>
							<footer>Ο τίτλος στο πρωτότυπο</footer>
						</blockquote>
					<?php endif; ?>
					<?php $tn_ex = tn_excerpt( 40 ); ?>
					<?php if ( $tn_ex ) : ?>
						<p class="tn-excerpt"><?php echo esc_html( $tn_ex ); ?></p>
					<?php endif; ?>
				</article>
				<section class="tn-lead-side" aria-labelledby="tn-wire-title">
					<h2 class="tn-section-title" id="tn-wire-title">Στον τουρκικό Τύπο</h2>
					<ol class="tn-wire">
				<?php
			else :
				tn_wire_item();
			endif;
			$tn_i++;
		endwhile;
		if ( $tn_i > 0 ) {
			echo '</ol></section>';
		}
		wp_reset_postdata();
		?>
	</section>

	<?php
	/* Latest strip. */
	$tn_more = tn_query( array( 'posts_per_page' => 4, 'post__not_in' => $tn_seen ) );
	if ( $tn_more->have_posts() ) :
		?>
		<section class="tn-section">
			<div class="tn-section-head">
				<h2 class="tn-section-title">Πρόσφατα</h2>
				<a class="tn-more" href="<?php echo esc_url( get_category_link( 366 ) ); ?>">Όλα τα πρόσφατα</a>
			</div>
			<div class="tn-grid">
				<?php
				while ( $tn_more->have_posts() ) :
					$tn_more->the_post();
					$tn_seen[] = get_the_ID();
					tn_card();
				endwhile;
				wp_reset_postdata();
				?>
			</div>
		</section>
		<?php
	endif;

	/* Most read this week, as a ranked list without pictures so it does not repeat the grid above (shown once at least three stories have been read). */
	$tn_pop = tn_popular_query( 5, $tn_seen );
	if ( $tn_pop ) :
		?>
		<section class="tn-section">
			<div class="tn-section-head">
				<h2 class="tn-section-title">Δημοφιλή της εβδομάδας</h2>
			</div>
			<ol class="tn-list tn-ranked">
				<?php
				while ( $tn_pop->have_posts() ) :
					$tn_pop->the_post();
					$tn_seen[] = get_the_ID();
					tn_list_item();
				endwhile;
				wp_reset_postdata();
				?>
			</ol>
		</section>
		<?php
	endif;

	/* Videos: a dark band across the page, one large and up to four beside it (a swipe row on phones). Shown from three videos up. */
	$tn_vids = array_slice( array_diff( tn_video_ids(), $tn_seen ), 0, 5 );
	if ( count( $tn_vids ) >= 3 ) :
		$tn_vq = tn_query( array( 'post__in' => $tn_vids, 'orderby' => 'post__in', 'posts_per_page' => 5 ) );
		?>
		</div>
		<section class="tn-videos" aria-labelledby="tn-videos-title">
			<div class="tn-wrap">
				<div class="tn-section-head">
					<h2 class="tn-section-title" id="tn-videos-title">Βίντεο</h2>
					<a class="tn-more" href="<?php echo esc_url( tn_videos_url() ); ?>">Όλα τα βίντεο</a>
				</div>
				<div class="tn-videos-grid">
					<?php
					$tn_j = 0;
					while ( $tn_vq->have_posts() ) :
						$tn_vq->the_post();
						$tn_seen[] = get_the_ID();
						if ( 0 === $tn_j ) {
							echo '<div class="tn-videos-lead">';
							tn_card( array( 'size' => 'large' ) );
							echo '</div><div class="tn-videos-rail">';
						} else {
							tn_card( array( 'size' => 'medium' ) );
						}
						$tn_j++;
					endwhile;
					if ( $tn_j > 0 ) {
						echo '</div>';
					}
					wp_reset_postdata();
					?>
				</div>
			</div>
		</section>
		<div class="tn-wrap">
		<?php
	endif;

	/* Category sections, two per row: lead card + headline list each. A section whose newest story is over 30 days old is left out: old stories make the site look abandoned. */
	$tn_blocks = array();
	foreach ( TN_HOME_SECTIONS as $tn_id ) {
		$tn_cat = get_category( $tn_id );
		if ( ! $tn_cat instanceof WP_Term ) {
			continue;
		}
		$tn_q = tn_query( array( 'cat' => $tn_cat->term_id, 'posts_per_page' => 5, 'post__not_in' => $tn_seen ) );
		if ( $tn_q->have_posts() && tn_is_recent( $tn_q->posts[0]->post_date_gmt ) ) {
			$tn_blocks[] = array( $tn_cat, $tn_q );
			$tn_seen     = array_merge( $tn_seen, wp_list_pluck( $tn_q->posts, 'ID' ) );
		}
	}

	foreach ( array_chunk( $tn_blocks, 2 ) as $tn_pair ) :
		echo '<div class="tn-section"><div class="tn-cat-pair">';
		foreach ( $tn_pair as $tn_block ) :
			list( $tn_cat, $tn_q ) = $tn_block;
			?>
			<section aria-labelledby="tn-cat-<?php echo (int) $tn_cat->term_id; ?>">
				<div class="tn-section-head">
					<h2 class="tn-section-title" id="tn-cat-<?php echo (int) $tn_cat->term_id; ?>"><?php echo esc_html( $tn_cat->name ); ?></h2>
					<a class="tn-more" href="<?php echo esc_url( get_category_link( $tn_cat ) ); ?>">Περισσότερα</a>
				</div>
				<?php
				$tn_j = 0;
				while ( $tn_q->have_posts() ) :
					$tn_q->the_post();
					if ( 0 === $tn_j ) {
						tn_card( array( 'excerpt' => 22, 'cat' => false ) );
						echo '<ul class="tn-list" style="margin-top:18px">';
					} else {
						tn_list_item( false );
					}
					$tn_j++;
				endwhile;
				if ( $tn_j > 0 ) {
					echo '</ul>';
				}
				wp_reset_postdata();
				?>
			</section>
			<?php
		endforeach;
		echo '</div></div>';
	endforeach;
	?>
</div>
<?php
get_footer();
