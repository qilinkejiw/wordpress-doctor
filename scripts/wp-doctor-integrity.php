<?php
/**
 * Read-only internal consistency checks for WP-CLI:
 *   wp eval-file wp-doctor-integrity.php --path=/path/to/wordpress
 *
 * Output: JSON. No writes. Deep content scan is opt-in via WP_DOCTOR_DEEP=1.
 */
if ( ! defined( 'ABSPATH' ) ) {
	fwrite( STDERR, "Run with: wp eval-file wp-doctor-integrity.php --path=/path/to/wordpress\n" );
	exit( 1 );
}

global $wpdb;

$issues = array();
$add    = static function ( $code, $severity, $message, $count = 0, $sample = array() ) use ( &$issues ) {
	$issues[] = array(
		'code'     => $code,
		'severity' => $severity,
		'message'  => $message,
		'count'    => (int) $count,
		'sample'   => array_slice( $sample, 0, 5 ),
	);
};

$home = home_url( '/' );
$site = site_url( '/' );
if ( untrailingslashit( $home ) !== untrailingslashit( $site ) ) {
	$add( 'home_site_mismatch', 'high', 'home_url() and site_url() differ; check WP_HOME/WP_SITEURL and options.', 1, array( $home, $site ) );
}

$bad_thumbs = $wpdb->get_results(
	"SELECT p.ID, pm.meta_value AS thumb_id
	   FROM {$wpdb->posts} p
	   JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = '_thumbnail_id'
	  WHERE p.post_type IN ('post','page','product') AND p.post_status = 'publish'
	    AND pm.meta_value <> ''
	    AND NOT EXISTS (SELECT 1 FROM {$wpdb->posts} a WHERE a.ID = CAST(pm.meta_value AS UNSIGNED) AND a.post_type = 'attachment')
	  LIMIT 20",
	ARRAY_A
);
if ( $bad_thumbs ) {
	$add( 'invalid_featured_image', 'medium', 'Published objects reference missing attachment IDs.', count( $bad_thumbs ), $bad_thumbs );
}

$bad_term_thumbs = $wpdb->get_results(
	"SELECT tm.term_id, tm.meta_value AS thumb_id
	   FROM {$wpdb->termmeta} tm
	   JOIN {$wpdb->terms} t ON t.term_id = tm.term_id
	  WHERE tm.meta_key = 'thumbnail_id' AND tm.meta_value <> '' AND tm.meta_value <> '0'
	    AND NOT EXISTS (SELECT 1 FROM {$wpdb->posts} a WHERE a.ID = CAST(tm.meta_value AS UNSIGNED) AND a.post_type = 'attachment')
	  LIMIT 20",
	ARRAY_A
);
if ( $bad_term_thumbs ) {
	$add( 'invalid_term_thumbnail', 'medium', 'Term thumbnail_id references a missing attachment.', count( $bad_term_thumbs ), $bad_term_thumbs );
}

$dup_slugs = $wpdb->get_results(
	"SELECT post_type, post_name, COUNT(*) AS c
	   FROM {$wpdb->posts}
	  WHERE post_type IN ('post','page','product')
	    AND post_status IN ('publish','draft') AND post_name <> ''
	  GROUP BY post_type, post_name HAVING c > 1
	  ORDER BY c DESC LIMIT 20",
	ARRAY_A
);
if ( $dup_slugs ) {
	$add( 'duplicate_slugs', 'medium', 'Duplicate post_name within a post type; permalinks may collide.', count( $dup_slugs ), $dup_slugs );
}

$orphan_postmeta = (int) $wpdb->get_var(
	"SELECT COUNT(*) FROM {$wpdb->postmeta} pm
	  LEFT JOIN {$wpdb->posts} p ON p.ID = pm.post_id
	 WHERE p.ID IS NULL"
);
if ( $orphan_postmeta > 0 ) {
	$add( 'orphan_postmeta', 'low', 'postmeta rows without a parent post.', $orphan_postmeta );
}

$orphan_termmeta = (int) $wpdb->get_var(
	"SELECT COUNT(*) FROM {$wpdb->termmeta} tm
	  LEFT JOIN {$wpdb->terms} t ON t.term_id = tm.term_id
	 WHERE t.term_id IS NULL"
);
if ( $orphan_termmeta > 0 ) {
	$add( 'orphan_termmeta', 'low', 'termmeta rows without a parent term.', $orphan_termmeta );
}

$autoload_bytes = (int) $wpdb->get_var(
	"SELECT COALESCE(SUM(LENGTH(option_value)),0) FROM {$wpdb->options}
	  WHERE autoload IN ('yes','on','auto')"
);
if ( $autoload_bytes > 1024 * 1024 ) {
	$add( 'autoload_bloat', 'medium', 'Autoloaded options exceed 1 MiB.', 1, array( 'bytes' => $autoload_bytes ) );
}

$uploads = wp_get_upload_dir();
if ( ! is_dir( $uploads['basedir'] ) || ! is_writable( $uploads['basedir'] ) ) {
	$add( 'uploads_unwritable', 'high', 'Uploads directory is missing or not writable.', 1, array( $uploads['basedir'] ) );
}

$sample_ids = $wpdb->get_col(
	"SELECT ID FROM {$wpdb->posts}
	  WHERE post_type IN ('post','page','product') AND post_status = 'publish'
	  ORDER BY post_modified DESC LIMIT 20"
);
$missing_files = array();
foreach ( $sample_ids as $id ) {
	$thumb = (int) get_post_thumbnail_id( (int) $id );
	if ( ! $thumb ) {
		continue;
	}
	$file = get_attached_file( $thumb );
	if ( $file && ! file_exists( $file ) ) {
		$missing_files[] = array( 'post_id' => (int) $id, 'attachment_id' => $thumb );
	}
}
if ( $missing_files ) {
	$add( 'missing_upload_file', 'high', 'Featured image metadata points to a missing file (sample of recent posts).', count( $missing_files ), $missing_files );
}

$deep = getenv( 'WP_DOCTOR_DEEP' ) === '1';
if ( $deep ) {
	$rows = $wpdb->get_results(
		"SELECT ID, post_content FROM {$wpdb->posts}
		  WHERE post_type IN ('post','page','product') AND post_status = 'publish'
		    AND post_content LIKE '%/wp-content/uploads/%'
		  ORDER BY post_modified DESC LIMIT 200",
		ARRAY_A
	);
	$missing_refs = array();
	foreach ( $rows as $row ) {
		if ( preg_match_all( '~/wp-content/uploads/[^"\'<>\s)]+~i', (string) $row['post_content'], $m ) ) {
			foreach ( array_unique( $m[0] ) as $rel ) {
				$rel = preg_replace( '~[?#].*$~', '', $rel );
				$path = WP_CONTENT_DIR . substr( $rel, strlen( '/wp-content' ) );
				if ( ! file_exists( $path ) ) {
					$missing_refs[] = array( 'post_id' => (int) $row['ID'], 'path' => $rel );
					break;
				}
			}
		}
	}
	if ( $missing_refs ) {
		$add( 'missing_content_upload', 'medium', 'Content references uploads that do not exist (sample of 200 recent posts).', count( $missing_refs ), $missing_refs );
	}
}

echo wp_json_encode(
	array(
		'generated_at' => gmdate( 'c' ),
		'home'         => $home,
		'site_url'     => $site,
		'deep'         => $deep,
		'issues'       => $issues,
	),
	JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
) . "\n";
