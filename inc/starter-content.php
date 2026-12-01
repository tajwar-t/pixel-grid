<?php
/**
 * Starter content: an Appearance page that creates the demo pages, notes and menu
 * from the theme's own patterns, only when the user asks for it.
 *
 * Nothing runs on theme activation. Nothing is downloaded and no external calls are made.
 * Everything created is marked with the _pixelgrid_starter meta key so it can be listed and removed.
 *
 * @package pixelgrid
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Who may use the setup page.
 *
 * @return bool
 */
function pixelgrid_starter_can() {
	return current_user_can( 'edit_theme_options' ) && current_user_can( 'publish_pages' ) && current_user_can( 'publish_posts' ) && current_user_can( 'upload_files' );
}

/**
 * Builds the marker stored in _pixelgrid_starter: the variant slug and the item key.
 *
 * @param string $variant Variant slug.
 * @param string $key     Item key, for example page-home.
 * @return string
 */
function pixelgrid_starter_key( string $variant, string $key ): string {
	return $variant . ':' . $key;
}

/**
 * The variant whose starter content is on the site.
 *
 * @return string Variant slug, or an empty string when there is none.
 */
function pixelgrid_starter_active_variant(): string {
	$variant = (string) get_option( 'pixelgrid_starter_variant', '' );
	if ( '' === $variant ) {
		return '';
	}
	if ( pixelgrid_starter_exists() || false !== get_option( 'pixelgrid_starter_design', false ) ) {
		return $variant;
	}
	// Nothing setup made is left (for example, it was all trashed by hand): the variant is stale.
	delete_option( 'pixelgrid_starter_variant' );
	return '';
}

/**
 * Every registered post type except revisions.
 *
 * @return string[]
 */
function pixelgrid_starter_any_type(): array {
	return array_values( array_diff( get_post_types(), array( 'revision' ) ) );
}

/**
 * Every post status except trash and auto-draft.
 *
 * @return string[]
 */
function pixelgrid_starter_live_statuses(): array {
	return array_values( array_diff( array_keys( get_post_stati() ), array( 'trash', 'auto-draft' ) ) );
}

/**
 * Whether any post of any type that is not in the trash carries a starter marker.
 *
 * @return bool
 */
function pixelgrid_starter_exists(): bool {
	$found = get_posts(
		array(
			'post_type'        => pixelgrid_starter_any_type(),
			'post_status'      => pixelgrid_starter_live_statuses(),
			'meta_key'         => '_pixelgrid_starter', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- runs only on the setup page and setup actions.
			'posts_per_page'   => 1,
			'fields'           => 'ids',
			'no_found_rows'    => true,
			'suppress_filters' => true,
		)
	);
	return ! empty( $found );
}

/**
 * Finds an item created earlier by its starter marker, also when the user set it to pending
 * or scheduled it. Trashed items are not found.
 *
 * @param string $post_type Post type.
 * @param string $full_key  Starter marker, for example it:page-home.
 * @return int Post ID or 0.
 */
function pixelgrid_starter_find( string $post_type, string $full_key ): int {
	$found = get_posts(
		array(
			'post_type'      => $post_type,
			'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private', 'inherit' ),
			'meta_key'       => '_pixelgrid_starter', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- runs only on the setup page.
			'meta_value'     => $full_key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- runs only on the setup page.
			'posts_per_page' => 1,
			'fields'         => 'ids',
		)
	);
	return $found ? (int) $found[0] : 0;
}

/**
 * Lists everything the setup created, grouped by post type.
 *
 * @return array
 */
function pixelgrid_starter_created() {
	$ids = get_posts(
		array(
			'post_type'      => array( 'page', 'post', 'attachment', 'wp_navigation' ),
			'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private', 'inherit' ),
			'meta_key'       => '_pixelgrid_starter', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- runs only on the setup page.
			'posts_per_page' => 200, // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_posts_per_page -- bounded list of starter items, admin setup page only.
			'fields'         => 'ids',
		)
	);
	$out = array(
		'page'          => array(),
		'post'          => array(),
		'attachment'    => array(),
		'wp_navigation' => array(),
	);
	foreach ( $ids as $id ) {
		$out[ get_post_type( $id ) ][] = (int) $id;
	}
	return $out;
}

/**
 * Lists the starter products. Found by post type, so this works while WooCommerce is inactive.
 *
 * @return int[] Product IDs.
 */
function pixelgrid_starter_products(): array {
	$ids = get_posts(
		array(
			'post_type'      => 'product',
			'post_status'    => array( 'publish', 'draft', 'private', 'pending', 'future' ),
			'meta_key'       => '_pixelgrid_starter', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- runs only on the setup page.
			'posts_per_page' => 200, // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_posts_per_page -- bounded list of starter items, admin setup page only.
			'fields'         => 'ids',
		)
	);
	return array_map( 'intval', $ids );
}

