<?php

namespace Timber\Integrations\WooCommerce\Tests;

use Mantle\Testing\Attributes\Expected_Deprecation;
use Timber\Integrations\WooCommerce\Product;
use Timber\Post;
use Timber\Term;
use Timber\Timber;
use WC_Product_Simple;
use WC_Product_Variation;
use WP_Term;

class CustomVariation extends Product {}

class Product_Test extends WooCommerce_Test_Case {
	public function test_product_uses_product_class(): void {
		$wc_product = $this->create_simple_product();
		$post       = Timber::get_post( $wc_product->get_id() );

		$this->assertInstanceOf( Product::class, $post );
		$this->assertInstanceOf( WC_Product_Simple::class, $post->product );
		$this->assertSame( $wc_product->get_id(), $post->product->get_id() );
	}

	/**
	 * @ticket https://github.com/mindkomm/timber-integration-woocommerce/issues/54
	 */
	public function test_product_variation_uses_product_class(): void {
		$variation = $this->create_variation( $this->create_variable_product(), [ 'pa_color' => 'red' ] );
		$post      = Timber::get_post( $variation->get_id() );

		$this->assertInstanceOf( Product::class, $post );
		$this->assertInstanceOf( WC_Product_Variation::class, $post->product );
		$this->assertSame( $variation->get_id(), $post->product->get_id() );
	}

	public function test_custom_variation_class(): void {
		// Run after the integration, which uses the default priority.
		add_filter( 'timber/post/classmap', function( $classmap ) {
			$classmap['product_variation'] = CustomVariation::class;

			return $classmap;
		}, 20 );

		$product   = $this->create_variable_product();
		$variation = $this->create_variation( $product, [ 'pa_color' => 'red' ] );

		$this->assertInstanceOf( CustomVariation::class, Timber::get_post( $variation->get_id() ) );
		$this->assertNotInstanceOf( CustomVariation::class, Timber::get_post( $product->get_id() ) );
	}

	public function test_other_post_types_use_default_class(): void {
		$post = Timber::get_post( self::factory()->post->create() );

		$this->assertSame( Post::class, get_class( $post ) );
	}

	public function test_product_filter(): void {
		$replacement = new WC_Product_Simple();

		add_filter( 'timber/woocommerce/product', function( $product, $post ) use ( $replacement ) {
			$this->assertInstanceOf( WC_Product_Simple::class, $product );
			$this->assertInstanceOf( Product::class, $post );

			return $replacement;
		}, 10, 2 );

		$post = Timber::get_post( $this->create_simple_product()->get_id() );

		$this->assertSame( $replacement, $post->product );
	}

	#[Expected_Deprecation( 'timber/integration/woocommerce/product' )]
	public function test_deprecated_product_filter(): void {
		$replacement = new WC_Product_Simple();

		add_filter( 'timber/integration/woocommerce/product', function() use ( $replacement ) {
			return $replacement;
		} );

		$post = Timber::get_post( $this->create_simple_product()->get_id() );

		$this->assertSame( $replacement, $post->product );
	}

	public function test_category(): void {
		$term_id = $this->create_term( 'product_cat', 'Kitchen' );
		$product = $this->create_simple_product( [ 'category_ids' => [ $term_id ] ] );

		$category = Timber::get_post( $product->get_id() )->category();

		$this->assertInstanceOf( Term::class, $category );
		$this->assertSame( $term_id, $category->id );
	}

	public function test_category_without_categories(): void {
		// WooCommerce assigns the default category to all products without a category.
		delete_option( 'default_product_cat' );

		$product = $this->create_simple_product();

		$this->assertFalse( Timber::get_post( $product->get_id() )->category() );
	}

	public function test_get_product_attribute(): void {
		$post  = Timber::get_post( $this->create_variable_product()->get_id() );
		$terms = [ ...$post->get_product_attribute( 'color' ) ];

		$this->assertContainsOnlyInstancesOf( Term::class, $terms );
		$this->assertSame( [ 'Blue', 'Red' ], wp_list_pluck( $terms, 'name' ) );
	}

	public function test_get_product_attribute_without_converting_terms(): void {
		$post  = Timber::get_post( $this->create_variable_product()->get_id() );
		$terms = $post->get_product_attribute( 'color', false );

		$this->assertContainsOnlyInstancesOf( WP_Term::class, $terms );
		$this->assertSame( [ 'Blue', 'Red' ], wp_list_pluck( $terms, 'name' ) );
	}

	public function test_get_product_attribute_returns_false_for_missing_attributes(): void {
		$with_attributes    = Timber::get_post( $this->create_variable_product()->get_id() );
		$without_attributes = Timber::get_post( $this->create_simple_product()->get_id() );

		$this->assertFalse( $with_attributes->get_product_attribute( 'material' ) );
		$this->assertFalse( $without_attributes->get_product_attribute( 'color' ) );
	}

	public function test_get_product_attribute_for_variation(): void {
		$variation = $this->create_variation( $this->create_variable_product(), [ 'pa_color' => 'red' ] );
		$post      = Timber::get_post( $variation->get_id() );

		$terms = $post->get_product_attribute( 'color' );
		$this->assertCount( 1, $terms );
		$this->assertInstanceOf( Term::class, $terms[0] );
		$this->assertSame( 'Red', $terms[0]->name );

		$wp_terms = $post->get_product_attribute( 'color', false );
		$this->assertCount( 1, $wp_terms );
		$this->assertInstanceOf( WP_Term::class, $wp_terms[0] );
		$this->assertSame( 'Red', $wp_terms[0]->name );
	}

	public function test_get_product_attribute_for_variation_that_accepts_any_value(): void {
		$variation = $this->create_variation( $this->create_variable_product(), [ 'pa_color' => '' ] );

		$this->assertFalse( Timber::get_post( $variation->get_id() )->get_product_attribute( 'color' ) );
	}
}
