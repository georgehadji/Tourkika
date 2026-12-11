<?php defined( 'ABSPATH' ) || exit; ?>
</main>

<footer class="tn-footer">
	<div class="tn-wrap tn-footer-top">
		<div>
			<div class="tn-logo"><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><img src="<?php echo esc_url( get_stylesheet_directory_uri() . '/images/logo-dark.png?ver=' . wp_get_theme()->get( 'Version' ) ); ?>" width="350" height="40" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" loading="lazy"></a></div>
			<p><?php bloginfo( 'description' ); ?></p>
			<?php tn_follow_block(); ?>
		</div>
		<nav class="tn-footer-nav" aria-labelledby="tn-footer-sections">
			<h2 id="tn-footer-sections">Ενότητες</h2>
			<?php
			// One list: the footer menu from Appearance → Menus when there is one, else the front page's sections in its order.
			$tn_footer_menu = wp_nav_menu( array(
				'theme_location' => 'tn-footer',
				'container'      => false,
				'menu_class'     => 'tn-footer-cats',
				'depth'          => 1,
				'fallback_cb'    => false,
				'echo'           => false,
			) );
			if ( $tn_footer_menu ) {
				echo $tn_footer_menu; // phpcs:ignore WordPress.Security.EscapeOutput -- built by wp_nav_menu
			} else {
				echo '<ul class="tn-footer-cats">';
				foreach ( TN_HOME_SECTIONS as $tn_cat ) {
					$tn_term = get_category( $tn_cat );
					if ( $tn_term && ! is_wp_error( $tn_term ) ) {
						printf( '<li><a href="%s">%s</a></li>', esc_url( get_category_link( $tn_term ) ), esc_html( $tn_term->name ) );
					}
				}
				printf( '<li><a href="%s">ΒΙΝΤΕΟ</a></li></ul>', esc_url( tn_videos_url() ) );
			}
			?>
		</nav>
	</div>
	<div class="tn-footer-bottom">
		<div class="tn-wrap tn-footer-legal">
			<span>© <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?></span>
			<?php
			// Privacy page: the one chosen in Settings → Privacy. Contact and terms: found by their addresses.
			$tn_legal = array_filter( array(
				'Επικοινωνία'        => tn_page_url( 'contact' ),
				'Δεοντολογία'        => tn_page_url( 'deontologia' ),
				'Πολιτική απορρήτου' => get_privacy_policy_url(),
				'Όροι χρήσης'        => tn_page_url( 'oroi-xrisis' ),
				'RSS'                => get_feed_link(),
			) );
			if ( $tn_legal || tn_ads_client() ) :
				?>
				<nav aria-label="Νομικά">
					<?php foreach ( $tn_legal as $tn_label => $tn_url ) : ?>
						<a href="<?php echo esc_url( $tn_url ); ?>"><?php echo esc_html( $tn_label ); ?></a>
					<?php endforeach; ?>
					<?php if ( tn_ads_client() ) : // reopens Google's consent message, so visitors can change their choice ?>
						<button class="tn-consent" type="button">Ρυθμίσεις απορρήτου</button>
					<?php endif; ?>
				</nav>
			<?php endif; ?>
		</div>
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
	// Escape closes the open menu and hands focus back to its button.
	document.addEventListener('keydown', function (e) {
		if (e.key !== 'Escape' || !nav.classList.contains('is-open')) return;
		nav.classList.remove('is-open');
		btn.setAttribute('aria-expanded', 'false');
		btn.focus();
	});
})();
// Wide screens: the menu keeps one row; sections that do not fit go under «Περισσότερα».
(function () {
	var menu = document.getElementById('tn-menu'), wide = window.matchMedia && matchMedia('(min-width: 1025px)');
	if (!menu || !wide) return;
	var items = [].slice.call(menu.children), more = document.createElement('li');
	more.className = 'tn-menu-more';
	more.innerHTML = '<button class="tn-more-btn" type="button" aria-expanded="false" aria-controls="tn-more-list">Περισσότερα</button><ul class="tn-more-list" id="tn-more-list"></ul>';
	var btn = more.firstChild, list = more.lastChild;
	// past the edge: the last item shown ends beyond the menu's right side (dropdowns are not counted)
	var over = function () { var last = menu.lastElementChild; return last && last.getBoundingClientRect().right > menu.getBoundingClientRect().right + 1; };
	var show = function (open) { more.classList.toggle('is-open', open); btn.setAttribute('aria-expanded', open ? 'true' : 'false'); };
	var fit = function () {
		show(false);
		items.forEach(function (li) { menu.appendChild(li); });
		if (more.parentNode) menu.removeChild(more);
		if (!wide.matches || !over()) return;
		menu.appendChild(more);
		for (var i = items.length - 1; i >= 0 && over(); i--) list.insertBefore(items[i], list.firstChild);
	};
	menu.classList.add('is-fit');
	fit();
	if (document.fonts) document.fonts.ready.then(fit);
	var raf; window.addEventListener('resize', function () { cancelAnimationFrame(raf); raf = requestAnimationFrame(fit); });
	btn.addEventListener('click', function () { show(!more.classList.contains('is-open')); });
	document.addEventListener('click', function (e) { if (!more.contains(e.target)) show(false); });
	document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && more.classList.contains('is-open')) { show(false); btn.focus(); } });
	// Tabbing past the list closes it, as a click elsewhere does.
	more.addEventListener('focusout', function (e) { if (!more.contains(e.relatedTarget)) show(false); });
	// Escape shuts the section dropdown under the pointer until the pointer leaves that section.
	document.addEventListener('keydown', function (e) {
		if (e.key !== 'Escape') return;
		[].forEach.call(menu.querySelectorAll(':scope > li:hover'), function (li) {
			li.classList.add('is-shut');
			li.addEventListener('mouseleave', function () { li.classList.remove('is-shut'); }, { once: true });
		});
	});
})();
// Dates under a day old read "πριν από 2 ώρες"; computed here so cached pages stay right.
(function () {
	var now = Date.now();
	document.querySelectorAll('time[data-rel]').forEach(function (t) {
		var m = Math.floor((now - Date.parse(t.dateTime)) / 60000);
		if (!(m >= 0 && m < 1440)) return;
		t.title = t.textContent;
		t.textContent = m < 1 ? 'μόλις τώρα' : m < 60 ? 'πριν από ' + m + (m === 1 ? ' λεπτό' : ' λεπτά')
			: 'πριν από ' + Math.floor(m / 60) + (m < 120 ? ' ώρα' : ' ώρες');
	});
	var root = document.documentElement, theme = document.querySelector('.tn-theme');
	if (theme) {
		var sync = function () { theme.textContent = root.dataset.theme === 'dark' ? 'Φωτεινό θέμα' : 'Σκούρο θέμα'; }; // names what a press will do
		theme.hidden = false;
		sync();
		theme.addEventListener('click', function () {
			var flip = function () {
				root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
				try { localStorage.setItem('tn-theme', root.dataset.theme); } catch (e) {}
				sync();
			};
			// Cross-fade the switch where the browser can; a hard cut otherwise or under reduced motion.
			if (document.startViewTransition && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
				document.startViewTransition(flip);
			} else {
				flip();
			}
		});
		// No saved choice yet: keep following the device setting.
		// Safari 13 and older have no addEventListener here; calling it would stop everything below.
		var scheme = matchMedia('(prefers-color-scheme: dark)');
		if (scheme.addEventListener) scheme.addEventListener('change', function (e) {
			var saved; try { saved = localStorage.getItem('tn-theme'); } catch (err) {}
			if (!saved) { root.dataset.theme = e.matches ? 'dark' : 'light'; sync(); }
		});
	}
	var consent = document.querySelector('.tn-consent');
	if (consent) {
		consent.addEventListener('click', function () {
			window.googlefc = window.googlefc || {};
			googlefc.callbackQueue = googlefc.callbackQueue || [];
			googlefc.callbackQueue.push(function () { googlefc.showRevocationMessage(); });
		});
	}
	// Most read: one count per article view (no cookie; the server keeps only the number).
	var read = document.querySelector('[data-tn-view]');
	if (read && navigator.sendBeacon) navigator.sendBeacon(read.dataset.tnView);
	var share = document.querySelector('.tn-share-native');
	if (share && navigator.share) {
		share.hidden = false;
		share.addEventListener('click', function () {
			navigator.share({ title: document.title, url: location.href }).catch(function () {});
		});
	}
})();
</script>
<?php wp_footer(); ?>
</body>
</html>
