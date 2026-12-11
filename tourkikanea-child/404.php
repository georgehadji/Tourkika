<?php
defined( 'ABSPATH' ) || exit;
get_header();
?>
<div class="tn-wrap">
	<div class="tn-page">
		<h1>Η σελίδα δεν βρέθηκε</h1>
		<p>Η διεύθυνση που ζητήσατε δεν υπάρχει ή έχει μετακινηθεί. Δοκιμάστε μια αναζήτηση:</p>
		<?php get_search_form(); ?>
		<?php
		$tn_q = tn_query( array( 'posts_per_page' => 5 ) );
		if ( $tn_q->have_posts() ) :
			?>
			<h2 class="tn-section-title" style="margin-top:32px">Πρόσφατα</h2>
			<ul class="tn-list">
				<?php
				while ( $tn_q->have_posts() ) :
					$tn_q->the_post();
					tn_list_item();
				endwhile;
				wp_reset_postdata();
				?>
			</ul>
		<?php endif; ?>
	</div>
</div>
<?php
get_footer();
