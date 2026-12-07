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
	<?php echo tn_ad( 'sidebar' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in tn_ad() ?>
	<?php dynamic_sidebar( 'tn-sidebar' ); ?>
</aside>
