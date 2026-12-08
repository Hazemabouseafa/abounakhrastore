<?php
/**
 * Resumable CSV / Excel (UTF-8 BOM) Product & Inventory Importer / Exporter.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Abou_Nakhra_CSV_Import_Export {

	public static function init(): void {
		add_action( 'admin_post_an_export_products_csv', array( __CLASS__, 'handle_export_csv' ) );
		add_action( 'admin_post_an_export_import_errors', array( __CLASS__, 'handle_export_errors' ) );
		add_action( 'admin_post_an_download_csv_template', array( __CLASS__, 'handle_download_template' ) );
	}

	/**
	 * Save uploaded CSV into uploads/abou-nakhra-imports, validate structure, and register resumable job.
	 */
	public static function create_job_from_file( string $csv_path, int $user_id = 0 ): array {
		if ( ! file_exists( $csv_path ) || ! is_readable( $csv_path ) ) {
			return array( 'ok' => false, 'error' => 'ملف CSV غير موجود أو غير قابل للقراءة.' );
		}

		$rows = self::read_csv_rows( $csv_path );
		if ( empty( $rows ) ) {
			return array( 'ok' => false, 'error' => 'الملف فارغ أو لا يحتوي على صفوف بيانات صالحة.' );
		}

		$validation_errors = self::validate_rows( $rows );
		$job_key           = 'imp_' . gmdate( 'YmdHis' ) . '_' . wp_generate_password( 8, false, false );

		global $wpdb;
		$table = $wpdb->prefix . 'an_import_jobs';
		$wpdb->insert(
			$table,
			array(
				'job_key'        => $job_key,
				'user_id'        => $user_id > 0 ? $user_id : get_current_user_id(),
				'file_path'      => $csv_path,
				'total_rows'     => count( $rows ),
				'processed_rows' => 0,
				'created_count'  => 0,
				'updated_count'  => 0,
				'error_count'    => count( $validation_errors ),
				'status'         => 'ready',
				'errors_json'    => wp_json_encode( $validation_errors, JSON_UNESCAPED_UNICODE ),
				'created_at'     => current_time( 'mysql' ),
			),
			array( '%s', '%d', '%s', '%d', '%d', '%d', '%d', '%d', '%s', '%s', '%s' )
		);

		return array(
			'ok'                => true,
			'job_key'           => $job_key,
			'total_rows'        => count( $rows ),
			'validation_errors' => $validation_errors,
		);
	}

	/**
	 * Process the next batch of a resumable import job.
	 */
	public static function process_batch( string $job_key, int $batch_size = 25 ): array {
		global $wpdb;
		$table = $wpdb->prefix . 'an_import_jobs';
		$job   = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE job_key = %s LIMIT 1", $job_key ),
			ARRAY_A
		);
		if ( ! $job ) {
			return array( 'ok' => false, 'error' => 'مهمة الاستيراد غير موجودة.' );
		}
		if ( 'completed' === $job['status'] ) {
			return array(
				'ok'             => true,
				'done'           => true,
				'job_key'        => $job_key,
				'total_rows'     => (int) $job['total_rows'],
				'processed_rows' => (int) $job['processed_rows'],
				'created_count'  => (int) $job['created_count'],
				'updated_count'  => (int) $job['updated_count'],
				'error_count'    => (int) $job['error_count'],
			);
		}

		$rows   = self::read_csv_rows( $job['file_path'] );
		$offset = (int) $job['processed_rows'];
		$slice  = array_slice( $rows, $offset, max( 1, $batch_size ), true );

		$errors  = json_decode( (string) ( $job['errors_json'] ?? '[]' ), true );
		$errors  = is_array( $errors ) ? $errors : array();
		$created = (int) $job['created_count'];
		$updated = (int) $job['updated_count'];

		// Reset initial pre-scan error count on first batch so runtime errors don't double-count.
		if ( 0 === $offset ) {
			$errors = array();
		}

		foreach ( $slice as $row_index => $row ) {
			$line_num = $row_index + 2; // 1-indexed + header row.
			$res      = self::import_single_row( $row, $line_num );
			if ( ! $res['ok'] ) {
				$errors[] = array(
					'line'  => $line_num,
					'sku'   => (string) ( $row['sku'] ?? '' ),
					'error' => $res['error'],
				);
			} elseif ( 'created' === $res['action'] ) {
				$created++;
			} else {
				$updated++;
			}
			$offset++;
		}

		$done   = $offset >= count( $rows );
		$status = $done ? 'completed' : 'in_progress';

		$wpdb->update(
			$table,
			array(
				'processed_rows' => $offset,
				'created_count'  => $created,
				'updated_count'  => $updated,
				'error_count'    => count( $errors ),
				'status'         => $status,
				'errors_json'    => wp_json_encode( $errors, JSON_UNESCAPED_UNICODE ),
			),
			array( 'job_key' => $job_key ),
			array( '%d', '%d', '%d', '%d', '%s', '%s' ),
			array( '%s' )
		);

		if ( $done ) {
			wc_delete_product_transients();
		}

		return array(
			'ok'             => true,
			'done'           => $done,
			'job_key'        => $job_key,
			'total_rows'     => count( $rows ),
			'processed_rows' => $offset,
			'created_count'  => $created,
			'updated_count'  => $updated,
			'error_count'    => count( $errors ),
			'errors'         => array_slice( $errors, -20 ),
		);
	}

	public static function read_csv_rows( string $csv_path ): array {
		$handle = fopen( $csv_path, 'rb' );
		if ( ! $handle ) {
			return array();
		}

		// Strip UTF-8 BOM if present (Excel CSV export compatibility).
		$bom = fread( $handle, 3 );
		if ( "\xEF\xBB\xBF" !== $bom ) {
			rewind( $handle );
		}

		$header = fgetcsv( $handle );
		if ( ! is_array( $header ) || empty( $header ) ) {
			fclose( $handle );
			return array();
		}

		$keys = array_map(
			static fn( $k ) => strtolower( trim( str_replace( array( ' ', '-' ), '_', (string) $k ) ) ),
			$header
		);

		$rows = array();
		while ( false !== ( $data = fgetcsv( $handle ) ) ) {
			if ( 1 === count( $data ) && '' === trim( (string) $data[0] ) ) {
				continue;
			}
			$assoc = array();
			foreach ( $keys as $idx => $key ) {
				if ( '' !== $key ) {
					$assoc[ $key ] = isset( $data[ $idx ] ) ? trim( (string) $data[ $idx ] ) : '';
				}
			}
			$rows[] = $assoc;
		}
		fclose( $handle );
		return $rows;
	}

	public static function validate_rows( array $rows ): array {
		$errors   = array();
		$seen_sku = array();

		foreach ( $rows as $idx => $row ) {
			$line = $idx + 2;
			$sku  = (string) ( $row['sku'] ?? '' );
			$type = strtolower( (string) ( $row['type'] ?? 'simple' ) );

			if ( '' === $sku ) {
				$errors[] = array( 'line' => $line, 'sku' => '', 'error' => 'حقل SKU مطلوب ولا يمكن أن يكون فارغاً.' );
				continue;
			}
			if ( isset( $seen_sku[ $sku ] ) ) {
				$errors[] = array( 'line' => $line, 'sku' => $sku, 'error' => 'SKU مكرر داخل نفس الملف (تمت رؤية السطر ' . $seen_sku[ $sku ] . ' مسبقاً).' );
			}
			$seen_sku[ $sku ] = $line;

			if ( 'variation' !== $type && '' === (string) ( $row['name'] ?? '' ) && ! wc_get_product_id_by_sku( $sku ) ) {
				$errors[] = array( 'line' => $line, 'sku' => $sku, 'error' => 'اسم المنتج مطلوب عند إضافة منتج جديد.' );
			}

			$reg = $row['regular_price'] ?? '';
			if ( '' !== $reg && ( ! is_numeric( $reg ) || (float) $reg < 0 ) ) {
				$errors[] = array( 'line' => $line, 'sku' => $sku, 'error' => 'السعر الأساسي يجب أن يكون رقماً موجباً.' );
			}
			$sale = $row['sale_price'] ?? '';
			if ( '' !== $sale && ( ! is_numeric( $sale ) || (float) $sale < 0 || ( '' !== $reg && (float) $sale > (float) $reg ) ) ) {
				$errors[] = array( 'line' => $line, 'sku' => $sku, 'error' => 'سعر العرض غير صالح أو أكبر من السعر الأساسي.' );
			}
			$stock = $row['stock_qty'] ?? '';
			if ( '' !== $stock && ( ! is_numeric( $stock ) || (int) $stock < 0 ) ) {
				$errors[] = array( 'line' => $line, 'sku' => $sku, 'error' => 'كمية المخزون يجب أن تكون عدداً صحيحاً غير سالب.' );
			}
			$img = (string) ( $row['image_url'] ?? '' );
			if ( '' !== $img && ! filter_var( $img, FILTER_VALIDATE_URL ) && ! str_starts_with( $img, 'local://' ) ) {
				$errors[] = array( 'line' => $line, 'sku' => $sku, 'error' => 'رابط الصورة غير صالح.' );
			}
		}
		return $errors;
	}

	private static function import_single_row( array $row, int $line ): array {
		$sku  = sanitize_text_field( (string) ( $row['sku'] ?? '' ) );
		$type = strtolower( sanitize_key( (string) ( $row['type'] ?? 'simple' ) ) );
		if ( '' === $sku ) {
			return array( 'ok' => false, 'error' => 'SKU فارغ في السطر ' . $line );
		}

		$existing_id = (int) wc_get_product_id_by_sku( $sku );
		$is_new      = ( 0 === $existing_id );

		if ( 'variation' === $type ) {
			$parent_sku = sanitize_text_field( (string) ( $row['parent_sku'] ?? '' ) );
			$parent_id  = $parent_sku ? (int) wc_get_product_id_by_sku( $parent_sku ) : 0;
			if ( ! $parent_id ) {
				return array( 'ok' => false, 'error' => 'لم يتم العثور على المنتج الأب بالـ SKU: ' . $parent_sku );
			}
			$product = $existing_id ? wc_get_product( $existing_id ) : new WC_Product_Variation();
			if ( ! $product instanceof WC_Product_Variation ) {
				return array( 'ok' => false, 'error' => 'الـ SKU مسجل لنوع منتج مختلف.' );
			}
			$product->set_parent_id( $parent_id );
			$attrs = array();
			if ( ! empty( $row['color'] ) ) {
				$attrs['color'] = sanitize_text_field( (string) $row['color'] );
			}
			if ( ! empty( $row['size'] ) ) {
				$attrs['size'] = sanitize_text_field( (string) $row['size'] );
			}
			if ( ! empty( $attrs ) ) {
				$product->set_attributes( $attrs );
			}
		} elseif ( 'variable' === $type ) {
			if ( $existing_id > 0 ) {
				wp_set_object_terms( $existing_id, 'variable', 'product_type' );
				clean_post_cache( $existing_id );
			}
			$product = $existing_id ? wc_get_product( $existing_id ) : new WC_Product_Variable();
			if ( ! $product instanceof WC_Product_Variable ) {
				$product = new WC_Product_Variable( $existing_id ?: 0 );
			}
		} else {
			$product = $existing_id ? wc_get_product( $existing_id ) : new WC_Product_Simple();
			if ( ! $product instanceof WC_Product ) {
				$product = new WC_Product_Simple();
			}
		}

		if ( $is_new ) {
			try {
				$product->set_sku( $sku );
			} catch ( WC_Data_Exception $e ) {
				return array( 'ok' => false, 'error' => $e->getMessage() );
			}
		}

		if ( ! empty( $row['name'] ) && 'variation' !== $type ) {
			$product->set_name( sanitize_text_field( (string) $row['name'] ) );
		}
		if ( isset( $row['short_description'] ) && '' !== $row['short_description'] && 'variation' !== $type ) {
			$product->set_short_description( wp_kses_post( (string) $row['short_description'] ) );
		}
		if ( isset( $row['description'] ) && '' !== $row['description'] ) {
			$product->set_description( wp_kses_post( (string) $row['description'] ) );
		}
		if ( isset( $row['status'] ) && '' !== $row['status'] ) {
			$st = in_array( $row['status'], array( 'publish', 'draft', 'private' ), true ) ? $row['status'] : 'publish';
			$product->set_status( $st );
		} elseif ( $is_new ) {
			$product->set_status( 'publish' );
		}

		if ( isset( $row['regular_price'] ) && '' !== $row['regular_price'] ) {
			if ( ! is_numeric( $row['regular_price'] ) || (float) $row['regular_price'] < 0 ) {
				return array( 'ok' => false, 'error' => 'سعر أساسي غير صحيح.' );
			}
			$product->set_regular_price( (string) $row['regular_price'] );
		}
		if ( array_key_exists( 'sale_price', $row ) ) {
			if ( '' === $row['sale_price'] ) {
				$product->set_sale_price( '' );
			} elseif ( is_numeric( $row['sale_price'] ) && (float) $row['sale_price'] >= 0 ) {
				$product->set_sale_price( (string) $row['sale_price'] );
			} else {
				return array( 'ok' => false, 'error' => 'سعر عرض غير صحيح.' );
			}
		}

		// Product attributes (variation-enabled for variable products, informational for simple products).
		if ( in_array( $type, array( 'variable', 'simple' ), true ) ) {
			$is_var    = ( 'variable' === $type );
			$var_attrs = array();
			if ( ! empty( $row['color'] ) ) {
				$a = new WC_Product_Attribute();
				$a->set_name( 'color' );
				$a->set_options( array_map( 'trim', explode( '|', (string) $row['color'] ) ) );
				$a->set_visible( true );
				$a->set_variation( $is_var );
				$var_attrs[] = $a;
			}
			if ( ! empty( $row['size'] ) ) {
				$a = new WC_Product_Attribute();
				$a->set_name( 'size' );
				$a->set_options( array_map( 'trim', explode( '|', (string) $row['size'] ) ) );
				$a->set_visible( true );
				$a->set_variation( $is_var );
				$var_attrs[] = $a;
			}
			if ( ! empty( $var_attrs ) ) {
				$product->set_attributes( $var_attrs );
			}
		}

		$prev_stock = $product->managing_stock() ? (int) $product->get_stock_quantity() : null;
		if ( isset( $row['stock_qty'] ) && '' !== $row['stock_qty'] ) {
			if ( ! is_numeric( $row['stock_qty'] ) || (int) $row['stock_qty'] < 0 ) {
				return array( 'ok' => false, 'error' => 'كمية مخزون غير صحيحة.' );
			}
			$qty = max( 0, (int) $row['stock_qty'] );
			$product->set_manage_stock( true );
			$product->set_stock_quantity( $qty );
			$product->set_stock_status( $qty > 0 ? 'instock' : 'outofstock' );
		} elseif ( isset( $row['stock_status'] ) && in_array( $row['stock_status'], array( 'instock', 'outofstock', 'onbackorder' ), true ) ) {
			$product->set_stock_status( $row['stock_status'] );
		}

		if ( ! empty( $row['categories'] ) && 'variation' !== $type ) {
			$cat_ids = self::resolve_categories( (string) $row['categories'] );
			if ( ! empty( $cat_ids ) ) {
				$product->set_category_ids( $cat_ids );
			}
		}

		if ( ! empty( $row['image_url'] ) ) {
			$att_id = self::sideload_or_reuse_image( (string) $row['image_url'] );
			if ( $att_id > 0 ) {
				$product->set_image_id( $att_id );
			}
		}
		if ( ! empty( $row['gallery_urls'] ) && 'variation' !== $type ) {
			$gal_ids = array();
			foreach ( explode( '|', (string) $row['gallery_urls'] ) as $gurl ) {
				$gurl = trim( $gurl );
				if ( '' !== $gurl ) {
					$gid = self::sideload_or_reuse_image( $gurl );
					if ( $gid > 0 ) {
						$gal_ids[] = $gid;
					}
				}
			}
			if ( ! empty( $gal_ids ) ) {
				$product->set_gallery_image_ids( $gal_ids );
			}
		}

		if ( isset( $row['featured'] ) && '' !== $row['featured'] && 'variation' !== $type ) {
			$product->set_featured( in_array( strtolower( (string) $row['featured'] ), array( '1', 'true', 'yes' ), true ) );
		}
		if ( ! empty( $row['added_at'] ) && 'variation' !== $type ) {
			$ts = strtotime( (string) $row['added_at'] . ' 12:00:00' );
			if ( $ts ) {
				$product->set_date_created( $ts );
			}
		}
		if ( array_key_exists( 'brand', $row ) && 'variation' !== $type ) {
			$product->update_meta_data( '_an_brand', sanitize_text_field( (string) $row['brand'] ) );
		}
		if ( isset( $row['specs'] ) && '' !== $row['specs'] && 'variation' !== $type ) {
			$specs_arr = array_values( array_filter( array_map( 'trim', explode( '|', (string) $row['specs'] ) ) ) );
			$product->update_meta_data( '_an_specs', $specs_arr );
		}
		if ( ! empty( $row['is_sample'] ) ) {
			$product->update_meta_data( '_an_is_sample', 'yes' );
		}

		$saved_id = $product->save();
		if ( ! $saved_id ) {
			return array( 'ok' => false, 'error' => 'فشل حفظ المنتج في قاعدة البيانات.' );
		}

		// Record stock change in movement ledger if stock changed.
		if ( isset( $row['stock_qty'] ) && '' !== $row['stock_qty'] ) {
			$new_qty = (int) $row['stock_qty'];
			if ( null === $prev_stock || $prev_stock !== $new_qty ) {
				Abou_Nakhra_Inventory::log_movement(
					'variation' === $type ? $product->get_parent_id() : $saved_id,
					'variation' === $type ? $saved_id : 0,
					$sku,
					$prev_stock ?? 0,
					$new_qty - ( $prev_stock ?? 0 ),
					$new_qty,
					'استيراد ملف CSV',
					'تحديث كمية عبر مستورد CSV/Excel',
					0,
					'csv_import'
				);
			}
		}

		return array(
			'ok'         => true,
			'action'     => $is_new ? 'created' : 'updated',
			'product_id' => $saved_id,
		);
	}

	private static function resolve_categories( string $cat_string ): array {
		$ids = array();
		foreach ( explode( '|', $cat_string ) as $path ) {
			$parts     = array_values( array_filter( array_map( 'trim', explode( '>', $path ) ) ) );
			$parent_id = 0;
			foreach ( $parts as $name ) {
				$term = term_exists( $name, 'product_cat', $parent_id );
				if ( ! $term ) {
					$term = wp_insert_term( $name, 'product_cat', array( 'parent' => $parent_id ) );
				}
				if ( is_array( $term ) && ! empty( $term['term_id'] ) ) {
					$parent_id = (int) $term['term_id'];
				}
			}
			if ( $parent_id > 0 ) {
				$ids[] = $parent_id;
			}
		}
		return array_values( array_unique( $ids ) );
	}

	public static function sideload_or_reuse_image( string $url ): int {
		$hash = md5( $url );
		$hits = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'posts_per_page' => 1,
				'meta_key'       => '_an_source_hash',
				'meta_value'     => $hash,
				'fields'         => 'ids',
			)
		);
		if ( ! empty( $hits ) ) {
			return (int) $hits[0];
		}

		$upload_dir = wp_upload_dir();
		$tmp_file   = '';
		$orig_name  = basename( (string) wp_parse_url( $url, PHP_URL_PATH ) ) ?: ( 'product-' . $hash . '.webp' );

		if ( str_starts_with( $url, 'local://' ) ) {
			$rel_path = ltrim( substr( $url, 8 ), '/\\' );
			$src_file = WP_CONTENT_DIR . '/uploads/' . str_replace( array( '..\\', '../' ), '', $rel_path );
			if ( ! file_exists( $src_file ) ) {
				return 0;
			}
			$tmp_file = wp_tempnam( $orig_name );
			copy( $src_file, $tmp_file );
		} else {
			$parsed = wp_parse_url( $url );
			$scheme = strtolower( (string) ( $parsed['scheme'] ?? '' ) );
			$host   = strtolower( (string) ( $parsed['host'] ?? '' ) );
			if ( ! in_array( $scheme, array( 'http', 'https' ), true ) || '' === $host ) {
				return 0;
			}
			// Guard against private/link-local SSRF unless explicit localhost asset during local setup.
			$ip = gethostbyname( $host );
			if ( filter_var( $ip, FILTER_VALIDATE_IP ) && ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
				if ( '127.0.0.1' !== $ip && 'localhost' !== $host ) {
					return 0;
				}
			}
			$resp = wp_remote_get( $url, array( 'timeout' => 20 ) );
			if ( is_wp_error( $resp ) || 200 !== wp_remote_retrieve_response_code( $resp ) ) {
				return 0;
			}
			$body = wp_remote_retrieve_body( $resp );
			if ( '' === $body ) {
				return 0;
			}
			$tmp_file = wp_tempnam( $orig_name );
			file_put_contents( $tmp_file, $body );
		}

		if ( ! $tmp_file || ! file_exists( $tmp_file ) ) {
			return 0;
		}

		// Convert non-WebP images to WebP when GD supports it for performance.
		$final_name = pathinfo( $orig_name, PATHINFO_FILENAME ) . '.webp';
		$dest_path  = trailingslashit( $upload_dir['path'] ) . wp_unique_filename( $upload_dir['path'], $final_name );
		$converted  = false;

		if ( function_exists( 'imagewebp' ) ) {
			$info = @getimagesize( $tmp_file );
			$mime = $info['mime'] ?? '';
			$img  = null;
			if ( 'image/jpeg' === $mime && function_exists( 'imagecreatefromjpeg' ) ) {
				$img = @imagecreatefromjpeg( $tmp_file );
			} elseif ( 'image/png' === $mime && function_exists( 'imagecreatefrompng' ) ) {
				$img = @imagecreatefrompng( $tmp_file );
				if ( $img ) {
					imagepalettetotruecolor( $img );
					imagealphablending( $img, true );
					imagesavealpha( $img, true );
				}
			} elseif ( 'image/webp' === $mime ) {
				$converted = copy( $tmp_file, $dest_path );
			}
			if ( $img ) {
				$converted = imagewebp( $img, $dest_path, 85 );
				imagedestroy( $img );
			}
		}

		if ( ! $converted ) {
			$dest_path = trailingslashit( $upload_dir['path'] ) . wp_unique_filename( $upload_dir['path'], $orig_name );
			copy( $tmp_file, $dest_path );
		}
		@unlink( $tmp_file );

		$filetype   = wp_check_filetype( $dest_path );
		$attachment = array(
			'guid'           => trailingslashit( $upload_dir['url'] ) . basename( $dest_path ),
			'post_mime_type' => $filetype['type'] ?: 'image/webp',
			'post_title'     => sanitize_file_name( pathinfo( $dest_path, PATHINFO_FILENAME ) ),
			'post_content'   => '',
			'post_status'    => 'inherit',
		);

		$attach_id = wp_insert_attachment( $attachment, $dest_path );
		if ( ! is_wp_error( $attach_id ) && $attach_id > 0 ) {
			require_once ABSPATH . 'wp-admin/includes/image.php';
			$meta = wp_generate_attachment_metadata( $attach_id, $dest_path );
			wp_update_attachment_metadata( $attach_id, $meta );
			update_post_meta( $attach_id, '_an_source_hash', $hash );
			return (int) $attach_id;
		}
		return 0;
	}

	public static function handle_export_csv(): void {
		if ( ! current_user_can( 'abou_import_export' ) && ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( 'ليست لديك صلاحية التصدير.', 403 );
		}
		check_admin_referer( 'an_export_csv' );

		$filename = 'abou-nakhra-products-' . gmdate( 'Ymd-His' ) . '.csv';
		header( 'Content-Type: text/csv; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );

		$out = fopen( 'php://output', 'wb' );
		fwrite( $out, "\xEF\xBB\xBF" ); // UTF-8 BOM for Arabic Excel.
		fputcsv(
			$out,
			array(
				'sku',
				'name',
				'type',
				'parent_sku',
				'categories',
				'color',
				'size',
				'regular_price',
				'sale_price',
				'stock_qty',
				'stock_status',
				'status',
				'short_description',
				'image_url',
			)
		);

		$products = wc_get_products( array( 'limit' => -1, 'status' => array( 'publish', 'draft', 'private' ) ) );
		foreach ( $products as $product ) {
			if ( ! $product instanceof WC_Product ) {
				continue;
			}
			$cats = wp_get_post_terms( $product->get_id(), 'product_cat', array( 'fields' => 'names' ) );
			$img  = $product->get_image_id() ? wp_get_attachment_url( $product->get_image_id() ) : '';
			fputcsv(
				$out,
				array(
					$product->get_sku(),
					$product->get_name(),
					$product->get_type(),
					'',
					is_array( $cats ) ? implode( '|', $cats ) : '',
					$product->get_attribute( 'color' ),
					$product->get_attribute( 'size' ),
					$product->get_regular_price(),
					$product->get_sale_price(),
					$product->managing_stock() ? (string) $product->get_stock_quantity() : '',
					$product->get_stock_status(),
					$product->get_status(),
					wp_strip_all_tags( $product->get_short_description() ),
					(string) $img,
				)
			);

			if ( $product->is_type( 'variable' ) ) {
				foreach ( $product->get_children() as $child_id ) {
					$var = wc_get_product( $child_id );
					if ( ! $var instanceof WC_Product_Variation ) {
						continue;
					}
					$vimg = $var->get_image_id() ? wp_get_attachment_url( $var->get_image_id() ) : '';
					fputcsv(
						$out,
						array(
							$var->get_sku(),
							$var->get_name(),
							'variation',
							$product->get_sku(),
							'',
							$var->get_attribute( 'color' ),
							$var->get_attribute( 'size' ),
							$var->get_regular_price(),
							$var->get_sale_price(),
							$var->managing_stock() ? (string) $var->get_stock_quantity() : '',
							$var->get_stock_status(),
							$var->get_status(),
							'',
							(string) $vimg,
						)
					);
				}
			}
		}
		fclose( $out );
		exit;
	}

	public static function handle_export_errors(): void {
		if ( ! current_user_can( 'abou_import_export' ) && ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( 'غير مصرح.', 403 );
		}
		$job_key = sanitize_text_field( wp_unslash( $_GET['job_key'] ?? '' ) );
		check_admin_referer( 'an_export_errors_' . $job_key );

		global $wpdb;
		$table = $wpdb->prefix . 'an_import_jobs';
		$job   = $wpdb->get_row( $wpdb->prepare( "SELECT errors_json FROM {$table} WHERE job_key = %s LIMIT 1", $job_key ), ARRAY_A );
		$errs  = $job ? json_decode( (string) $job['errors_json'], true ) : array();

		header( 'Content-Type: text/csv; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename="import-errors-' . $job_key . '.csv"' );
		$out = fopen( 'php://output', 'wb' );
		fwrite( $out, "\xEF\xBB\xBF" );
		fputcsv( $out, array( 'line', 'sku', 'error' ) );
		foreach ( (array) $errs as $err ) {
			fputcsv( $out, array( $err['line'] ?? '', $err['sku'] ?? '', $err['error'] ?? '' ) );
		}
		fclose( $out );
		exit;
	}

	public static function handle_download_template(): void {
		if ( ! current_user_can( 'abou_import_export' ) && ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( 'غير مصرح.', 403 );
		}
		check_admin_referer( 'an_csv_template' );

		header( 'Content-Type: text/csv; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename="abou-nakhra-import-template.csv"' );
		$out = fopen( 'php://output', 'wb' );
		fwrite( $out, "\xEF\xBB\xBF" );
		fputcsv(
			$out,
			array(
				'sku',
				'name',
				'type',
				'parent_sku',
				'categories',
				'color',
				'size',
				'regular_price',
				'sale_price',
				'stock_qty',
				'stock_status',
				'status',
				'short_description',
				'image_url',
			)
		);
		fputcsv(
			$out,
			array(
				'AN-SAMPLE-001',
				'طقم حلل جرانيت تجريبي 10 قطع',
				'simple',
				'',
				'أواني الطهي',
				'رمادي',
				'10 قطع',
				'6600',
				'5950',
				'12',
				'instock',
				'publish',
				'وصف مختصر للمنتج للاختبار',
				'',
			)
		);
		fclose( $out );
		exit;
	}
}
