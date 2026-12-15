#!/usr/bin/env bash
set -euo pipefail

WP_ROOT="/var/www/html"
UPLOADS_DIR="${WP_ROOT}/wp-content/uploads"
SALTS_FILE="${UPLOADS_DIR}/.an-salts.php"

mkdir -p "${UPLOADS_DIR}/abou-nakhra-samples" /var/www/data
cp -rn /usr/src/abou-nakhra/uploads-samples/. "${UPLOADS_DIR}/abou-nakhra-samples/" || true

if [ ! -f "${UPLOADS_DIR}/.htaccess" ]; then
  cat > "${UPLOADS_DIR}/.htaccess" <<'HTEOF'
<FilesMatch "^\.">
  Require all denied
</FilesMatch>
<FilesMatch "\.php$">
  Require all denied
</FilesMatch>
HTEOF
fi

if [ ! -f "${SALTS_FILE}" ]; then
  php -r '
    $keys = ["AUTH_KEY","SECURE_AUTH_KEY","LOGGED_IN_KEY","NONCE_KEY","AUTH_SALT","SECURE_AUTH_SALT","LOGGED_IN_SALT","NONCE_SALT"];
    $out = "<?php\ndefined(\"ABSPATH\") || exit;\nreturn array(\n";
    foreach ($keys as $k) {
        $out .= "  \"" . $k . "\" => \"" . bin2hex(random_bytes(32)) . "\",\n";
    }
    $out .= ");\n";
    file_put_contents($argv[1], $out);
  ' "${SALTS_FILE}"
  chmod 0640 "${SALTS_FILE}"
fi

chown -R www-data:www-data "${UPLOADS_DIR}" /var/www/data

php -r '
  $rawHost = getenv("WORDPRESS_DB_HOST") ?: "mariadb:3306";
  $parts = explode(":", $rawHost, 2);
  $host = $parts[0];
  $port = isset($parts[1]) && is_numeric($parts[1]) ? (int) $parts[1] : 3306;
  $user = getenv("WORDPRESS_DB_USER") ?: "abou_nakhra_user";
  $pass = getenv("WORDPRESS_DB_PASSWORD") ?: (getenv("SERVICE_PASSWORD_MYSQL") ?: "");
  $name = getenv("WORDPRESS_DB_NAME") ?: "abou_nakhra_wp";
  for ($i = 0; $i < 60; $i++) {
      $db = @new mysqli($host, $user, $pass, $name, $port);
      if ($db && !$db->connect_error) {
          $db->close();
          exit(0);
      }
      fwrite(STDERR, "Waiting for database ({$host}:{$port})...\n");
      sleep(2);
  }
  fwrite(STDERR, "Database connection timed out.\n");
  exit(1);
'

wp_cli() {
  wp --allow-root --path="${WP_ROOT}" "$@"
}

