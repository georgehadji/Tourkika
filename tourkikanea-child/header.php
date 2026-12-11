<?php defined( 'ABSPATH' ) || exit; ?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<script nowprocket data-no-optimize="1">
// Light or dark before first paint: the reader's saved choice, else the device setting. Not delayed by AccelerateWP.
(function () {
	var t; try { t = localStorage.getItem('tn-theme'); } catch (e) {}
	document.documentElement.dataset.theme = t || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
})();
</script>
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link screen-reader-text" href="#tn-main">Μετάβαση στο περιεχόμενο</a>

<header class="tn-header">
	<div class="tn-topbar">
		<div class="tn-wrap">
			<span class="tn-date"><?php echo esc_html( tn_greek_date( current_datetime(), 'weekday' ) ); ?><?php echo tn_last_update(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside ?></span>
			<span class="tn-topbar-end">
				<a href="<?php echo esc_url( get_category_link( 366 ) ); ?>">Όλη η επικαιρότητα</a>
				<?php if ( tn_page_url( 'contact' ) ) : ?>
					<a href="<?php echo esc_url( tn_page_url( 'contact' ) ); ?>">Επικοινωνία</a>
				<?php endif; ?>
				<button class="tn-saved-btn" type="button" aria-haspopup="dialog" aria-controls="tn-saved" hidden>Αποθηκευμένα</button>
				<button class="tn-theme" type="button" hidden>Σκούρο θέμα</button>
			</span>
		</div>
	</div>

	<div class="tn-masthead tn-wrap">
		<?php $tag = is_front_page() ? 'h1' : 'div'; ?>
		<<?php echo $tag; // phpcs:ignore ?> class="tn-logo">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
				<?php if ( has_custom_logo() ) : ?>
					<?php echo wp_get_attachment_image( get_theme_mod( 'custom_logo' ), 'full', false, array( 'alt' => get_bloginfo( 'name' ) ) ); ?>
				<?php else : // Both versions load; style.css shows the one that suits the theme. ?>
					<img class="tn-logo-light" src="<?php echo esc_url( get_stylesheet_directory_uri() . '/images/logo-light.png?ver=' . wp_get_theme()->get( 'Version' ) ); ?>" width="560" height="64" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
					<img class="tn-logo-dark" src="<?php echo esc_url( get_stylesheet_directory_uri() . '/images/logo-dark.png?ver=' . wp_get_theme()->get( 'Version' ) ); ?>" width="560" height="64" alt="">
				<?php endif; ?>
			</a>
		</<?php echo $tag; // phpcs:ignore ?>>
		<?php if ( get_bloginfo( 'description' ) ) : ?>
			<p class="tn-tagline"><?php bloginfo( 'description' ); ?></p>
		<?php endif; ?>
	</div>

	<nav class="tn-nav" aria-label="Κεντρικό μενού">
		<div class="tn-wrap">
			<button class="tn-menu-toggle" type="button" aria-expanded="false" aria-controls="tn-menu">Ενότητες</button>
			<?php tn_primary_menu(); ?>
			<form class="tn-search" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>" data-api="<?php echo esc_url( rest_url( 'wp/v2/search' ) ); ?>">
				<label class="screen-reader-text" for="tn-s">Αναζήτηση</label>
				<input id="tn-s" type="search" name="s" placeholder="Αναζήτηση…" value="<?php echo esc_attr( get_search_query() ); ?>">
			</form>
		</div>
	</nav>
	<?php tn_breaking_bar(); ?>
</header>

<main id="tn-main">
