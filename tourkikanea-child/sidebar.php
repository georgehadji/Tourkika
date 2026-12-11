<?php defined( 'ABSPATH' ) || exit; ?>
<aside class="tn-sidebar" aria-label="Πλαϊνή στήλη">
	<section class="tn-box">
		<h2 class="tn-section-title">Τελευταία νέα</h2>
		<ol class="tn-wire">
			<?php
			$tn_latest = tn_query( array( 'posts_per_page' => 6, 'post__not_in' => is_singular() ? array( get_the_ID() ) : array() ) );
			while ( $tn_latest->have_posts() ) :
				$tn_latest->the_post();
				tn_wire_item();
			endwhile;
			wp_reset_postdata();
			?>
		</ol>
	</section>
	<?php
	$tn_pop = tn_popular_query( 5, is_singular() ? array( get_the_ID() ) : array() );
	if ( $tn_pop ) :
		?>
		<section class="tn-box tn-box--popular">
			<h2 class="tn-section-title">Δημοφιλή της εβδομάδας</h2>
			<ol class="tn-list tn-popular">
				<?php
				while ( $tn_pop->have_posts() ) :
					$tn_pop->the_post();
					tn_list_item( false );
				endwhile;
				wp_reset_postdata();
				?>
			</ol>
		</section>
	<?php endif; ?>
	<?php dynamic_sidebar( 'tn-sidebar' ); ?>
	<?php // Last, so on wide screens it stays in view while the article scrolls (style.css). ?>
	<?php echo tn_ad( 'sidebar' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in tn_ad() ?>
</aside>