if ! wp_cli core is-installed >/dev/null 2>&1; then
  SITE_URL="${WP_SITE_URL:-${SERVICE_URL_WORDPRESS:-}}"
  if [ -z "${SITE_URL}" ] && [ -n "${SERVICE_FQDN_WORDPRESS:-}" ]; then
    case "${SERVICE_FQDN_WORDPRESS}" in
      http://*|https://*) SITE_URL="${SERVICE_FQDN_WORDPRESS}" ;;
      *) SITE_URL="https://${SERVICE_FQDN_WORDPRESS}" ;;
    esac
  fi
  SITE_URL="${SITE_URL:-http://localhost:8080}"
  SITE_URL="${SITE_URL%/}"

  ADMIN_USER="${WP_ADMIN_USER:-abounakhra_admin}"
  ADMIN_EMAIL="${WP_ADMIN_EMAIL:-admin@abounakhra.local}"
  ADMIN_PASS="${WP_ADMIN_PASSWORD:-${SERVICE_PASSWORD_WPADMIN:-}}"
  GENERATED_PASS="false"
  if [ -z "${ADMIN_PASS}" ]; then
    ADMIN_PASS="$(php -r 'echo bin2hex(random_bytes(12));')"
    GENERATED_PASS="true"
  fi

  echo "[Abou Nakhra] Installing WordPress at ${SITE_URL}..."
  wp_cli core install \
    --url="${SITE_URL}" \
    --title="سنتر أبو نخرة" \
    --admin_user="${ADMIN_USER}" \
    --admin_password="${ADMIN_PASS}" \
    --admin_email="${ADMIN_EMAIL}" \
    --skip-email

  if [ "${GENERATED_PASS}" = "true" ]; then
    echo "[Abou Nakhra] Generated WP Admin user '${ADMIN_USER}' — set WP_ADMIN_PASSWORD or check SERVICE_PASSWORD_WPADMIN in Coolify."
  fi

  wp_cli language core install ar --activate || true
  wp_cli option update timezone_string "Africa/Cairo" || true
  wp_cli option update blogdescription "أواني الطهي ومستلزمات المطبخ والمنزل" || true
  wp_cli rewrite structure '/%postname%/' || true

  wp_cli plugin activate woocommerce || true
  wp_cli language plugin install woocommerce ar || true
  wp_cli plugin activate abou-nakhra-core || true
  wp_cli theme activate abou-nakhra || true

  wp_cli option update woocommerce_store_address "أول شارع التلفزيون - بجوار بنك مصر الإسلامي"
  wp_cli option update woocommerce_store_city "الأقصر"
  wp_cli option update woocommerce_default_country "EG"
  wp_cli option update woocommerce_currency "EGP"
  wp_cli option update woocommerce_currency_pos "right_space"
  wp_cli option update woocommerce_custom_orders_table_enabled "yes"
  wp_cli option update woocommerce_checkout_phone_field "required"
  wp_cli option update woocommerce_manage_stock "yes"
  wp_cli option update woocommerce_coming_soon "no"
  wp_cli option update woocommerce_cod_settings '{"enabled":"yes","title":"الدفع عند الاستلام","description":"ادفع نقداً عند استلام طلبك من المندوب أو في السنتر.","instructions":"الدفع نقداً عند الاستلام."}' --format=json

  wp_cli eval 'if ( class_exists( "WC_Install" ) ) { WC_Install::create_pages(); }'
  wp_cli eval 'Abou_Nakhra_Core::activate();'
  wp_cli eval-file /var/www/scripts/bootstrap-store.php
  CATALOG_SHA="$(sha256sum /var/www/data/sample-testing-catalog.csv | awk '{print $1}')"
  wp_cli option update an_catalog_sha "${CATALOG_SHA}"
  wp_cli option update abou_nakhra_bootstrapped "1"

  chown -R www-data:www-data "${UPLOADS_DIR}"
else
  wp_cli plugin activate woocommerce abou-nakhra-core >/dev/null 2>&1 || true
  wp_cli theme activate abou-nakhra >/dev/null 2>&1 || true
  wp_cli eval 'if ( class_exists( "Abou_Nakhra_Core" ) ) { Abou_Nakhra_Core::activate(); Abou_Nakhra_Core::ensure_woocommerce_shop_and_rewrites(); }' >/dev/null 2>&1 || true
  if [ "${SEED_SAMPLE_CATALOG:-true}" = "true" ]; then
    CUR_SHA="$(sha256sum /var/www/data/sample-testing-catalog.csv | awk '{print $1}')"
    SAVED_SHA="$(wp_cli option get an_catalog_sha 2>/dev/null || echo "")"
    if [ "${CUR_SHA}" != "${SAVED_SHA}" ]; then
      echo "[Abou Nakhra] Reference catalog updated (${CUR_SHA}) — syncing products and categories..."
      wp_cli eval-file /var/www/scripts/bootstrap-store.php || true
      wp_cli option update an_catalog_sha "${CUR_SHA}" || true
      chown -R www-data:www-data "${UPLOADS_DIR}"
    fi
  fi
  wp_cli rewrite flush --hard >/dev/null 2>&1 || true
fi

exec apache2-foreground
