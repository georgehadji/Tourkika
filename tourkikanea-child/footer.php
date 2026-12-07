<?php defined( 'ABSPATH' ) || exit; ?>
</main>

<footer class="tn-footer">
	<div class="tn-wrap tn-footer-top">
		<div>
			<div class="tn-logo"><a href="<?php echo esc_url( home_url( '/' ) ); ?>">TOURKIKA<span>NEA</span>.GR</a></div>
			<p><?php bloginfo( 'description' ); ?></p>
			<?php
			wp_nav_menu( array(
				'theme_location' => 'tn-footer',
				'container'      => false,
				'menu_class'     => 'tn-list',
				'depth'          => 1,
				'fallback_cb'    => false,
			) );
			?>
		</div>
		<nav aria-label="Ενότητες">
			<ul class="tn-footer-cats">
				<?php
				wp_list_categories( array(
					'orderby'    => 'count',
					'order'      => 'DESC',
					'number'     => 24,
					'exclude'    => TN_GENERIC_CATS,
					'title_li'   => '',
					'hide_empty' => true,
				) );
				?>
			</ul>
		</nav>
	</div>
	<div class="tn-footer-bottom">
		<div class="tn-wrap">© <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?></div>
	</div>
</footer>

<script>
(function () {
	var nav = document.querySelector('.tn-nav'), btn = nav && nav.querySelector('.tn-menu-toggle');
	if (!btn) return;
	btn.addEventListener('click', function () {
		var open = nav.classList.toggle('is-open');
		btn.setAttribute('aria-expanded', open ? 'true' : 'false');
	});
})();
</script>
<?php wp_footer(); ?>
</body>
</html>
