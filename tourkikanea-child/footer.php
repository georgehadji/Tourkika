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

<dialog class="tn-saved" id="tn-saved" aria-labelledby="tn-saved-title">
	<h2 id="tn-saved-title">Αποθηκευμένα άρθρα</h2>
	<p>Μένουν μόνο σε αυτή τη συσκευή.</p>
	<ul></ul>
	<form method="dialog"><button type="submit">Κλείσιμο</button></form>
</dialog>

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
// Stories new since the reader's last visit get «Νέο», counted in the top bar. The browser keeps the time; nothing leaves it.
(function () {
	// A visit ends after 30 minutes without a page view, in any tab; until then reloads and new tabs keep the same marks.
	var now = Date.now(), last, prev;
	try {
		last = +localStorage.getItem('tn-last') || 0;
		prev = +localStorage.getItem('tn-prev') || 0;
		if (now - last > 30 * 60000) { prev = last; localStorage.setItem('tn-prev', String(prev)); }
		localStorage.setItem('tn-last', String(now));
	} catch (e) { return; }
	if (!prev) return; // first visit: everything is new, so nothing is marked
	var seen = {};
	document.querySelectorAll('main time[datetime]').forEach(function (t) {
		var item = t.closest('.tn-card, li, .tn-lead-main, .tn-river article'), a = item && item.querySelector('h2 a, h3 a');
		if (!a || !(Date.parse(t.dateTime) > prev)) return;
		item.classList.add('tn-new');
		seen[a.href] = 1;
	});
	var n = Object.keys(seen).length, end = document.querySelector('.tn-topbar-end');
	if (!n || !end) return;
	var c = document.createElement('span');
	c.className = 'tn-new-count';
	c.innerHTML = n + (n === 1 ? ' νέο' : ' νέα') + '<span> από την τελευταία σας επίσκεψη</span>';
	end.insertBefore(c, end.firstChild);
})();
// Search answers while the reader types: the first six matching articles, from WordPress's own search.
(function () {
	var form = document.querySelector('.tn-search'), input = form && form.querySelector('input'), api = form && form.dataset.api;
	if (!input || !api || !window.fetch) return;
	var box = document.createElement('div'), timer, seq = 0;
	box.className = 'tn-suggest';
	box.hidden = true;
	box.setAttribute('aria-live', 'polite');
	form.appendChild(box);
	input.setAttribute('autocomplete', 'off');
	var hide = function () { seq++; box.hidden = true; }; // also drops a reply still on its way
	var decode = function (s) { var d = document.createElement('textarea'); d.innerHTML = s; return d.value; }; // titles arrive as HTML (&#8211;)
	var item = function (href, text, cls) {
		var li = document.createElement('li'), a = document.createElement('a');
		a.href = href; a.textContent = text; if (cls) li.className = cls;
		li.appendChild(a); return li;
	};
	var render = function (list, q) {
		var ul = document.createElement('ul');
		list.forEach(function (r) { ul.appendChild(item(r.url, decode(r.title))); });
		ul.appendChild(item(form.action + (form.action.indexOf('?') < 0 ? '?' : '&') + 's=' + encodeURIComponent(q), list.length ? 'Όλα τα αποτελέσματα' : 'Κανένα άρθρο ακόμα: αναζήτηση σε όλο το site', 'tn-suggest-all'));
		box.replaceChildren(ul);
		box.hidden = false;
	};
	input.addEventListener('input', function () {
		clearTimeout(timer);
		var q = input.value.trim(), my = ++seq;
		if (q.length < 3) return hide();
		timer = setTimeout(function () {
			fetch(api + (api.indexOf('?') < 0 ? '?' : '&') + 'subtype=post&per_page=6&_fields=title,url&search=' + encodeURIComponent(q))
				.then(function (r) { return r.ok ? r.json() : null; })
				.then(function (list) { if (my === seq) Array.isArray(list) ? render(list, q) : hide(); }) // an error is not "no articles"
				.catch(function () {});
		}, 250);
	});
	// Down arrow steps from the box into the results; Escape closes them and returns to the box.
	form.addEventListener('keydown', function (e) {
		var links = [].slice.call(box.querySelectorAll('a')), i = links.indexOf(document.activeElement);
		if (e.key === 'Escape' && !box.hidden) { hide(); input.focus(); }
		else if (box.hidden || !links.length) return;
		else if (e.key === 'ArrowDown') { e.preventDefault(); links[Math.min(i + 1, links.length - 1)].focus(); }
		else if (e.key === 'ArrowUp' && i >= 0) { e.preventDefault(); (i ? links[i - 1] : input).focus(); }
	});
	// Safari and iPhones do not focus a link on click, so wait for the click to land before closing.
	form.addEventListener('focusout', function () { setTimeout(function () { if (!form.contains(document.activeElement)) hide(); }, 200); });
	document.addEventListener('click', function (e) { if (!form.contains(e.target)) hide(); });
})();
// Selecting a sentence in an article offers to share it as a quote with the link.
(function () {
	var body = document.querySelector('.tn-article .tn-content');
	if (!body || !window.getSelection) return;
	var btn = document.createElement('button'), quote = '', timer;
	btn.type = 'button';
	btn.className = 'tn-quote-share';
	btn.textContent = 'Κοινοποίηση αποσπάσματος';
	btn.hidden = true;
	body.after(btn); // next in the tab order after the text; no ancestor is positioned, so top/left are page coordinates
	btn.addEventListener('mousedown', function (e) { e.preventDefault(); }); // keep the selection while clicking
	document.addEventListener('selectionchange', function () {
		clearTimeout(timer);
		timer = setTimeout(function () {
			var sel = getSelection(), text = sel.toString().replace(/\s+/g, ' ').trim();
			if (text.length < 12 || !sel.rangeCount || !body.contains(sel.anchorNode) || !body.contains(sel.focusNode)) { btn.hidden = true; return; }
			quote = text.length > 220 ? text.slice(0, 219) + '…' : text;
			var r = sel.getRangeAt(0).getBoundingClientRect();
			btn.hidden = false;
			// under the selection: the phone's own copy menu sits above it
			btn.style.top = (r.bottom + scrollY + 8) + 'px';
			btn.style.left = Math.max(8, Math.min(r.left + scrollX + r.width / 2 - btn.offsetWidth / 2, document.documentElement.clientWidth - btn.offsetWidth - 8)) + 'px';
		}, 150);
	});
	btn.addEventListener('click', function () {
		var msg = '«' + quote + '»', url = location.origin + location.pathname;
		if (navigator.share) navigator.share({ text: msg, url: url }).catch(function () {});
		else window.open('https://twitter.com/intent/tweet?text=' + encodeURIComponent(msg) + '&url=' + encodeURIComponent(url), '_blank', 'noopener');
		btn.hidden = true;
	});
})();
// «Αποθήκευση» keeps an article for later in this browser; «Αποθηκευμένα» in the top bar lists them.
(function () {
	var KEY = 'tn-saved', dlg = document.getElementById('tn-saved'), open = document.querySelector('.tn-saved-btn'), save = document.querySelector('.tn-save');
	if (!dlg || !dlg.showModal) return;
	var load = function () { try { return JSON.parse(localStorage.getItem(KEY)) || []; } catch (e) { return []; } };
	var store = function (l) { try { localStorage.setItem(KEY, JSON.stringify(l)); } catch (e) {} };
	var here = location.origin + location.pathname;
	var has = function (l) { return l.some(function (s) { return s.url === here; }); };
	var sync = function () {
		var l = load();
		open.hidden = !l.length;
		open.textContent = 'Αποθηκευμένα (' + l.length + ')';
		if (save) { save.hidden = false; save.setAttribute('aria-pressed', has(l) ? 'true' : 'false'); save.textContent = has(l) ? 'Αποθηκεύτηκε' : 'Αποθήκευση'; }
	};
	if (save) save.addEventListener('click', function () {
		var l = load().filter(function (s) { return s.url !== here; });
		if (save.getAttribute('aria-pressed') !== 'true') l.unshift({ url: here, title: save.dataset.title });
		store(l.slice(0, 50));
		sync();
	});
	var list = dlg.querySelector('ul');
	var fill = function () {
		list.replaceChildren();
		load().forEach(function (s) {
			var li = document.createElement('li'), a = document.createElement('a'), rm = document.createElement('button');
			a.href = s.url; a.textContent = s.title;
			rm.type = 'button'; rm.textContent = 'Αφαίρεση'; rm.setAttribute('aria-label', 'Αφαίρεση: ' + s.title);
			rm.addEventListener('click', function () {
				store(load().filter(function (x) { return x.url !== s.url; }));
				sync(); fill();
				if (!list.children.length) { dlg.close(); (save || document.querySelector('.tn-theme')).focus(); } // the list button is hidden now
			});
			li.append(a, rm); list.appendChild(li);
		});
	};
	open.addEventListener('click', function () { fill(); dlg.showModal(); });
	// A click on the backdrop closes it; the dialog's own padding is the dialog too, so test the position.
	dlg.addEventListener('click', function (e) {
		var r = dlg.getBoundingClientRect();
		if (e.target === dlg && (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom)) dlg.close();
	});
	// Phones: the sheet follows the finger down; let go fast or past half its height and it closes.
	var phone = matchMedia('(max-width: 760px)'), y0 = null, dy = 0, pts = [];
	dlg.addEventListener('pointerdown', function (e) {
		if (!phone.matches || e.button > 0 || list.contains(e.target) || e.target.closest('button')) return;
		y0 = e.clientY; dy = 0; pts = [[e.timeStamp, e.clientY]];
		dlg.setPointerCapture(e.pointerId);
		dlg.style.transition = 'none';
	});
	dlg.addEventListener('pointermove', function (e) {
		if (y0 === null) return;
		dy = e.clientY - y0;
		var h = dlg.offsetHeight, up = -dy; // upward it resists more the further it goes
		dlg.style.translate = '0 ' + (dy < 0 ? -(up * h * .55 / (h + .55 * up)) : dy) + 'px';
		pts.push([e.timeStamp, e.clientY]); if (pts.length > 5) pts.shift();
	});
	var drop = function () {
		if (y0 === null) return;
		y0 = null;
		var a = pts[0], b = pts[pts.length - 1], v = (b[1] - a[1]) / Math.max(1, b[0] - a[0]) * 1000; // px/s at release
		dlg.style.transition = ''; dlg.style.translate = ''; // CSS takes over from where the finger left it
		if (dy + v / 1000 * .998 / (1 - .998) > dlg.offsetHeight / 2) dlg.close();
	};
	dlg.addEventListener('pointerup', drop);
	dlg.addEventListener('pointercancel', drop);
	sync();
})();
// Thumbnails still loading fade in when they arrive.
document.querySelectorAll('.tn-thumb img').forEach(function (img) {
	if (img.complete) return;
	img.classList.add('tn-fade');
	var done = function () { img.classList.remove('tn-fade'); };
	img.addEventListener('load', done, { once: true });
	img.addEventListener('error', done, { once: true });
});
// Phones, articles: the bar slides away while reading down and comes back on the first move up.
(function () {
	var nav = document.querySelector('.single .tn-nav');
	if (!nav) return;
	var wide = matchMedia('(min-width: 1025px)'), last = scrollY, busy = false;
	addEventListener('scroll', function () {
		if (busy) return;
		busy = true;
		requestAnimationFrame(function () {
			busy = false;
			var y = scrollY, d = y - last;
			if (Math.abs(d) < 8) return; // ignore jitter
			nav.classList.toggle('is-tucked', d > 0 && y > nav.offsetHeight * 2 && !wide.matches && !nav.classList.contains('is-open'));
			last = y;
		});
	}, { passive: true });
})();
</script>
<?php wp_footer(); ?>
</body>
</html>
