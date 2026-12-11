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

	<?php if ( $tn_count || ! comments_open() ) : ?>
		<?php comment_form(); ?>
	<?php else : // no comments yet: the form waits behind one button instead of filling a phone screen (a link to #respond opens it) ?>
		<details class="tn-comment-toggle">
			<summary>Γράψτε σχόλιο</summary>
			<?php comment_form( array( 'title_reply' => '', 'title_reply_before' => '', 'title_reply_after' => '' ) ); ?>
		</details>
	<?php endif; ?>
</section>
