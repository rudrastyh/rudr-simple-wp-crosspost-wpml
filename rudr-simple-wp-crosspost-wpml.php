<?php
/*
 * Plugin name: Simple WP Crossposting – WPML
 * Description: Allows to crosspost posts in the appropriate language + connect the translations between.
 * Author: Misha Rudrastyh
 * Author URI: https://rudrastyh.com
 * Version: 1.2
 * Plugin URI: https://rudrastyh.com/support/wpml-compatibility
 */

if( ! class_exists( 'Rudr_Simple_WP_Crosspost_WPML' ) ) {

	class Rudr_Simple_WP_Crosspost_WPML{

		public function __construct(){
			add_filter( 'rudr_swc_pre_request_url', array( $this, 'endpoint' ), 10, 3 );

			// allow bulk actions only if language is selected for WooCommerce products
			add_filter( 'bulk_actions-edit-product', array( $this, 'filter_bulk_actions' ), 999 );
			add_filter( 'rudr_swc_pre_batch_request_url', array( $this, 'batch_endpoint' ), 10, 2 );
			add_filter( 'rudr_swc_pre_crosspost_product_data', array( $this, 'batch_product_data' ), 99, 2 );
		}

		public function endpoint( $url, $post_id, $blog ) {

			// get current language data in WPML
			// https://wpml.org/wpml-hook/wpml_post_language_details/
			$lang_data = apply_filters( 'wpml_post_language_details', NULL, $post_id );
			if( isset( $lang_data[ 'language_code' ] ) && $lang_data[ 'language_code' ] ) {
				$url = add_query_arg(
					array(
						'lang' => apply_filters( 'rudr_swc_wpml_pre_language_code', $lang_data[ 'language_code' ], $blog[ 'url' ] ),
					),
					$url
				);
			}

			// add other languages (if there were crossposted)
			// https://wpml.org/wpml-hook/wpml_element_language_details/
			$lang_data = apply_filters( 'wpml_element_language_details', null, array( 'element_id' => $post_id, 'element_type' => 'post' ) );
			// https://wpml.org/wpml-hook/wpml_get_element_translations/
			$translations = apply_filters( 'wpml_get_element_translations', NULL, $lang_data->trid, 'post_' . get_post_type( $post_id ) );

			if( $translations ) {
				$blog_id = Rudr_Simple_WP_Crosspost::get_blog_id( $blog );
				foreach( $translations as $lang_code => $lang_data ) {
					// skip current post!
					if( $post_id == $lang_data->element_id ) {
						continue;
					}
					if( function_exists( 'wc_get_product' ) && ( $product = wc_get_product( $lang_data->element_id ) ) ) {
						// WooCommerce SKU connection
						if( $crossposted_id = Rudr_Simple_Woo_Crosspost::is_crossposted_product( $product, $blog ) ) {
							$url = add_query_arg( 'translations[' . $lang_code . ']', $crossposted_id, $url );
						}
					} else {
						if( $crossposted_id = Rudr_Simple_WP_Crosspost::is_crossposted( $lang_data->element_id, $blog_id ) ) {
							$url = add_query_arg( 'translations[' . $lang_code . ']', $crossposted_id, $url );
						}
					}
				}
			}

			return $url;

		}

		/*******************************/
		/*   WooCommerce Bulk Actions  */
		/*******************************/
		// Allow only to use bulk actions for WooCommerce products when there is a language selected
		public function filter_bulk_actions( $bulk_actions ) {

			if( isset( $_GET[ 'lang' ] ) && 'all' === $_GET[ 'lang' ] ) {
				$bulk_actions = array_filter( $bulk_actions, function( $key ) {
					return 0 !== strpos( $key, 'crosspost_to_' );
				}, ARRAY_FILTER_USE_KEY );
			}

			return $bulk_actions;

		}

		public function batch_endpoint( $url, $body ) {

			// we only need it for WooCommerce products
			if( false !== strpos( $url, '/wc/v3/products/batch' ) ) {
				$url = add_query_arg(
					array(
						'lang' => apply_filters( 'wpml_current_language', null ),
					),
					$url
				);
			}

			return $url;
		}

		public function batch_product_data( $product_data, $blog ) {

			$is_bulk_products = isset( $_REQUEST[ '_wpnonce' ] ) && wp_verify_nonce( $_REQUEST[ '_wpnonce' ], 'bulk-posts' );
			if( ! $is_bulk_products ) {
				return $product_data;
			}

			$product_id = $product_data[ 'source_product_id' ];
			$lang_data = apply_filters( 'wpml_element_language_details', null, array( 'element_id' => $product_id, 'element_type' => 'post' ) );
			$translations = apply_filters( 'wpml_get_element_translations', NULL, $lang_data->trid, 'post_product' );

			if( $translations ) {
				$blog_id = Rudr_Simple_WP_Crosspost::get_blog_id( $blog );
				foreach( $translations as $lang_code => $lang_data ) {
					// skip current post!
					if( $product_id == $lang_data->element_id ) {
						continue;
					}

					$product = wc_get_product( $lang_data->element_id );
					if( ! $product ) {
						continue;
					}

					if( $crossposted_id = Rudr_Simple_Woo_Crosspost::is_crossposted_product( $product, $blog ) ) {
						$product_data[ 'translations' ][ $lang_code ] = $crossposted_id;
					}
				}

			}

			return $product_data;
		}

	}

	new Rudr_Simple_WP_Crosspost_WPML;

}
