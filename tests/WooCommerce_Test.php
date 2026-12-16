<?php

namespace Timber\Integrations\WooCommerce\Tests;

use Timber\Integrations\WooCommerce\Product;
use Timber\Integrations\WooCommerce\WooCommerce;
use Timber\Integrations\WooCommerce\WooCommerceIntegration;
use Timber\PostCollectionInterface;
use Timber\Term;
use Timber\Timber;

class WooCommerce_Test extends WooCommerce_Test_Case {
	public function test_integration_inits_when_woocommerce_is_active(): void {
		$this->assertTrue( ( new WooCommerceIntegration() )->should_init() );
	}

	public function test_convert_objects_converts_terms(): void {
		$term = get_term( $this->create_term( 'product_cat', 'Kitchen' ) );

		$args = WooCommerce::convert_objects( [ 'category' => $term, 'columns' => 4 ] );

		$this->assertInstanceOf( Term::class, $args['category'] );
		$this->assertSame( $term->term_id, $args['category']->id );
		$this->assertSame( 4, $args['columns'] );
	}

	public function test_convert_objects_converts_product_arrays(): void {
		$mug = $this->create_simple_product();
		$cup = $this->create_simple_product( [ 'name' => 'Cup' ] );

		$args = WooCommerce::convert_objects( [
			'related_products' => [ $mug, $cup ],
			'ids'              => [ 1, 2 ],
		] );

		$this->assertInstanceOf( PostCollectionInterface::class, $args['related_products'] );
		$this->assertSame( [ 1, 2 ], $args['ids'] );

		$posts = [ ...$args['related_products'] ];
		$this->assertContainsOnlyInstancesOf( Product::class, $posts );
		$this->assertSame( [ $mug->get_id(), $cup->get_id() ], wp_list_pluck( $posts, 'ID' ) );
	}

	public function test_convert_objects_returns_empty_args_unchanged(): void {
		$this->assertSame( [], WooCommerce::convert_objects( [] ) );
		$this->assertNull( WooCommerce::convert_objects( null ) );
	}

	public function test_context_has_cart(): void {
		$this->assertArrayHasKey( 'cart', Timber::context() );
		$this->assertSame( WC()->cart, Timber::context()['cart'] );
	}

	public function test_context_on_single_product(): void {
		$product = $this->create_simple_product();
		$this->visit( get_permalink( $product->get_id() ) );

		$post = Timber::context()['post'];

		$this->assertInstanceOf( Product::class, $post );
		$this->assertSame( $product->get_id(), $post->ID );
	}

	public function test_context_on_shop_page(): void {
		$page_id = self::factory()->post->create( [ 'post_type' => 'page' ] );
		update_option( 'woocommerce_shop_page_id', $page_id );
		$this->create_simple_product();
		$this->visit( home_url( '/?post_type=product' ) );

		$this->assertSame( $page_id, Timber::context()['post']->ID );
	}

	public function test_context_on_product_category(): void {
		$term_id = $this->create_term( 'product_cat', 'Kitchen' );
		$this->create_simple_product( [ 'category_ids' => [ $term_id ] ] );
		$this->visit( get_term_link( $term_id, 'product_cat' ) );

		$term = Timber::context()['term'];

		$this->assertInstanceOf( Term::class, $term );
		$this->assertSame( $term_id, $term->id );
	}

	public function test_context_filter(): void {
		add_filter( 'timber/woocommerce/context', function( $context ) {
			$context['currency'] = 'CHF';

			return $context;
		} );

		$this->assertSame( 'CHF', Timber::context()['currency'] );
	}

	public function test_disable_woocommerce_images(): void {
		$hooks = [
			[ 'woocommerce_before_shop_loop_item_title', 'woocommerce_template_loop_product_thumbnail' ],
			[ 'woocommerce_before_single_product_summary', 'woocommerce_show_product_images' ],
			[ 'woocommerce_product_thumbnails', 'woocommerce_show_product_thumbnails' ],
			[ 'woocommerce_before_subcategory_title', 'woocommerce_subcategory_thumbnail' ],
		];

		foreach ( $hooks as [ $hook, $callback ] ) {
			$this->assertNotFalse( has_action( $hook, $callback ), $callback );
		}

		WooCommerce::disable_woocommerce_images();

		foreach ( $hooks as [ $hook, $callback ] ) {
			$this->assertFalse( has_action( $hook, $callback ), $callback );
		}
	}
}