/**
 * Whether a post that is not in the trash and is not starter content uses an image as its
 * featured image, for example a product the user duplicated from a starter product.
 *
 * @param int $attachment_id Attachment ID.
 * @return bool
 */
function pixelgrid_starter_image_in_use( int $attachment_id ): bool {
	$found = get_posts(
		array(
			'post_type'        => pixelgrid_starter_any_type(),
			'post_status'      => pixelgrid_starter_live_statuses(),
			'posts_per_page'   => 1,
			'fields'           => 'ids',
			'no_found_rows'    => true,
			'suppress_filters' => true,
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- runs only when starter content is removed.
			'meta_query'       => array(
				'relation' => 'AND',
				array(
					'key'   => '_thumbnail_id',
					'value' => (string) $attachment_id,
				),
				array(
					'key'     => '_pixelgrid_starter',
					'compare' => 'NOT EXISTS',
				),
			),
		)
	);
	return ! empty( $found );
}

/**
 * Keeps the starter marker off products duplicated with WooCommerce's Duplicate, so a copy
 * the user made is never removed with the starter content.
 *
 * @param array $exclude Meta keys WooCommerce does not copy.
 * @return array
 */
function pixelgrid_starter_duplicate_exclude_meta( $exclude ) {
	$exclude   = (array) $exclude;
	$exclude[] = '_pixelgrid_starter';
	return $exclude;
}
add_filter( 'woocommerce_duplicate_product_exclude_meta', 'pixelgrid_starter_duplicate_exclude_meta' );

/**
 * Replaces pattern references with the pattern markup, so pages hold editable blocks.
 *
 * @param string $content Block markup.
 * @param int    $depth   Nesting guard.
 * @return string
 */
function pixelgrid_starter_expand( $content, $depth = 0 ) {
	if ( $depth > 5 ) {
		return $content;
	}
	$registry = WP_Block_Patterns_Registry::get_instance();
	return preg_replace_callback(
		'/<!-- wp:pattern \{"slug":"([^"]+)"\} \/-->/',
		function ( $matches ) use ( $registry, $depth ) {
			$pattern = $registry->get_registered( $matches[1] );
			return $pattern ? pixelgrid_starter_expand( trim( $pattern['content'] ), $depth + 1 ) : '';
		},
		$content
	);
}

/**
 * Inserts a post once and marks it as starter content.
 *
 * @param string $full_key Starter marker, for example it:page-home.
 * @param array  $args     wp_insert_post() arguments.
 * @return int Post ID or 0.
 */
function pixelgrid_starter_insert( $full_key, $args ) {
	$existing = pixelgrid_starter_find( $args['post_type'], $full_key );
	if ( $existing ) {
		return $existing;
	}
	$id = wp_insert_post( wp_slash( array_merge( array( 'post_status' => 'publish' ), $args ) ), true );
	if ( is_wp_error( $id ) ) {
		return 0;
	}
	update_post_meta( $id, '_pixelgrid_starter', $full_key );
	return (int) $id;
}

/**
 * Copies one of the theme's bundled images into the media library.
 *
 * An image number (IT's plates) keeps the 1.2.0 file and marker: assets/images/plate-N.webp,
 * marked image-N. A theme-relative path is marked image-{file name without extension}.
 *
 * @param string     $variant Variant slug.
 * @param int|string $image   Plate number, 1 to 8, or a theme-relative image path.
 * @return int Attachment ID or 0.
 */
function pixelgrid_starter_image( $variant, $image ) {
	if ( is_int( $image ) || 1 === preg_match( '/^\d+$/', (string) $image ) ) {
		$number = (int) $image;
		$name   = (string) $number;
		$path   = 'assets/images/plate-' . $number . '.webp';
		$file   = 'pixelgrid-plate-' . $number . '.webp';
		/* translators: %d: image number. */
		$title = sprintf( __( 'Pixelgrid sample image %d', 'pixelgrid' ), $number );
	} else {
		$path = ltrim( (string) $image, '/' );
		$name = sanitize_key( pathinfo( $path, PATHINFO_FILENAME ) );
		if ( '' === $path || '' === $name || 0 !== validate_file( $path ) ) {
			return 0;
		}
		$file = 'pixelgrid-' . sanitize_file_name( basename( $path ) );
		/* translators: %s: image name, for example agency-03. */
		$title = sprintf( __( 'Pixelgrid sample image %s', 'pixelgrid' ), $name );
	}
	$type = wp_check_filetype( $file );
	if ( empty( $type['type'] ) || 0 !== strpos( $type['type'], 'image/' ) ) {
		return 0;
	}
	$key      = pixelgrid_starter_key( $variant, 'image-' . $name );
	$existing = pixelgrid_starter_find( 'attachment', $key );
	if ( $existing ) {
		return $existing;
	}
	$source = get_parent_theme_file_path( $path );
	if ( ! is_readable( $source ) ) {
		return 0;
	}
	$upload = wp_upload_bits( $file, null, file_get_contents( $source ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file bundled with the theme.
	if ( ! empty( $upload['error'] ) ) {
		return 0;
	}
	$id = wp_insert_attachment(
		array(
			'post_mime_type' => $type['type'],
			'post_title'     => $title,
			'post_status'    => 'inherit',
		),
		$upload['file']
	);
	if ( is_wp_error( $id ) || ! $id ) {
		return 0;
	}
	require_once ABSPATH . 'wp-admin/includes/image.php';
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $upload['file'] ) );
	update_post_meta( $id, '_pixelgrid_starter', $key );
	return (int) $id;
}

