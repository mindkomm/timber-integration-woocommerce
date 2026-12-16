<?php

namespace Timber\Integrations\WooCommerce;

use Timber\Post;
use Timber\Timber;
use WP_Post;

/**
 * Class Product
 *
 * @api
 */
class Product extends Post {
	/**
	 * @var null|\WC_Product
	 */
	public $product = null;

	/**
	 * Product constructor.
	 *
	 * @example
	 * ```php
	 * // Get a product post by ID
	 * Timber::get_post( 354 );
	 * ```
	 *
	 * You can also use the `get_post` function in Twig.
	 *
	 * ```twig
	 * {% set product = get_post(354) %}
	 * ```
	 *
	 * @api
	 * @param mixed $wp_post A post object or an object of class WC_Product or
	 *                       a class that inherits from WC_Product.
	 * @return \Timber\Post
	 */
	public static function build( WP_Post $wp_post): static {
		$post = parent::build( $wp_post );

		/**
		 * Check if the object is an instance of WC_Product or inherits from
		 * WC_Product.
		 *
		 * In that case, get the post ID from the product and then let Timber
		 * get the post through the parent
		 * constructor of this class.
		 */
		if ( $wp_post instanceof \WC_Product ) {
			$product = $post;
		} else {
			$product = wc_get_product( $post->ID );
		}

		/**
		 * @deprecated
		 */
		$product = apply_filters_deprecated(
			'timber/integration/woocommerce/product',
			[ $product, $post ],
			'1.1.0',
			'timber/woocommerce/product'
		);

		/**
		 * Filters the WooCommerce product.
		 *
		 * @since 1.1.0
		 *
		 * @param \WC_Product $product The WooCommerce product.
		 * @param \WP_Post    $post    The WordPress post.
		 */
		$product = apply_filters( 'timber/woocommerce/product', $product, $post );

		$post->product = $product;

		return $post;
	}

	/**
	 * Get the first assigned product category.
	 *
	 * @api
	 * @return bool|\Timber\Term
	 */
	public function category() {
		$categories = $this->product->get_category_ids();

		if ( $categories ) {
			$category = reset( $categories );
			$category = Timber::get_term( $category );

			return $category;
		}

		return false;
	}

	/**
	 * Get a WooCommerce product attribute by slug.
	 *
	 * For product variations, this returns an array with the single term that is selected for the
	 * variation, or `false` if the variation accepts any value for the attribute.
	 *
	 * @api
	 *
	 * @param string $slug          The name of the attribute to get.
	 * @param bool   $convert_terms Whether to convert terms to Timber\Term objects.
	 *
	 * @return array|false
	 */
	public function get_product_attribute( $slug, $convert_terms = true ) {
		$attributes = $this->product->get_attributes();

		if ( ! $attributes || empty( $attributes ) ) {
			return false;
		}

		/**
		 * @var \WC_Product_Attribute|string|false $attribute
		 */
		$attribute = false;

		foreach ( $attributes as $key => $value ) {
			if ( "pa_{$slug}" === $key ) {
				$attribute = $attributes[ $key ];
				break;
			}
		}

		if ( ! $attribute ) {
			return false;
		}

		// Variations store the slug of the selected term instead of a WC_Product_Attribute object.
		if ( is_string( $attribute ) ) {
			$term = get_term_by( 'slug', $attribute, "pa_{$slug}" );

			if ( ! $term ) {
				return false;
			}

			return [ $convert_terms ? Timber::get_term( $term ) : $term ];
		}

		if ( $attribute->is_taxonomy() ) {
			$terms = wc_get_product_terms(
				$this->product->get_id(),
				$attribute->get_name(),
				array(
					'fields' => 'all',
				)
			);

			// Turn WordPress terms into instances of Timber\Term.
			if ( $convert_terms ) {
				$terms = Timber::get_terms( $terms );
			}

			return $terms;
		}

		return $attribute->get_options();
	}
}
