<?php
/**
 * Comments in Greek. Replaces the parent's comments.php (English heading and navigation).
 */
defined( 'ABSPATH' ) || exit;

if ( post_password_required() ) {
	return;
}
$tn_count = (int) get_comments_number();
?>
<section id="comments" class="comments-area">
	<?php if ( have_comments() ) : ?>
		<h2 class="comments-title"><?php echo esc_html( 1 === $tn_count ? '1 σχόλιο' : number_format_i18n( $tn_count ) . ' σχόλια' ); ?></h2>
		<ol class="comment-list">
			<?php wp_list_comments( array( 'style' => 'ol', 'short_ping' => true, 'callback' => 'tn_comment' ) ); ?>
		</ol>
		<?php
		the_comments_pagination( array(
			'prev_text'          => 'Προηγούμενα',
			'next_text'          => 'Επόμενα',
			'aria_label'         => 'Σελίδες σχολίων',
			'screen_reader_text' => 'Σελίδες σχολίων',
		) );
		?>
	<?php endif; ?>

	<?php if ( ! comments_open() && $tn_count ) : ?>
		<p class="no-comments">Τα σχόλια έχουν κλείσει.</p>
	<?php endif; ?>

	<?php comment_form(); ?>
</section>