/**
 * Patterns link to pages as ?pagename=slug, which works on any site. On the new pages,
 * swaps those for the pages' real addresses so the links read cleanly. Child pages are
 * also matched as ?pagename={parent}/{slug}, built from the slugs in $pages.
 *
 * @param array $pages Page IDs keyed by slug.
 */
function pixelgrid_starter_fix_links( $pages ) {
	$map   = array();
	$slugs = array_flip( array_filter( $pages ) );
	foreach ( $pages as $slug => $id ) {
		if ( ! $id ) {
			continue;
		}
		$link = esc_url( get_permalink( $id ) );

		$map[ esc_url( add_query_arg( 'pagename', $slug, home_url( '/' ) ) ) ] = $link;

		// Walk up through parents that are in the list: work/work-one, and so on.
		$path   = (string) $slug;
		$parent = (int) wp_get_post_parent_id( $id );
		$guard  = 0;
		while ( $parent && isset( $slugs[ $parent ] ) && $guard < 10 ) {
			$path   = $slugs[ $parent ] . '/' . $path;
			$parent = (int) wp_get_post_parent_id( $parent );
			++$guard;
		}
		if ( (string) $slug !== $path ) {
			$map[ esc_url( add_query_arg( 'pagename', $path, home_url( '/' ) ) ) ] = $link;
		}
	}
	foreach ( $pages as $id ) {
		if ( ! $id ) {
			continue;
		}
		$content = get_post_field( 'post_content', $id );
		$fixed   = strtr( $content, $map );
		if ( $fixed !== $content ) {
			wp_update_post(
				wp_slash(
					array(
						'ID'           => $id,
						'post_content' => $fixed,
					)
				)
			);
		}
	}
}

/**
 * Orders a variant's pages so every page whose parent is in the list comes after that parent.
 * Pages keep their listed order otherwise. A parent loop is broken by keeping the rest as listed.
 *
 * @param array $pages Pages keyed by slug: array( title, pattern, template, parent slug ).
 * @return array
 */
function pixelgrid_starter_page_order( array $pages ): array {
	$ordered = array();
	$left    = $pages;
	while ( $left ) {
		$progress = false;
		foreach ( $left as $slug => $page ) {
			$parent = ! empty( $page[3] ) ? (string) $page[3] : '';
			if ( '' === $parent || (string) $slug === $parent || ! isset( $pages[ $parent ] ) || isset( $ordered[ $parent ] ) ) {
				$ordered[ $slug ] = $page;
				unset( $left[ $slug ] );
				$progress = true;
			}
		}
		if ( ! $progress ) {
			$ordered += $left;
			break;
		}
	}
	return $ordered;
}

/**
 * Makes sure a variant's categories exist. Categories that are missing are created and
 * recorded in pixelgrid_starter_terms, so remove can delete them while they are empty.
 *
 * @param array $def Variant definition.
 * @return array Term IDs keyed by category slug.
 */
function pixelgrid_starter_categories( array $def ): array {
	$terms = get_option( 'pixelgrid_starter_terms', array() );
	$cats  = array();
	foreach ( (array) ( $def['categories'] ?? array() ) as $slug => $name ) {
		$term = get_term_by( 'slug', $slug, 'category' );
		if ( $term ) {
			$cats[ $slug ] = (int) $term->term_id;
			continue;
		}
		$new = wp_insert_term( $name, 'category', array( 'slug' => $slug ) );
		if ( ! is_wp_error( $new ) ) {
			$cats[ $slug ] = (int) $new['term_id'];
			$terms[]       = (int) $new['term_id'];
		}
	}
	update_option( 'pixelgrid_starter_terms', array_values( array_unique( $terms ) ), false );
	return $cats;
}

/**
 * Makes sure a variant's product categories exist. Missing ones are created and recorded in
 * pixelgrid_starter_product_cats, so remove can delete them while they are empty. Product
 * categories that already exist are reused and never recorded. Needs the product_cat taxonomy,
 * which WooCommerce registers; without it nothing is made.
 *
 * @param array $def Variant definition.
 * @return array Term IDs keyed by product category slug.
 */
