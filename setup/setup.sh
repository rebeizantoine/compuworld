#!/bin/sh
# Installs WordPress and WooCommerce, turns on the theme, then imports the catalogue.
# Safe to run again: it carries on from where it stopped.
set -e

WP="${WP:-php -d memory_limit=1G /usr/local/bin/wp}"
URL="${URL:-http://localhost:8088}"

tries=0
until $WP core version >/dev/null 2>&1 && $WP config path >/dev/null 2>&1; do
	tries=$((tries + 1))
	[ "$tries" -gt 60 ] && echo "WordPress did not start in time. Run setup again." && exit 1
	sleep 2
done

if ! $WP core is-installed 2>/dev/null; then
	echo "Installing WordPress. Write down the admin password shown below:"
	$WP core install --url="$URL" --title=CompuWorld --admin_user=admin --admin_email=admin@example.test --skip-email
fi

# Theme first: WooCommerce's welcome redirect swallows the first command after it is turned on.
$WP theme activate compuworld
$WP plugin is-installed woocommerce || $WP plugin install woocommerce --version=11.4.2
$WP plugin is-active woocommerce || $WP plugin activate woocommerce
$WP option update woocommerce_onboarding_profile '{"skipped":true}' --format=json
$WP transient delete _wc_activation_redirect || true
$WP plugin is-active compuworld-importer || $WP plugin activate compuworld-importer

# 500 images unless told otherwise: "setup.bat all" fetches every image.
if [ "$1" = "all" ]; then MAX=0; else MAX="${1:-500}"; fi
$WP compuworld import --max-images="$MAX"

echo
echo "Done. Open $URL"
