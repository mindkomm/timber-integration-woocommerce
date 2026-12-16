<?php

namespace Timber\Integrations\WooCommerce\Tests;

use Timber\Integrations\WooCommerce\WooCommerce;

/**
 * Tests rendering of the Twig templates in tests/views/woocommerce.
 */
class Templates_Test extends WooCommerce_Test_Case {
	private function render( callable $callback ): string {
		ob_start();

		try {
			$callback();
		} finally {
			$output = ob_get_clean();
		}

		return trim( $output );
	}

	public function test_wc_get_template_renders_twig_template_once(): void {
		$this->visit( get_permalink( $this->create_simple_product()->get_id() ) );
		$GLOBALS['product'] = wc_get_product( get_queried_object_id() );

		$output = $this->render( fn() => wc_get_template( 'single-product/title.php', [ 'note' => 'Hello' ] ) );

		$this->assertSame( 'Twig title: Mug, Hello', $output );
	}

	public function test_wc_get_template_supports_variations(): void {
		$variation = $this->create_variation( $this->create_variable_product(), [ 'pa_color' => 'red' ] );
		$GLOBALS['product'] = $variation;

		$output = $this->render( fn() => wc_get_template( 'single-product/color.php' ) );

		$this->assertSame( 'Color: Red', $output );
	}

	public function test_wc_get_template_falls_back_to_php_template(): void {
		$output = $this->render( fn() => wc_get_template( 'loop/no-products-found.php' ) );

		$this->assertStringContainsString( 'woocommerce-no-products-found', $output );
	}

	/**
	 * The WooCommerce status screen uses the filter to find overridden templates.
	 */
	public function test_wc_get_template_filter_returns_path_when_not_rendering(): void {
		$GLOBALS['product'] = $this->create_simple_product();

		$output = $this->render( function() use ( &$located ) {
			$located = apply_filters( 'wc_get_template', '/default.php', 'single-product/title.php', [], '', '' );
		} );

		$this->assertSame( '', $output );
		$this->assertSame( __DIR__ . '/views/woocommerce/single-product/title.twig', $located );
	}

	public function test_template_context_filter(): void {
		$GLOBALS['product'] = $this->create_simple_product();

		add_filter( 'timber/woocommerce/template/context', function( $context, $template_name ) {
			$this->assertSame( 'single-product/title.php', $template_name );
			$context['wc'] = [ 'note' => 'Filtered' ];

			return $context;
		}, 10, 2 );

		$output = $this->render( fn() => wc_get_template( 'single-product/title.php' ) );

		$this->assertSame( 'Twig title: Mug, Filtered', $output );
	}

	public function test_wc_get_template_part_renders_twig_template_once(): void {
		$GLOBALS['product'] = $this->create_simple_product();

		$output = $this->render( fn() => wc_get_template_part( 'content', 'product' ) );

		$this->assertSame( 'Twig teaser: Mug', $output );
	}

	public function test_render_default_template_for_single_product(): void {
		$this->visit( get_permalink( $this->create_simple_product()->get_id() ) );

		$output = $this->render( fn() => WooCommerce::render_default_template() );

		$this->assertSame( 'Single: Mug', $output );
	}

	public function test_render_default_template_prefers_template_with_post_name(): void {
		$this->visit( get_permalink( $this->create_simple_product( [ 'slug' => 'special' ] )->get_id() ) );

		$output = $this->render( fn() => WooCommerce::render_default_template() );

		$this->assertSame( 'Special: Mug', $output );
	}

	public function test_render_default_template_for_archive(): void {
		$this->create_simple_product();
		$this->visit( home_url( '/?post_type=product' ) );

		$output = $this->render( fn() => WooCommerce::render_default_template( [ 'note' => 'Hello' ] ) );

		$this->assertSame( 'Archive: Mug, Hello', $output );
	}

	public function test_render_default_template_for_product_category(): void {
		$term_id = $this->create_term( 'product_cat', 'Kitchen' );
		$this->create_simple_product( [ 'category_ids' => [ $term_id ] ] );
		$this->visit( get_term_link( $term_id, 'product_cat' ) );

		$output = $this->render( fn() => WooCommerce::render_default_template() );

		$this->assertSame( 'Category: Kitchen', $output );
	}
}
