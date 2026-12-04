<?php
/**
 * Page or post data manager
 *
 * @package kirki
 */

namespace Kirki\API\ContentManager;

use Kirki\App\Supports\ContentManager;

use function Kirki\Framework\with_prefix;

if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly.
}

/**
 * Content Manager data handler
 */
class ContentManagerHelper
{

	/**
	 * Get a single post type data
	 * @param mixed $id
	 * @param mixed $hierarchy
	 * @return array
	 */
	public static function get_post_type($id, $hierarchy = false)
	{
		return self::format_single_post(get_post($id), $hierarchy);
	}

	private static function format_single_post($post, $hierarchy = false)
	{
		$post = (array) $post;
		$post['fields'] = self::get_parent_post_fields($post['ID'], $hierarchy);
		$post['item_count'] = self::get_child_post_count($post['ID']);
		$post['basic_fields'] = self::get_post_type_basic_fields($post['ID']);
		return $post;
	}

	private static function get_post_type_basic_fields($post_id)
	{
		$basic_fields = get_post_meta($post_id, with_prefix('cm_basic_fields'), true);
		return $basic_fields ? $basic_fields : array(
			'post_title' => array(
				'title' => 'Name',
				'help_text' => '',
			),
			'post_name' => array(
				'title' => 'Slug',
				'help_text' => '',
			),
		);
	}

	private static function get_parent_post_fields($post_id, $hierarchy = false)
	{
		$_fields = get_post_meta($post_id, with_prefix('cm_fields'), true);

		if ($hierarchy === true) {
			foreach ($_fields as $key => $field) {
				if ($field['type'] === 'reference') {
					$ref_field_post = self::format_single_post(get_post($field['ref_collection']), $hierarchy);
					$field['fields'][] = $ref_field_post;
				}

				$_fields[$key] = $field;
			}
		}

		return $_fields ? $_fields : array();
	}

	public static function format_single_child_post($post)
	{
		$post = (array) $post;
		$post_id = $post['ID'];
		$post_parent = $post['post_parent'];

		$parent_fields = self::get_parent_post_fields($post_parent);
		$fields = array();
		foreach ($parent_fields as $key => $parent_field) {
			$meta_key = ContentManager::get_child_post_meta_key_using_field_id($post_parent, $parent_field['id']);

			// Check if the meta key exists
			$is_meta_key_exist = metadata_exists('post', $post_id, $meta_key);

			// Get the meta value
			$value = get_post_meta($post_id, $meta_key, true);

			// if meta key is not exist then set default value of the field
			if (!$is_meta_key_exist) {
				$value = isset($parent_field['default_value']) ? $parent_field['default_value'] : '';
			}

			// Format the field value
			// check if the field type is 'reference' or 'multi-reference' then get the ref_post_id from wp_kirki_cm_reference table
			if ($parent_field['type'] === 'reference' || $parent_field['type'] === 'multi-reference') {
				global $wpdb;
				$ref_post_ids = $wpdb->get_results($wpdb->prepare("SELECT ref_post_id FROM {$wpdb->prefix}kirki_cm_reference WHERE post_id=%d AND field_meta_key=%s", $post_id, $meta_key));

				$ref_post_id = array();
				if (!empty($ref_post_ids)) {
					// check is ref_post_id is an array
					if (is_array($ref_post_ids)) {
						foreach ($ref_post_ids as $key => $ref_post) {
							$ref_post_id[] = array(
								'value' => $ref_post->ref_post_id,
								'title' => get_the_title($ref_post->ref_post_id),
							);
						}
					} else {
						$ref_post_id[] = array(
							'value' => $ref_post_ids->ref_post_id,
							'title' => get_the_title($ref_post_ids->ref_post_id),
						);
					}
				}

				$value = $ref_post_id;
			}

			$fields[$parent_field['id']] = $value;

		}

		$post['fields'] = $fields;

		$post_perma_link = get_permalink($post_id);
		$protocol = strpos(home_url(), 'https://') !== false ? 'https' : 'http';
		if ($protocol === 'https') {
			$post_perma_link = str_replace('http://', 'https://', $post_perma_link);
		} else {
			$post_perma_link = str_replace('https://', 'http://', $post_perma_link);
		}

		$guid = add_query_arg(
			array(
				'post_id' => $post_id,
			),
			$post_perma_link
		);
		$post['guid'] = $guid;
		return $post;
	}

