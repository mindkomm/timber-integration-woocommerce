<?php

namespace Timber\Integrations\WooCommerce\Tests;

use Mantle\Testkit\TestCase;
use Timber\Integrations\WooCommerce\WooCommerce;
use Timber\Timber;
use WC_Product_Attribute;
use WC_Product_Simple;
use WC_Product_Variable;
use WC_Product_Variation;

/**
 * Class WooCommerce_Test_Case
 */
abstract class WooCommerce_Test_Case extends TestCase {
	protected function setUp(): void {
		parent::setUp();

		$this->reset_state();

		// The integration registers its class map in the `wp` action.
		$this->visit( home_url( '/' ) );
	}

	protected function tearDown(): void {
		$this->reset_state();

		if ( taxonomy_exists( 'pa_color' ) ) {
			unregister_taxonomy( 'pa_color' );
		}

		parent::tearDown();
	}

	/**
	 * Resets everything that is cached for the duration of a request.
	 */
	private function reset_state(): void {
		Timber::$context_cache      = [];
		WooCommerce::$context_cache = [];

		unset( $GLOBALS['product'] );
	}

	/**
	 * Requests a page, so that conditional functions like `is_shop()` work afterwards.
	 */
	protected function visit( string $url ): void {
		$this->get( $url );

		// Rendering the page already filled the caches.
		$this->reset_state();
	}

	protected function create_term( string $taxonomy, string $name ): int {
		return wp_insert_term( $name, $taxonomy )['term_id'];
	}

	protected function create_simple_product( array $props = [] ): WC_Product_Simple {
		$product = new WC_Product_Simple();
		$product->set_props( array_merge( [
			'name'          => 'Mug',
			'regular_price' => '10',
			'status'        => 'publish',
		], $props ) );
		$product->save();

		return $product;
	}

	/**
	 * Creates a variable product with a global «Color» attribute (Blue, Red) and a custom «Size»
	 * attribute (S, M).
	 */
	protected function create_variable_product( array $props = [] ): WC_Product_Variable {
		$attribute_id = wc_create_attribute( [
			'name' => 'Color',
			'slug' => 'color',
		] );

		// WooCommerce only registers attribute taxonomies on `init`.
		register_taxonomy( 'pa_color', [ 'product' ] );

		$color = new WC_Product_Attribute();
		$color->set_id( $attribute_id );
		$color->set_name( 'pa_color' );
		$color->set_options( [
			$this->create_term( 'pa_color', 'Blue' ),
			$this->create_term( 'pa_color', 'Red' ),
		] );
		$color->set_variation( true );

		$size = new WC_Product_Attribute();
		$size->set_name( 'size' );
		$size->set_options( [ 'S', 'M' ] );
		$size->set_variation( true );

		$product = new WC_Product_Variable();
		$product->set_props( array_merge( [
			'name'       => 'Shirt',
			'status'     => 'publish',
			'attributes' => [ $color, $size ],
		], $props ) );
		$product->save();

		return $product;
	}

	protected function create_variation( WC_Product_Variable $parent, array $attributes ): WC_Product_Variation {
		$variation = new WC_Product_Variation();
		$variation->set_props( [
			'parent_id'     => $parent->get_id(),
			'attributes'    => $attributes,
			'regular_price' => '10',
			'status'        => 'publish',
		] );
		$variation->save();

		return $variation;
	}
}
