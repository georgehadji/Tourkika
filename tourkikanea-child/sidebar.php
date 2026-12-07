<?php defined( 'ABSPATH' ) || exit; ?>
<aside class="tn-sidebar" aria-label="Πλαϊνή στήλη">
	<section class="tn-box">
		<h2 class="tn-section-title">Τελευταία νέα</h2>
		<ol class="tn-list tn-latest-num" style="margin-top:14px">
			<?php
			$tn_latest = tn_query( array( 'posts_per_page' => 6, 'post__not_in' => is_singular() ? array( get_the_ID() ) : array() ) );
			while ( $tn_latest->have_posts() ) :
				$tn_latest->the_post();
				echo '<li><div>';
				printf( '<h3><a href="%s">%s</a></h3>', esc_url( get_permalink() ), esc_html( get_the_title() ) );
				echo '<div class="tn-meta">';
				tn_date();
				echo '</div></div></li>';
			endwhile;
			wp_reset_postdata();
			?>
		</ol>
	</section>
	<?php dynamic_sidebar( 'tn-sidebar' ); ?>
</aside>
