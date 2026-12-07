<?php
/**
 * Read-only WordPress inventory for WP-CLI:
 *   wp eval-file wp-doctor-collect.php --path=/path/to/wordpress
 *
 * Output: JSON. No secrets, no writes.
 */
if ( ! defined( 'ABSPATH' ) ) {
	fwrite( STDERR, "Run with: wp eval-file wp-doctor-collect.php --path=/path/to/wordpress\n" );
	exit( 1 );
}

if ( ! function_exists( 'get_mu_plugins' ) ) {
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
}

global $wpdb;

$autoload_bytes = (int) $wpdb->get_var(
	"SELECT COALESCE(SUM(LENGTH(option_value)),0) FROM {$wpdb->options}
	  WHERE autoload IN ('yes','on','auto')"
);

$expired_transients = (int) $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM {$wpdb->options}
		  WHERE option_name LIKE %s AND option_value < %d",
		$wpdb->esc_like( '_transient_timeout_' ) . '%',
		time()
	)
);

$expired_site_transients = (int) $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM {$wpdb->options}
		  WHERE option_name LIKE %s AND option_value < %d",
		$wpdb->esc_like( '_site_transient_timeout_' ) . '%',
		time()
	)
);

$theme = wp_get_theme();
$mu    = get_mu_plugins();
$users = count_users();
$update_plugins = get_site_transient( 'update_plugins' );
$timezone = (string) get_option( 'timezone_string' );
if ( '' === $timezone ) {
	$offset   = (float) get_option( 'gmt_offset' );
	$timezone = 'UTC' . ( $offset >= 0 ? '+' : '' ) . $offset;
}

$cron_due = 0;
if ( function_exists( 'wp_get_ready_cron_jobs' ) ) {
	$cron_due = count( wp_get_ready_cron_jobs() );
}

$out = array(
	'generated_at'       => gmdate( 'c' ),
	'environment'        => array(
		'home'        => home_url( '/' ),
		'site_url'    => site_url( '/' ),
		'is_multisite'=> is_multisite(),
		'blog_id'     => get_current_blog_id(),
	),
	'core'               => array(
		'version'            => get_bloginfo( 'version' ),
		'language'           => get_locale(),
		'permalink_structure'=> (string) get_option( 'permalink_structure' ),
		'blog_public'        => (int) get_option( 'blog_public' ),
		'timezone'           => $timezone,
	),
	'runtime'            => array(
		'php'                => PHP_VERSION,
		'server'             => isset( $_SERVER['SERVER_SOFTWARE'] ) ? (string) $_SERVER['SERVER_SOFTWARE'] : '',
		'memory_limit'       => ini_get( 'memory_limit' ),
		'max_execution_time' => ini_get( 'max_execution_time' ),
		'wp_debug'           => defined( 'WP_DEBUG' ) && WP_DEBUG,
		'disallow_file_edit' => defined( 'DISALLOW_FILE_EDIT' ) && DISALLOW_FILE_EDIT,
		'disable_wp_cron'    => defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON,
	),
	'database'           => array(
		'version'            => $wpdb->db_version(),
		'table_prefix'       => $wpdb->prefix,
		'autoload_bytes'     => $autoload_bytes,
		'expired_transients' => $expired_transients,
		'expired_site_transients' => $expired_site_transients,
	),
	'theme'              => array(
		'name'    => $theme->get( 'Name' ),
		'version' => $theme->get( 'Version' ),
		'is_block'=> function_exists( 'wp_is_block_theme' ) && wp_is_block_theme(),
	),
	'plugins'            => array(
		'active'    => count( (array) get_option( 'active_plugins', array() ) ),
		'must_use'  => count( $mu ),
		'updates'   => ( is_object( $update_plugins ) && isset( $update_plugins->response ) )
			? count( (array) $update_plugins->response )
			: 0,
	),
	'content'            => array(
		'users_total'      => (int) ( $users['total_users'] ?? 0 ),
		'posts_published'  => (int) wp_count_posts( 'post' )->publish,
		'pages_published'  => (int) wp_count_posts( 'page' )->publish,
		'cron_due'         => $cron_due,
		'rewrite_rules'    => count( (array) get_option( 'rewrite_rules', array() ) ),
	),
	'cache'              => array(
		'external_object_cache' => wp_using_ext_object_cache(),
		'advanced_cache_dropin' => file_exists( WP_CONTENT_DIR . '/advanced-cache.php' ),
		'object_cache_dropin'   => file_exists( WP_CONTENT_DIR . '/object-cache.php' ),
	),
	'commerce'           => array(
		'woocommerce' => defined( 'WC_VERSION' ) ? WC_VERSION : null,
		'hpos'        => get_option( 'woocommerce_custom_orders_table_enabled' ),
	),
);

echo wp_json_encode( $out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) . "\n";