	public static function get_all_child_items($args)
	{
		$posts_per_page = isset($args['posts_per_page']) ? $args['posts_per_page'] : 20;
		$exclude_post_ids = isset($args['exclude_post_ids']) ? $args['exclude_post_ids'] : array();
		$post_parent = $args['post_parent'];
		$page = $args['page'];
		$offset = $posts_per_page * ($page - 1);
		$query = isset($args['query']) ? $args['query'] : '';
		$filter = isset($args['filter']) ? $args['filter'] : '';
		$args = array(
			'post_type' => ContentManager::get_child_post_post_type_value($post_parent),
			'post_status' => array('draft', 'publish', 'future'),
			'post_parent' => $post_parent,
			'orderby' => 'ID',
			'order' => 'DESC',
			'posts_per_page' => $posts_per_page,
			'offset' => $offset, // Use 'offset' for pagination
			's' => $query, // Add query parameter
			'post__not_in' => $exclude_post_ids, // Exclude the post IDs
		);

		// TODO: Need to check if we can use helper getpost method
		$args = self::generate_args_with_filter_data($args, $filter);

		$posts = get_posts($args);

		foreach ($posts as $key => $post) {
			$posts[$key] = self::format_single_child_post($post);
		}
		return $posts;
	}

	private static function generate_args_with_filter_data($args, $filter)
	{
		if ($filter) {
			foreach ($filter as $key => $singleFilter) {
				if ($key === 'post_status') {
					if ($singleFilter === 'all') {
						$args['post_status'] = array('draft', 'publish', 'future');
					} else {
						$args['post_status'] = $singleFilter;
					}
				}

				if ($key === 'post_date') {
					$current_time = current_time('timestamp'); // Get the current timestamp

					if ($singleFilter === 'last_24_hrs') {
						$args['date_query'] = array(
							array(
								'after' => gmdate('Y-m-d H:i:s', strtotime('-24 hours', $current_time)),
								'inclusive' => true,
							),
						);
					} elseif ($singleFilter === 'last_7_days') {
						$args['date_query'] = array(
							array(
								'after' => gmdate('Y-m-d H:i:s', strtotime('-7 days', $current_time)),
								'inclusive' => true,
							),
						);
					} elseif ($singleFilter === 'last_30_days') {
						$args['date_query'] = array(
							array(
								'after' => gmdate('Y-m-d H:i:s', strtotime('-30 days', $current_time)),
								'inclusive' => true,
							),
						);
					}
				}

				if ($key === 'post_modified') {
					$current_time = current_time('timestamp'); // Get the current timestamp

					if ($singleFilter === 'last_24_hrs') {
						$args['date_query'] = array(
							array(
								'column' => 'post_modified', // Use 'post_modified' to compare with GMT time
								'after' => gmdate('Y-m-d H:i:s', strtotime('-24 hours', $current_time)),
								'inclusive' => true,
							),
						);
					} elseif ($singleFilter === 'last_7_days') {
						$args['date_query'] = array(
							array(
								'column' => 'post_modified',
								'after' => gmdate('Y-m-d H:i:s', strtotime('-7 days', $current_time)),
								'inclusive' => true,
							),
						);
					} elseif ($singleFilter === 'last_30_days') {
						$args['date_query'] = array(
							array(
								'column' => 'post_modified',
								'after' => gmdate('Y-m-d H:i:s', strtotime('-30 days', $current_time)),
								'inclusive' => true,
							),
						);
					}
				}
			}
		}
		return $args;
	}

	public static function get_child_post_count($parent_post_id, $post_status = array('draft', 'publish', 'future'))
	{
		$child_post_count = 0;

		// Query child posts based on parent post ID
		$child_posts = get_posts(
			array(
				'post_type' => ContentManager::get_child_post_post_type_value($parent_post_id),
				'post_status' => $post_status,
				'post_parent' => $parent_post_id,
				'posts_per_page' => -1, // Retrieve all child posts
			)
		);

		// Count the number of child posts
		if ($child_posts) {
			$child_post_count = count($child_posts);
		}

		return $child_post_count;
	}

}