function pixelgrid_starter_product_categories( array $def ): array {
	$wanted = (array) ( $def['product_categories'] ?? array() );
	if ( ! $wanted || ! taxonomy_exists( 'product_cat' ) ) {
		return array();
	}
	$terms = array_map( 'intval', (array) get_option( 'pixelgrid_starter_product_cats', array() ) );
	$cats  = array();
	foreach ( $wanted as $slug => $name ) {
		$term = get_term_by( 'slug', $slug, 'product_cat' );
		if ( $term ) {
			$cats[ $slug ] = (int) $term->term_id;
			continue;
		}
		$new = wp_insert_term( $name, 'product_cat', array( 'slug' => $slug ) );
		if ( ! is_wp_error( $new ) ) {
			$cats[ $slug ] = (int) $new['term_id'];
			$terms[]       = (int) $new['term_id'];
		} elseif ( 'term_exists' === $new->get_error_code() && (int) $new->get_error_data() > 0 ) {
			// The user has a category with this name under another slug: use it, never record it.
			$cats[ $slug ] = (int) $new->get_error_data();
		}
	}
	update_option( 'pixelgrid_starter_product_cats', array_values( array_unique( $terms ) ), false );
	return $cats;
}

/**
 * Records tags that setup created, in pixelgrid_starter_tags, so remove can delete them while
 * they are empty. Tags that existed before setup are never passed here.
 *
 * @param string[] $names Names of tags that did not exist before setup assigned them.
 */
function pixelgrid_starter_record_tags( array $names ): void {
	if ( ! $names ) {
		return;
	}
	$tags = (array) get_option( 'pixelgrid_starter_tags', array() );
	foreach ( $names as $name ) {
		$term = term_exists( $name, 'post_tag' );
		if ( is_array( $term ) && ! empty( $term['term_id'] ) ) {
			$tags[] = (int) $term['term_id'];
		}
	}
	update_option( 'pixelgrid_starter_tags', array_values( array_unique( array_map( 'intval', $tags ) ) ), false );
}

/**
 * Whether a variant's pages need its categories: its menu has a cat:{slug} entry, or one of
 * its page patterns, expanded, holds a pixelgrid-cat- marker class.
 *
 * @param array $def Variant definition.
 * @return bool
 */
