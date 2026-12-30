#!/bin/bash
# Installs the plugin in a new WordPress with WooCommerce and checks it against a real Micaforge.
# Needs Docker, Node and Chromium on Linux, and MICAFORGE_URL, SITE_ID, INGEST_KEY and API_KEY of a
# site for example.test. Uses the host network and the ports 18710 to 18712.
set -eu
cd "$(dirname "$0")/.."
: "${MICAFORGE_URL:?}" "${SITE_ID:?}" "${INGEST_KEY:?}" "${API_KEY:?}"
WP_VERSION=${WP_VERSION:-7.2}
export PORT=18710
DB=mf-wp-db; WEB=mf-wp
cleanup() { docker rm -fv $DB $WEB >/dev/null 2>&1 || true; docker volume rm mf-wp-html >/dev/null 2>&1 || true; }
wp() { docker run --rm --network host --user 33:33 --volumes-from $WEB -e HOME=/tmp -e WORDPRESS_DB_HOST=127.0.0.1:18711 -e WORDPRESS_DB_USER=root -e WORDPRESS_DB_PASSWORD=wp -e WORDPRESS_DB_NAME=wp wordpress:cli php -d memory_limit=1G /usr/local/bin/wp "$@"; }
# KEEP=1 leaves the shop running, and the next run uses it again.
[ -n "${KEEP:-}" ] || trap cleanup EXIT
if [ -z "${KEEP:-}" ] || [ -z "$(wp post list --post_type=product --format=ids 2>/dev/null)" ]; then
cleanup
docker run -d --name $DB --network host -e MARIADB_ROOT_PASSWORD=wp -e MARIADB_DATABASE=wp mariadb:11 --port=18711 --bind-address=127.0.0.1 >/dev/null
docker run -d --name $WEB --network host -v mf-wp-html:/var/www/html -v "$PWD/micaforge:/var/www/html/wp-content/plugins/micaforge:ro" \
  -e WORDPRESS_DB_HOST=127.0.0.1:18711 -e WORDPRESS_DB_USER=root -e WORDPRESS_DB_PASSWORD=wp -e WORDPRESS_DB_NAME=wp -e WORDPRESS_DEBUG=1 \
  -e WORDPRESS_CONFIG_EXTRA="define('WP_DEBUG_LOG', true); define('WP_DEBUG_DISPLAY', false); define('DISABLE_WP_CRON', true); define('WP_HTTP_BLOCK_EXTERNAL', true); define('WP_ACCESSIBLE_HOSTS', '*.wordpress.org,127.0.0.1');" \
  "wordpress:$WP_VERSION-apache" sh -c "sed -i 's/Listen 80/Listen 127.0.0.1:$PORT/' /etc/apache2/ports.conf; exec docker-entrypoint.sh apache2-foreground" >/dev/null
for _ in $(seq 1 60); do docker exec $DB mariadb-admin -h 127.0.0.1 -P 18711 -pwp ping >/dev/null 2>&1 && docker exec $WEB test -f wp-config.php && break; sleep 1; done
wp core install --url="http://www.example.test:$PORT" --title=Test --admin_user=admin --admin_password=admin --admin_email=admin@example.test --skip-email --quiet
wp rewrite structure '/%postname%/' --quiet
wp plugin install woocommerce plugin-check --activate --quiet
wp eval '$p=new WC_Product_Simple();$p->set_name("Mug");$p->set_regular_price("12.50");$p->set_virtual(true);$p->save(); WC_Install::create_pages(); update_option("woocommerce_cod_settings",array("enabled"=>"yes","title"=>"Cash")); update_option("woocommerce_coming_soon","no");' 2>/dev/null
fi
wp option delete micaforge --quiet 2>/dev/null || true
wp plugin activate micaforge --quiet
wp plugin check micaforge --format=table || [ -n "${ALLOW_CHECK:-}" ]
PRODUCT=$(wp post list --post_type=product --format=ids 2>/dev/null) node tests/browser.mjs
docker exec $WEB sh -c 'cat wp-content/debug.log 2>/dev/null' | grep -i micaforge && { echo "PHP messages from the plugin" >&2; exit 1; } || true
echo "WordPress $WP_VERSION: passed"
