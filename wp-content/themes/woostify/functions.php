<?php
/**
 * Woostify
 *
 * @package woostify
 */

// Define constants.
define('WOOSTIFY_VERSION', '2.6.1');
define('WOOSTIFY_PRO_MIN_VERSION', '1.7.2');
define('WOOSTIFY_THEME_DIR', get_template_directory() . '/');
define('WOOSTIFY_THEME_URI', get_template_directory_uri() . '/');

// Woostify svgs icon.
require_once WOOSTIFY_THEME_DIR . 'inc/class-woostify-icon.php';

// Woostify functions, hooks.
require_once WOOSTIFY_THEME_DIR . 'inc/woostify-functions.php';
require_once WOOSTIFY_THEME_DIR . 'inc/woostify-template-hooks.php';
require_once WOOSTIFY_THEME_DIR . 'inc/woostify-template-builder.php';
require_once WOOSTIFY_THEME_DIR . 'inc/woostify-template-functions.php';

// Woostify generate css.
require_once WOOSTIFY_THEME_DIR . 'inc/customizer/class-woostify-webfont-loader.php';
require_once WOOSTIFY_THEME_DIR . 'inc/customizer/class-woostify-fonts-helpers.php';
require_once WOOSTIFY_THEME_DIR . 'inc/customizer/class-woostify-get-css.php';

// Woostify customizer.
require_once WOOSTIFY_THEME_DIR . 'inc/class-woostify.php';
require_once WOOSTIFY_THEME_DIR . 'inc/customizer/class-woostify-customizer.php';

// Woostify woocommerce.
if (woostify_is_woocommerce_activated()) {
	require_once WOOSTIFY_THEME_DIR . 'inc/woocommerce/class-woostify-woocommerce.php';
	require_once WOOSTIFY_THEME_DIR . 'inc/woocommerce/class-woostify-adjacent-products.php';
	require_once WOOSTIFY_THEME_DIR . 'inc/woocommerce/woostify-woocommerce-template-functions.php';
	require_once WOOSTIFY_THEME_DIR . 'inc/woocommerce/woostify-woocommerce-archive-product-functions.php';
	require_once WOOSTIFY_THEME_DIR . 'inc/woocommerce/woostify-woocommerce-single-product-functions.php';
	require_once WOOSTIFY_THEME_DIR . 'inc/woocommerce/woostify-woocommerce-query-update.php';
	require_once WOOSTIFY_THEME_DIR . 'inc/admin/class-woostify-product-video.php';
}

// Woostify admin.
require_once WOOSTIFY_THEME_DIR . 'inc/admin/class-woostify-admin.php';
require_once WOOSTIFY_THEME_DIR . 'inc/admin/class-woostify-meta-boxes.php';

// Compatibility.
require_once WOOSTIFY_THEME_DIR . 'inc/compatibility/class-woostify-divi-builder.php';

/**
 * Note: Do not add any custom code here. Please use a custom plugin so that your customizations aren't lost during updates.
 */