function pixelgrid_starter_needs_categories( array $def ): bool {
	foreach ( (array) ( $def['menu'] ?? array() ) as $entry ) {
		if ( 0 === strpos( (string) $entry, 'cat:' ) ) {
			return true;
		}
	}
	$registry = WP_Block_Patterns_Registry::get_instance();
	foreach ( (array) ( $def['pages'] ?? array() ) as $page ) {
		$pattern = ! empty( $page[1] ) ? $registry->get_registered( $page[1] ) : null;
		if ( $pattern && false !== strpos( pixelgrid_starter_expand( $pattern['content'] ), 'pixelgrid-cat-' ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Points query blocks at the site's real categories. A core/query block whose className holds
 * pixelgrid-cat-{slug}, with {slug} in $cats, gets query.taxQuery.category = [ term ID ], or
 * query.taxQuery.include.category when the block already uses the include/exclude form.
 * Patterns carry no IDs; the IDs reach the blocks only here, in the pages setup creates.
 *
 * @param string $content Block markup.
 * @param array  $cats    Term IDs keyed by category slug.
 * @return string The markup, unchanged byte for byte when no block was changed.
 */
function pixelgrid_starter_fill_categories( string $content, array $cats ): string {
	if ( ! $cats || false === strpos( $content, 'pixelgrid-cat-' ) ) {
		return $content;
	}
	$changed = false;
	$blocks  = pixelgrid_starter_fill_category_blocks( parse_blocks( $content ), $cats, $changed );
	return $changed ? serialize_blocks( $blocks ) : $content;
}

/**
 * Walks a parsed block tree for pixelgrid_starter_fill_categories().
 *
 * @param array $blocks  Parsed blocks.
 * @param array $cats    Term IDs keyed by category slug.
 * @param bool  $changed Set to true when a block was changed.
 * @return array
 */
function pixelgrid_starter_fill_category_blocks( array $blocks, array $cats, bool &$changed ): array {
	foreach ( $blocks as $i => $block ) {
		if ( 'core/query' === $block['blockName'] && ! empty( $block['attrs']['className'] ) ) {
			foreach ( preg_split( '/\s+/', (string) $block['attrs']['className'], -1, PREG_SPLIT_NO_EMPTY ) as $class ) {
				if ( 0 !== strpos( $class, 'pixelgrid-cat-' ) ) {
					continue;
				}
				$slug = substr( $class, strlen( 'pixelgrid-cat-' ) );
				if ( ! isset( $cats[ $slug ] ) ) {
					continue;
				}
				$query = isset( $block['attrs']['query'] ) && is_array( $block['attrs']['query'] ) ? $block['attrs']['query'] : array();
				$tax   = isset( $query['taxQuery'] ) && is_array( $query['taxQuery'] ) ? $query['taxQuery'] : array();
				$ids   = array( (int) $cats[ $slug ] );
				// WordPress 6.8+ stores terms as taxQuery.include/exclude and migrates the older
				// taxQuery.category form when the editor opens the page. Write to whichever form the
				// block already uses, so a later run never adds a second, conflicting key. The older
				// form stays the default because WordPress 6.6 and 6.7 only read that one.
				if ( isset( $tax['include'] ) || isset( $tax['exclude'] ) ) {
					$include = isset( $tax['include'] ) && is_array( $tax['include'] ) ? $tax['include'] : array();
					$current = isset( $include['category'] ) ? $include['category'] : null;
					$fill    = empty( $current );
					if ( $fill ) {
						$include['category'] = $ids;
						$tax['include']      = $include;
					}
				} else {
					$current = isset( $tax['category'] ) ? $tax['category'] : null;
					$fill    = empty( $current );
					if ( $fill ) {
						$tax['category'] = $ids;
					}
				}
				// Only an empty list is filled: a category the user chose is never put back.
				if ( $fill ) {
					$query['taxQuery']              = $tax;
					$blocks[ $i ]['attrs']['query'] = $query;
					$changed                        = true;
				}
				break;
			}
		}
		if ( ! empty( $block['innerBlocks'] ) ) {
			$blocks[ $i ]['innerBlocks'] = pixelgrid_starter_fill_category_blocks( $block['innerBlocks'], $cats, $changed );
		}
	}
	return $blocks;
}

/**
 * Tells whether any post that is not in the trash still uses a term. A term count covers
 * published posts only, so drafts, scheduled and private posts are checked here.
 *
 * @param int    $term_id  Term ID.
 * @param string $taxonomy Taxonomy name.
 * @return bool
 */
function pixelgrid_starter_term_in_use( int $term_id, string $taxonomy ): bool {
	$statuses = array_values( array_diff( get_post_stati(), array( 'trash', 'auto-draft' ) ) );
	// The taxonomy's own post types: 'any' would skip types excluded from search.
	$object = get_taxonomy( $taxonomy );
	$types  = ( $object && ! empty( $object->object_type ) ) ? array_values( (array) $object->object_type ) : 'any';
	$found  = get_posts(
		array(
			'post_type'        => $types,
			'post_status'      => $statuses,
			'posts_per_page'   => 1,
			'fields'           => 'ids',
			'no_found_rows'    => true,
			'suppress_filters' => true,
			'tax_query'        => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'taxonomy'         => $taxonomy,
					'field'            => 'term_id',
					'terms'            => array( $term_id ),
					'include_children' => false,
				),
			),
		)
	);
	return ! empty( $found );
}

/**
 * Creates the starter content the user picked for one variant.
 *
 * @param string $variant Variant slug.
 * @param array  $options Keys: design, pages, posts, menu, reading (booleans). posts also
 *                        covers the variant's products, made only when WooCommerce is active.
 * @return array|WP_Error Counts of what was created (pages, posts, menu, and products for a
 *                        variant that has products), or an error when
 *                        the variant is unknown, unavailable or another variant is in use, or
 *                        pixelgrid_style_missing from the design apply (nothing is created).
 */
function pixelgrid_starter_create( string $variant, array $options ) {
	$def = pixelgrid_variant( $variant );
	if ( ! $def ) {
		return new WP_Error( 'pixelgrid_variant_unknown', __( 'That variant does not exist.', 'pixelgrid' ) );
	}
	if ( ! pixelgrid_variant_available( $def ) ) {
		return new WP_Error( 'pixelgrid_variant_unavailable', __( 'That variant needs a plugin that is not active.', 'pixelgrid' ) );
	}
	$active = pixelgrid_starter_active_variant();
	if ( '' !== $active && $variant !== $active ) {
		return new WP_Error( 'pixelgrid_variant_busy', __( 'Remove the current starter content to switch.', 'pixelgrid' ) );
	}
	$options = wp_parse_args(
		$options,
		array(
			'design'  => false,
			'pages'   => false,
			'posts'   => false,
			'menu'    => false,
			'reading' => false,
		)
	);

	// True once an item was made or found, or the design applied; only then is the variant recorded.
	$any = false;

	// The design goes first: a style file it cannot use stops setup before anything is created.
	if ( $options['design'] ) {
		$applied = pixelgrid_design_apply( $def );
		if ( is_wp_error( $applied ) ) {
			return $applied;
		}
		$any = true;
	}

	$made = array(
		'pages' => 0,
		'posts' => 0,
		'menu'  => 0,
	);
	if ( ! empty( $def['products'] ) ) {
		$made['products'] = 0;
	}
	$pages = array();

	// Categories come first, so the pages' query blocks can point at them. With Pages alone they
	// are made only when the variant's pages or menu use them.
	$need = $options['posts'] || ( $options['pages'] && pixelgrid_starter_needs_categories( $def ) );
	$cats = $need ? pixelgrid_starter_categories( $def ) : array();

	if ( $options['pages'] ) {
		foreach ( pixelgrid_starter_page_order( $def['pages'] ) as $slug => $page ) {
			$key      = pixelgrid_starter_key( $variant, 'page-' . $slug );
			$before   = pixelgrid_starter_find( 'page', $key );
			$pattern  = ! empty( $page[1] ) ? WP_Block_Patterns_Registry::get_instance()->get_registered( $page[1] ) : null;
			$template = ! empty( $page[2] ) ? $page[2] : '';
			$args     = array(
				'post_type'    => 'page',
				'post_title'   => $page[0],
				'post_name'    => $slug,
				'post_content' => $pattern ? pixelgrid_starter_expand( $pattern['content'] ) : '',
			);
			if ( $template ) {
				$args['page_template'] = $template;
			}
			$parent = ! empty( $page[3] ) ? (string) $page[3] : '';
			if ( '' !== $parent && ! empty( $pages[ $parent ] ) ) {
				$args['post_parent'] = (int) $pages[ $parent ];
			}
			$pages[ $slug ] = pixelgrid_starter_insert( $key, $args );
			if ( $pages[ $slug ] ) {
				$any = true;
			}
			if ( $pages[ $slug ] && ! $before ) {
				++$made['pages'];
			}
		}
		pixelgrid_starter_fix_links( $pages );
		// Pages made now or on an earlier run get the real category IDs.
		foreach ( $pages as $id ) {
			if ( ! $id ) {
				continue;
			}
			$content = (string) get_post_field( 'post_content', $id );
			$filled  = pixelgrid_starter_fill_categories( $content, $cats );
			if ( $filled !== $content ) {
				wp_update_post(
					wp_slash(
						array(
							'ID'           => $id,
							'post_content' => $filled,
						)
					)
				);
			}
		}
	}

	if ( $options['posts'] ) {
		$step = 0;
		foreach ( $def['posts'] as $item ) {
			$key    = pixelgrid_starter_key( $variant, 'post-' . $item['key'] );
			$before = pixelgrid_starter_find( 'post', $key );
			// A post's category is a slug or a list of slugs.
			$in = array();
			foreach ( (array) ( $item['category'] ?? array() ) as $cat ) {
				if ( isset( $cats[ $cat ] ) && ! in_array( $cats[ $cat ], $in, true ) ) {
					$in[] = $cats[ $cat ];
				}
			}
			$id = pixelgrid_starter_insert(
				$key,
				array(
					'post_type'     => 'post',
					'post_title'    => $item['title'],
					'post_name'     => $item['key'],
					'post_excerpt'  => $item['excerpt'],
					'post_content'  => $item['content'],
					'post_category' => $in,
					// The first post is the newest, so it leads a News front page ahead of the default post.
					// Dated in GMT so no site timezone turns it into a scheduled post.
					'post_date_gmt' => gmdate( 'Y-m-d H:i:s', time() - $step * 3 * DAY_IN_SECONDS ),
				)
			);
			++$step;
			if ( $id ) {
				$any = true;
			}
			if ( ! $id || $before ) {
				continue;
			}
			++$made['posts'];
			if ( ! empty( $item['tags'] ) ) {
				// Tags that do not exist yet are made here; record them so remove can delete them.
				$new_tags = array();
				foreach ( (array) $item['tags'] as $tag ) {
					if ( ! term_exists( (string) $tag, 'post_tag' ) ) {
						$new_tags[] = (string) $tag;
					}
				}
				wp_set_post_tags( $id, $item['tags'] );
				pixelgrid_starter_record_tags( $new_tags );
			}
			$image = ! empty( $item['image'] ) ? pixelgrid_starter_image( $variant, $item['image'] ) : 0;
			if ( $image ) {
				set_post_thumbnail( $id, $image );
			}
		}
	}

	// Products, through WooCommerce's own product objects. An existing marked product is left
	// alone, so prices and text the user changed are kept.
	if ( $options['posts'] && ! empty( $def['products'] ) && class_exists( 'WC_Product_Simple' ) ) {
		$product_cats = pixelgrid_starter_product_categories( $def );
		foreach ( (array) $def['products'] as $item ) {
			if ( empty( $item['key'] ) ) {
				continue;
			}
			$key      = pixelgrid_starter_key( $variant, 'product-' . $item['key'] );
			$existing = pixelgrid_starter_find( 'product', $key );
			if ( $existing ) {
				$any = true;
				continue;
			}
			$in = array();
			foreach ( (array) ( $item['category'] ?? array() ) as $cat ) {
				if ( isset( $product_cats[ $cat ] ) && ! in_array( $product_cats[ $cat ], $in, true ) ) {
					$in[] = $product_cats[ $cat ];
				}
			}
			$product = new WC_Product_Simple();
			$product->set_name( (string) ( $item['name'] ?? '' ) );
			$product->set_slug( (string) $item['key'] );
			$product->set_regular_price( (string) ( $item['price'] ?? '' ) );
			if ( isset( $item['sale'] ) && '' !== (string) $item['sale'] ) {
				$product->set_sale_price( (string) $item['sale'] );
			}
			if ( ! empty( $item['featured'] ) ) {
				$product->set_featured( true );
			}
			$product->set_short_description( (string) ( $item['short'] ?? '' ) );
			$product->set_description( (string) ( $item['content'] ?? '' ) );
			if ( $in ) {
				$product->set_category_ids( $in );
			}
			$image = ! empty( $item['image'] ) ? pixelgrid_starter_image( $variant, $item['image'] ) : 0;
			if ( $image ) {
				$product->set_image_id( $image );
			}
			$product->set_status( 'publish' );
			$id = (int) $product->save();
			if ( ! $id ) {
				continue;
			}
			update_post_meta( $id, '_pixelgrid_starter', $key );
			$any = true;
			++$made['products'];
		}
	}

	if ( $options['menu'] && $pages ) {
		$links = array();
		foreach ( $def['menu'] as $slug ) {
			if ( 'woo:shop' === (string) $slug ) {
				// The WooCommerce shop page, linked only while WooCommerce is active and the page exists.
				$shop_page = function_exists( 'wc_get_page_id' ) ? (int) wc_get_page_id( 'shop' ) : 0;
				if ( $shop_page <= 0 || 'publish' !== get_post_status( $shop_page ) ) {
					continue;
				}
				$links[] = '<!-- wp:navigation-link ' . serialize_block_attributes(
					array(
						'label' => get_the_title( $shop_page ),
						'type'  => 'page',
						'id'    => $shop_page,
						'url'   => wc_get_page_permalink( 'shop' ),
						'kind'  => 'post-type',
					)
				) . ' /-->';
				continue;
			}
			if ( 0 === strpos( (string) $slug, 'cat:' ) ) {
				// A category entry, linked only when the category exists.
				$term = get_term_by( 'slug', substr( (string) $slug, 4 ), 'category' );
				if ( ! $term ) {
					continue;
				}
				$links[] = '<!-- wp:navigation-link ' . serialize_block_attributes(
					array(
						'label' => $term->name,
						'type'  => 'category',
						'id'    => (int) $term->term_id,
						'url'   => get_category_link( $term->term_id ),
						'kind'  => 'taxonomy',
					)
				) . ' /-->';
				continue;
			}
			if ( empty( $pages[ $slug ] ) ) {
				continue;
			}
			$links[] = '<!-- wp:navigation-link ' . serialize_block_attributes(
				array(
					'label' => get_the_title( $pages[ $slug ] ),
					'type'  => 'page',
					'id'    => $pages[ $slug ],
					'url'   => get_permalink( $pages[ $slug ] ),
					'kind'  => 'post-type',
				)
			) . ' /-->';
		}
		$key    = pixelgrid_starter_key( $variant, 'menu' );
		$before = pixelgrid_starter_find( 'wp_navigation', $key );
		$menu   = $links ? pixelgrid_starter_insert(
			$key,
			array(
				'post_type'    => 'wp_navigation',
				'post_title'   => __( 'Pixelgrid menu', 'pixelgrid' ),
				'post_content' => implode( "\n", $links ),
			)
		) : 0;
		if ( $menu ) {
			$any = true;
		}
		if ( $menu && ! $before ) {
			$made['menu'] = 1;
		}
	}

	$front = $def['front'];
	if ( $options['reading'] && $front && ! empty( $pages[ $front ] ) ) {
		$posts_page = ( $def['posts_page'] && ! empty( $pages[ $def['posts_page'] ] ) ) ? (int) $pages[ $def['posts_page'] ] : 0;
		if ( ! get_option( 'pixelgrid_starter_reading' ) ) {
			update_option(
				'pixelgrid_starter_reading',
				array(
					'show_on_front'  => get_option( 'show_on_front' ),
					'page_on_front'  => (int) get_option( 'page_on_front' ),
					'page_for_posts' => (int) get_option( 'page_for_posts' ),
				),
				false
			);
		}
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', (int) $pages[ $front ] );
		update_option( 'page_for_posts', $posts_page );
	}

	if ( $any ) {
		update_option( 'pixelgrid_starter_variant', $variant, false );
	}
	update_option( 'pixelgrid_starter_done', 1, false );
	return $made;
}

/**
 * Removes everything the setup created, restores the reading settings it changed and
 * undoes the design change when it can.
 *
 * @return array Keys: removed (int), styles_restored (bool), kept (string[], "{type}:{slug}"),
 *               styles_written (bool, whether the applied design had written the styles),
 *               revisions (bool, whether the user global styles have revisions to recover).
 */
function pixelgrid_starter_remove(): array {
	$count   = 0;
	$created = pixelgrid_starter_created();
	// Children before parents, deepest first, so no child is left published under a trashed parent.
	$depth = array();
	foreach ( $created['page'] as $id ) {
		$depth[ $id ] = count( get_post_ancestors( $id ) );
	}
	usort(
		$created['page'],
		function ( $a, $b ) use ( $depth ) {
			return $depth[ $b ] - $depth[ $a ];
		}
	);
	foreach ( $created as $type => $ids ) {
		foreach ( $ids as $id ) {
			// A starter image that the user's own content still shows is left in the library.
			if ( 'attachment' === $type && pixelgrid_starter_image_in_use( (int) $id ) ) {
				// Still shown on one of the user's own posts: it becomes theirs, so drop the starter marker.
				delete_post_meta( (int) $id, '_pixelgrid_starter' );
				continue;
			}
			$done = 'attachment' === $type ? wp_delete_attachment( $id, true ) : wp_trash_post( $id );
			if ( $done ) {
				++$count;
			}
		}
	}
	// Products are found by post type and trashed without WooCommerce, which may be inactive now.
	foreach ( pixelgrid_starter_products() as $id ) {
		if ( wp_trash_post( (int) $id ) ) {
			++$count;
		}
	}
	foreach ( get_option( 'pixelgrid_starter_terms', array() ) as $term_id ) {
		$term = get_term( (int) $term_id, 'category' );
		if ( $term && ! is_wp_error( $term ) && 0 === (int) $term->count && ! pixelgrid_starter_term_in_use( (int) $term_id, 'category' ) ) {
			wp_delete_term( (int) $term_id, 'category' );
		}
	}
	foreach ( (array) get_option( 'pixelgrid_starter_tags', array() ) as $term_id ) {
		$term = get_term( (int) $term_id, 'post_tag' );
		if ( $term && ! is_wp_error( $term ) && 0 === (int) $term->count && ! pixelgrid_starter_term_in_use( (int) $term_id, 'post_tag' ) ) {
			wp_delete_term( (int) $term_id, 'post_tag' );
		}
	}
	// Without the product_cat taxonomy (WooCommerce inactive) the record is kept for a later run.
	$product_cats_done = taxonomy_exists( 'product_cat' );
	if ( $product_cats_done ) {
		foreach ( (array) get_option( 'pixelgrid_starter_product_cats', array() ) as $term_id ) {
			$term = get_term( (int) $term_id, 'product_cat' );
			if ( $term && ! is_wp_error( $term ) && 0 === (int) $term->count && ! pixelgrid_starter_term_in_use( (int) $term_id, 'product_cat' ) ) {
				wp_delete_term( (int) $term_id, 'product_cat' );
			}
		}
	}
	$reading = get_option( 'pixelgrid_starter_reading' );
	if ( is_array( $reading ) ) {
		update_option( 'show_on_front', $reading['show_on_front'] );
		update_option( 'page_on_front', $reading['page_on_front'] );
		update_option( 'page_for_posts', $reading['page_for_posts'] );
	}

	$design = pixelgrid_design_undo();

	delete_option( 'pixelgrid_starter_terms' );
	delete_option( 'pixelgrid_starter_tags' );
	if ( $product_cats_done ) {
		delete_option( 'pixelgrid_starter_product_cats' );
	}
	delete_option( 'pixelgrid_starter_reading' );
	delete_option( 'pixelgrid_starter_done' );
	delete_option( 'pixelgrid_starter_variant' );

	return array(
		'removed'         => $count,
		'styles_restored' => (bool) $design['styles_restored'],
		'kept'            => array_values( (array) $design['kept'] ),
		'styles_written'  => (bool) $design['styles_written'],
		'revisions'       => (bool) $design['revisions'],
	);
}

/**
 * Upgrades starter content made by 1.2.0, whose markers had no variant prefix, to the IT variant.
 * Runs once, when the stored schema is below 2, and is safe to run again.
 */
function pixelgrid_starter_upgrade(): void {
	if ( (int) get_option( 'pixelgrid_starter_schema', 0 ) >= 2 ) {
		return;
	}
	$ids = get_posts(
		array(
			'post_type'        => pixelgrid_starter_any_type(),
			'post_status'      => array_keys( get_post_stati() ),
			'posts_per_page'   => -1, // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_posts_per_page -- one-time upgrade of the theme's own markers.
			'fields'           => 'ids',
			'no_found_rows'    => true,
			'suppress_filters' => true,
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- one-time upgrade of the theme's own markers.
			'meta_query'       => array(
				array(
					'key'     => '_pixelgrid_starter',
					'value'   => ':',
					'compare' => 'NOT LIKE',
				),
			),
		)
	);
	foreach ( $ids as $id ) {
		foreach ( get_post_meta( (int) $id, '_pixelgrid_starter', false ) as $old ) {
			if ( false === strpos( (string) $old, ':' ) ) {
				update_post_meta( (int) $id, '_pixelgrid_starter', pixelgrid_starter_key( 'it', $old ), $old );
			}
		}
	}

	if ( '' === pixelgrid_starter_active_variant() ) {
		$created = pixelgrid_starter_created();
		if ( $created['page'] || $created['post'] || $created['attachment'] || $created['wp_navigation'] ) {
			update_option( 'pixelgrid_starter_variant', 'it', false );
		}
	}
	update_option( 'pixelgrid_starter_schema', 2 );
}
add_action( 'admin_init', 'pixelgrid_starter_upgrade' );
