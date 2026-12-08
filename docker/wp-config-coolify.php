<?php
/**
 * Production / Coolify WordPress Configuration for Abou Nakhra Store.
 * Reads all credentials and runtime domain settings dynamically from environment variables.
 */

$an_env = static function ( string $key, string $default = '' ): string {
	$val = getenv( $key );
	if ( false !== $val && '' !== $val ) {
		return (string) $val;
	}
	return $default;
};

define( 'DB_NAME', $an_env( 'WORDPRESS_DB_NAME', 'abou_nakhra_wp' ) );
define( 'DB_USER', $an_env( 'WORDPRESS_DB_USER', 'abou_nakhra_user' ) );
define( 'DB_PASSWORD', $an_env( 'WORDPRESS_DB_PASSWORD', $an_env( 'SERVICE_PASSWORD_MYSQL' ) ) );
define( 'DB_HOST', $an_env( 'WORDPRESS_DB_HOST', 'mariadb:3306' ) );
define( 'DB_CHARSET', 'utf8mb4' );
define( 'DB_COLLATE', '' );

// Load runtime-generated salts from persistent uploads volume (never committed to Git).
$an_salts_file = __DIR__ . '/wp-content/uploads/.an-salts.php';
$an_salts      = file_exists( $an_salts_file ) ? (array) include $an_salts_file : array();

$an_salt_keys = array(
	'AUTH_KEY',
	'SECURE_AUTH_KEY',
	'LOGGED_IN_KEY',
	'NONCE_KEY',
	'AUTH_SALT',
	'SECURE_AUTH_SALT',
	'LOGGED_IN_SALT',
	'NONCE_SALT',
);
foreach ( $an_salt_keys as $an_key ) {
	$env_val = $an_env( 'WORDPRESS_' . $an_key );
	if ( '' !== $env_val ) {
		define( $an_key, $env_val );
	} elseif ( ! empty( $an_salts[ $an_key ] ) ) {
		define( $an_key, (string) $an_salts[ $an_key ] );
	} else {
		define( $an_key, hash( 'sha256', __FILE__ . $an_key . DB_HOST . DB_NAME ) );
	}
}

$table_prefix = $an_env( 'WORDPRESS_TABLE_PREFIX', 'an_' );

// Support TLS termination behind Coolify Traefik / Cloudflare reverse proxy.
if ( isset( $_SERVER['HTTP_X_FORWARDED_PROTO'] ) && str_contains( strtolower( (string) $_SERVER['HTTP_X_FORWARDED_PROTO'] ), 'https' ) ) {
	$_SERVER['HTTPS'] = 'on';
}
if ( isset( $_SERVER['HTTP_X_FORWARDED_HOST'] ) && '' !== $_SERVER['HTTP_X_FORWARDED_HOST'] ) {
	$forwarded_hosts     = explode( ',', (string) $_SERVER['HTTP_X_FORWARDED_HOST'] );
	$_SERVER['HTTP_HOST'] = trim( $forwarded_hosts[0] );
}

$an_site_url = $an_env( 'WP_SITE_URL' );
if ( '' === $an_site_url && ! empty( $_SERVER['HTTP_HOST'] ) ) {
	$an_scheme   = ( ! empty( $_SERVER['HTTPS'] ) && 'off' !== $_SERVER['HTTPS'] ) ? 'https' : 'http';
	$an_site_url = $an_scheme . '://' . preg_replace( '/[^a-zA-Z0-9.\-:]/', '', (string) $_SERVER['HTTP_HOST'] );
}
if ( '' === $an_site_url ) {
	$an_site_url = $an_env( 'SERVICE_URL_WORDPRESS' );
	if ( '' !== $an_site_url && str_contains( $an_site_url, ',' ) ) {
		$an_site_url = trim( explode( ',', $an_site_url )[0] );
	}
}
if ( '' === $an_site_url && '' !== $an_env( 'SERVICE_FQDN_WORDPRESS' ) ) {
	$an_fqdn     = trim( explode( ',', $an_env( 'SERVICE_FQDN_WORDPRESS' ) )[0] );
	$an_site_url = str_starts_with( $an_fqdn, 'http' ) ? $an_fqdn : 'https://' . $an_fqdn;
}
if ( '' !== $an_site_url ) {
	$an_site_url = rtrim( $an_site_url, '/' );
	define( 'WP_HOME', $an_site_url );
	define( 'WP_SITEURL', $an_site_url );
}

define( 'WP_DEBUG', filter_var( $an_env( 'WORDPRESS_DEBUG', 'false' ), FILTER_VALIDATE_BOOLEAN ) );
define( 'WP_DEBUG_LOG', false );
define( 'WP_DEBUG_DISPLAY', false );
define( 'FS_METHOD', 'direct' );
define( 'WP_MEMORY_LIMIT', '256M' );
define( 'WP_MAX_MEMORY_LIMIT', '512M' );
define( 'DISALLOW_FILE_EDIT', true );

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

require_once ABSPATH . 'wp-settings.php';