// Remove "Showing X-Y of Z results" and "Default sorting" dropdown on WooCommerce shop/archives
add_action( 'init', 'tsc_swap_catalog_sorting_for_search' );
function tsc_swap_catalog_sorting_for_search() {
	remove_action( 'woocommerce_before_shop_loop', 'woocommerce_result_count', 20 );
	remove_action( 'woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30 );
	add_action( 'woocommerce_before_shop_loop', 'tsc_shop_product_search_bar', 30 );
}

// Output a WooCommerce product search bar where sorting used to be
function tsc_shop_product_search_bar() {
	if ( ! is_shop() && ! is_product_taxonomy() ) {
		return;
	}
	echo '<div class="tsc-shop-search-wrap">';
	get_product_search_form();
	echo '</div>';
}
// 1. Change the first breadcrumb label from "Home" to "Shop"
add_filter( 'woocommerce_breadcrumb_defaults', 'tsc_breadcrumb_home_to_shop' );
function tsc_breadcrumb_home_to_shop( $defaults ) {
	$defaults['home'] = _x( 'Shop', 'breadcrumb', 'woocommerce' );
	return $defaults;
}

// 2. Change the actual URL of that first breadcrumb link to the Shop page
add_filter( 'woocommerce_breadcrumb_home_url', 'tsc_breadcrumb_home_url_to_shop' );
function tsc_breadcrumb_home_url_to_shop() {
	$shop_url = wc_get_page_permalink( 'shop' );
	return $shop_url ? $shop_url : home_url( '/?post_type=product' );
}
// Replace WooCommerce's default blue "No products were found" box with a custom empty state
add_action( 'init', 'tsc_custom_no_products_found_setup' );
function tsc_custom_no_products_found_setup() {
	remove_action( 'woocommerce_no_products_found', 'wc_no_products_found', 10 );
	add_action( 'woocommerce_no_products_found', 'tsc_render_no_products_found', 10 );
}

function tsc_render_no_products_found() {
	$shop_url = wc_get_page_permalink( 'shop' );
	if ( ! $shop_url ) {
		$shop_url = home_url( '/?post_type=product' );
	}
	$search_query = get_search_query();
	?>
	<div class="tsc-empty-search-card">
		<span class="tsc-empty-kicker">No Matches Found</span>
		<h2 class="tsc-empty-title">
			<?php
			if ( $search_query ) {
				printf( esc_html__( 'We couldn’t find any pieces matching “%s”', 'woostify' ), esc_html( $search_query ) );
			} else {
				esc_html_e( 'This product is currently unavailable', 'woostify' );
			}
			?>
		</h2>
		<p class="tsc-empty-subtitle">
			Try searching with a different keyword, or return to the full collection to explore our latest arrivals.
		</p>

		<div class="tsc-empty-search-form">
			<?php get_product_search_form(); ?>
		</div>

		<a class="tsc-empty-shop-btn" href="<?php echo esc_url( $shop_url ); ?>">
			&larr; Back to Shop
		</a>
	</div>
	<?php
}
// 1. Remove "Downloads" tab from My Account navigation
add_filter( 'woocommerce_account_menu_items', 'tsc_customize_my_account_tabs' );
function tsc_customize_my_account_tabs( $items ) {
	unset( $items['downloads'] );
	return $items;
}

// 2. Add a custom boutique banner/card at the top of the My Account Dashboard
add_action( 'woocommerce_account_dashboard', 'tsc_custom_account_dashboard_banner', 5 );
function tsc_custom_account_dashboard_banner() {
	$shop_url = wc_get_page_permalink( 'shop' );
	?>
	<div class="tsc-account-welcome-card">
		<span class="tsc-account-badge">The Style Closet Member</span>
		<h3>Welcome to Your Personal Wardrobe Hub</h3>
		<p>Track your orders, manage your saved delivery addresses, and update your profile details anytime.</p>
		<a href="<?php echo esc_url( $shop_url ? $shop_url : home_url( '/?post_type=product' ) ); ?>" class="tsc-account-shop-link">
			Explore New Arrivals &rarr;
		</a>
	</div>
	<?php
}
add_action( 'wp_footer', 'tsc_login_then_register_toggle_script' );
function tsc_login_then_register_toggle_script() {
	if ( ! is_account_page() || is_user_logged_in() ) {
		return;
	}
	?>
	<script>
	document.addEventListener('DOMContentLoaded', function () {
		var loginWrap = document.getElementById('customer_login');
		if (!loginWrap) return;

		var col1 = loginWrap.querySelector('.u-column1, .col-1');
		var col2 = loginWrap.querySelector('.u-column2, .col-2');
		if (!col1 || !col2) return;

		loginWrap.classList.remove('tsc-auth-step-register');
		loginWrap.classList.add('tsc-auth-step-login');

		if (!col1.querySelector('.tsc-auth-toggle-wrap')) {
			var toRegister = document.createElement('div');
			toRegister.className = 'tsc-auth-toggle-wrap';
			toRegister.innerHTML = '<span>New to The Style Closet?</span><button type="button" class="button tsc-auth-toggle-btn" id="tsc-show-register">Create an account</button>';
			col1.appendChild(toRegister);
		}

		if (!col2.querySelector('.tsc-auth-toggle-wrap')) {
			var toLogin = document.createElement('div');
			toLogin.className = 'tsc-auth-toggle-wrap';
			toLogin.innerHTML = '<span>Already have an account?</span><button type="button" class="button tsc-auth-toggle-btn" id="tsc-show-login">Log in</button>';
			col2.appendChild(toLogin);
		}

		document.addEventListener('click', function (e) {
			if (e.target && e.target.id === 'tsc-show-register') {
				loginWrap.classList.remove('tsc-auth-step-login');
				loginWrap.classList.add('tsc-auth-step-register');
			}
			if (e.target && e.target.id === 'tsc-show-login') {
				loginWrap.classList.remove('tsc-auth-step-register');
				loginWrap.classList.add('tsc-auth-step-login');
			}
		});
	});
	</script>
	<?php
}
// 1. After registration: log the new user out and send them to the Login screen (My Account page)
add_filter( 'woocommerce_registration_redirect', 'tsc_register_to_login_first' );
function tsc_register_to_login_first( $redirect ) {
	if ( is_user_logged_in() && ! current_user_can( 'manage_options' ) ) {
		wp_logout();
		wp_set_current_user( 0 );
	}
	return add_query_arg( 'registered', '1', wc_get_page_permalink( 'myaccount' ) );
}

// 2. Show a confirmation notice on the Login screen after registering
add_action( 'woocommerce_before_customer_login_form', 'tsc_show_registered_notice' );
function tsc_show_registered_notice() {
	if ( isset( $_GET['registered'] ) && $_GET['registered'] === '1' ) {
		wc_print_notice( 'Account created! Please log in with your credentials to continue.', 'success' );
	}
}

// 3. After logging in: redirect customers to the Home page
add_filter( 'woocommerce_login_redirect', 'tsc_login_to_home_page', 10, 2 );
function tsc_login_to_home_page( $redirect, $user ) {
	if ( isset( $user->roles ) && in_array( 'administrator', (array) $user->roles, true ) ) {
		return $redirect;
	}
	return home_url( '/' );
}
add_filter( 'woocommerce_add_to_cart_validation', 'require_login_before_add_to_cart', 10, 3 );
function require_login_before_add_to_cart( $passed, $product_id, $quantity ) {
    if ( ! is_user_logged_in() ) {
        wc_add_notice( __( 'Please log in or register to add items to your cart.', 'woocommerce' ), 'error' );
        wp_safe_redirect( wc_get_page_permalink( 'myaccount' ) );
        exit;
    }
    return $passed;
}