<?php
/*
 * Plugin name: Simple WP Crossposting – WPML
 * Description: Allows to crosspost posts in the appropriate language + connect the translations between.
 * Author: Misha Rudrastyh
 * Author URI: https://rudrastyh.com
 * Version: 1.1
 * Plugin URI: https://rudrastyh.com/support/wpml-compatibility
 */

if( ! class_exists( 'Rudr_Simple_WP_Crosspost_WPML' ) ) {

	class Rudr_Simple_WP_Crosspost_WPML{

		public function __construct(){
			add_action( 'rudr_swc_pre_request_url', array( $this, 'endpoint' ), 10, 3 );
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

	}

	new Rudr_Simple_WP_Crosspost_WPML;

}

// Snippet
// add_action( 'rest_after_insert_page', function( $post, $request, $creating ) {
//
// 	if( ( ! $lang = $request->get_param( 'lang' ) ) || ( ! $translations = $request->get_param( 'translations' ) ) ) {
// 		return;
// 	}
//
// 	foreach( $translations as $translated_post_id ) { // as $lang_code => $translated_post_id
// 		rudr_swc_connect_post_to_translation( $post->ID, $lang, $translated_post_id );
// 	}
//
// }, 99, 3 );
//
// function rudr_swc_connect_post_to_translation( $post_lang_2_id, $lang_code, $post_lang_1_id ) {
//
// 	//stdClass Object ( [element_id] => 989 [trid] => 2037 [language_code] => es [source_language_code] => )
//	//https://wpml.org/wpml-hook/wpml_element_language_details/
// 	$lang_data = apply_filters( 'wpml_element_language_details', null, array( 'element_id' => $post_lang_1_id, 'element_type' => 'post' ) );
//
//	//https://wpml.org/wpml-hook/wpml_set_element_language_details/
// 	$args = array(
// 		'element_id'    => $post_lang_2_id,
// 		'element_type'  => 'post_' . get_post_type( $post_lang_2_id ),
// 		'trid'   => $lang_data->trid,
// 		'language_code'   => $lang_code,
// 		'source_language_code' => $lang_data->language_code, // source post 2 – language post 1
// 	);
// 	do_action( 'wpml_set_element_language_details', $args );
//
// }
