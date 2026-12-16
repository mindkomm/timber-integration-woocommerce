<?php
/**
 * Testing using Mantle Testkit.
 *
 * @link https://mantle.alley.com/docs/testing/testkit
 */

use Mantle\Testing\Utils;
use Timber\Integrations\WooCommerce\WooCommerceIntegration;
use Timber\Loader;
use Timber\Timber;

$wordpress_dir = dirname( __DIR__ ) . '/tmp/wordpress';

// Install WordPress for the tests inside the package instead of the shared /tmp/wordpress.
putenv( 'WP_CORE_DIR=' . $wordpress_dir );

/*
 * When this package is installed inside a WordPress project (e.g. in a theme's vendor folder),
 * Mantle would run the tests against the surrounding WordPress installation and load the
 * project's Composer autoloader in its installation subprocess. Use a separate WordPress
 * installation and the package's own autoloader instead.
 */
if ( str_contains( __DIR__, '/wp-content/' ) ) {
	putenv( 'WP_CONTENT_DIR_NAME=__timber-woocommerce-tests__' );

	define(
		'WP_PHP_BINARY',
		escapeshellarg( PHP_BINARY ) . ' -d auto_prepend_file=' . escapeshellarg( dirname( __DIR__ ) . '/vendor/autoload.php' )
	);
}

/*
 * Mantle installs the SQLite Database Integration plugin from its outdated main branch, which
 * causes deprecation notices on PHP 8.5. Put the latest stable release into the download cache of
 * the installation script, so that it’s used instead.
 *
 * @link https://github.com/alleyinteractive/mantle-ci/blob/HEAD/install-wp-tests.sh
 */
if ( ! file_exists( $wordpress_dir . '/wp-load.php' ) ) {
	$cache_dir = dirname( __DIR__ ) . '/tmp/cache';

	if ( ! is_dir( $cache_dir ) ) {
		mkdir( $cache_dir, 0777, true );
	}

	$sqlite_plugin = file_get_contents( 'https://downloads.wordpress.org/plugin/sqlite-database-integration.latest-stable.zip' );

	if ( false !== $sqlite_plugin ) {
		file_put_contents( $cache_dir . '/sqlite-database-integration-main.zip', $sqlite_plugin );
		putenv( 'CACHEDIR=' . $cache_dir );
	}
}

\Mantle\Testing\manager()
	->with_sqlite()
	->loaded( function() use ( $wordpress_dir ) {
		$woocommerce = $wordpress_dir . '/wp-content/plugins/woocommerce/woocommerce.php';

		if ( ! file_exists( $woocommerce ) ) {
			Utils::install_plugin( $wordpress_dir, 'woocommerce' );
		}

		require_once $woocommerce;

		Timber::init();
	} )
	// Create the WooCommerce database tables, options and roles.
	->on( 'setup_theme', fn() => \WC_Install::install() )
	->on( 'after_setup_theme', fn() => add_theme_support( 'woocommerce' ) )
	// WooCommerce only enables the product archive if a shop page exists on `init`.
	->on( 'woocommerce_register_post_type_product', fn( $args ) => [ ...$args, 'has_archive' => true ] )
	->on( 'timber/integrations', fn( $integrations ) => [ ...$integrations, new WooCommerceIntegration() ] )
	// WordPress only closes this output buffer on shutdown, which PHPUnit reports as risky.
	->on( 'wp_should_output_buffer_template_for_enhancement', fn() => false )
	// Load Twig templates from the tests folder.
	->on( 'timber/locations', function( $locations ) {
		$locations[ Loader::MAIN_NAMESPACE ][] = __DIR__ . '/views';

		return $locations;
	} )
	->install();
