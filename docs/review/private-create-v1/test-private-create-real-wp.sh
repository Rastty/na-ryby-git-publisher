#!/usr/bin/env bash
# PR-only ephemeral synthetic WordPress/Yoast test; never a production route.
set -euo pipefail
test "${GITHUB_ACTIONS:-}" = true
test "${GITHUB_EVENT_NAME:-}" = pull_request
test "${RUNNER_OS:-}" = Linux
test -n "${RUNNER_TEMP:-}" && test -d "$RUNNER_TEMP"
here="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd -P)"
php -l "$here/../../../native-shared-writer-lock.php"
php -l "$here/test-shared-lock-myisam.php"
tmp="$(mktemp -d "$RUNNER_TEMP/nry-private-create-synthetic.XXXXXXXX")"
server_pid=''
db_container=''
cleanup() { if [[ -n "$server_pid" ]]; then kill "$server_pid" 2>/dev/null || true; wait "$server_pid" 2>/dev/null || true; fi; if [[ "$db_container" =~ ^[a-f0-9]{64}$ ]]; then docker rm -f -v "$db_container" >/dev/null 2>&1 || true; fi; rm -rf -- "$tmp"; }
trap cleanup EXIT
cd "$tmp"
# Public upstream archives, exact independently fetched bytes; no live article requests.
curl --fail --silent --show-error --proto '=https' --max-time 100 --max-redirs 0 https://wordpress.org/wordpress-6.8.13.tar.gz -o wp.tar.gz
curl --fail --silent --show-error --proto '=https' --max-time 100 --max-redirs 0 https://downloads.wordpress.org/plugin/wordpress-seo.26.3.zip -o yoast.zip
printf '%s\n' 'dd7b450e6310c77003686927fac2d782f71dadf7ba94cda6b776a8d5c7fe1113  wp.tar.gz' '3b9705cd2e5bf487332cb09de2500f481145529b4ae4ba2a2880298554acc0c3  yoast.zip' | sha256sum -c -
tar -xzf wp.tar.gz
unzip -q yoast.zip -d wordpress/wp-content/plugins
test -f wordpress/wp-load.php
test -f wordpress/wp-content/plugins/wordpress-seo/wp-seo.php
php -r 'if (!extension_loaded("mysqli")) exit(1); echo "PHP ".PHP_VERSION." (runner only)\n";'
# Exact official MariaDB 10.11.18 amd64 image on the ephemeral PR runner only.
# https://hub.docker.com/layers/library/mariadb/10.11.18/images/sha256-161be354206906ea8584929bde5ac59cdce0770fbfd5dd76131429f7dd80aab5
# No production secrets, host bind only 127.0.0.1, disposable volume/user scoped to test DB.
sudo systemctl stop mysql.service
export NRY_REVIEW_DB_PASSWORD="$(openssl rand -hex 24)"
export MARIADB_PASSWORD="$NRY_REVIEW_DB_PASSWORD"
db_container="$(docker run -d --rm -p 127.0.0.1:3306:3306   -e MARIADB_RANDOM_ROOT_PASSWORD=1 -e MARIADB_DATABASE=nry_private_create_review   -e MARIADB_USER=nry_review -e MARIADB_PASSWORD   docker.io/library/mariadb@sha256:161be354206906ea8584929bde5ac59cdce0770fbfd5dd76131429f7dd80aab5)"
unset MARIADB_PASSWORD
[[ "$db_container" =~ ^[a-f0-9]{64}$ ]]
version=''
for attempt in $(seq 1 60); do
  if version="$(MYSQL_PWD="$NRY_REVIEW_DB_PASSWORD" mysql --protocol=tcp -h127.0.0.1 -unry_review -D nry_private_create_review --connect-timeout=2 -N -e 'SELECT VERSION()' 2>/dev/null)"; then break; fi
  sleep 1
done
[[ "$version" == 10.11.18-MariaDB* ]]
printf 'Synthetic MariaDB %s (isolated; version checked)\n' "$version"
mkdir -p wordpress/wp-content/mu-plugins
cat > wordpress/wp-content/mu-plugins/nry-review-only-no-http.php <<'PHP'
<?php
// Only loaded in isolated fixture. Block ALL WP HTTP sends and email.
add_filter('pre_http_request', static function(){ return new WP_Error('synthetic_http_denied','Offline review fixture'); }, PHP_INT_MAX);
add_filter('pre_wp_mail', '__return_true', PHP_INT_MAX);
PHP
cat > wordpress/wp-config.php <<'PHP'
<?php
if ((PHP_SAPI !== 'cli' && (PHP_SAPI !== 'cli-server' || ($_SERVER['REMOTE_ADDR']??'') !== '127.0.0.1' || ($_SERVER['HTTP_HOST']??'') !== '127.0.0.1:9999')) || getenv('GITHUB_ACTIONS') !== 'true' || getenv('GITHUB_EVENT_NAME') !== 'pull_request' || !getenv('NRY_REVIEW_DB_PASSWORD')) exit(91);
define('DB_NAME','nry_private_create_review');
define('DB_USER','nry_review');
define('DB_PASSWORD',getenv('NRY_REVIEW_DB_PASSWORD'));
define('DB_HOST','127.0.0.1');
define('DB_CHARSET','utf8mb4');
define('DB_COLLATE','');
define('WP_HOME','https://na-ryby.eu'); // literal identity required by contract; never send HTTP
define('WP_SITEURL','http://127.0.0.1:9999'); // loopback synthetic fixture only
define('WP_HTTP_BLOCK_EXTERNAL',true);
define('DISABLE_WP_CRON',true);
define('WP_AUTO_UPDATE_CORE',false);
define('AUTOMATIC_UPDATER_DISABLED',true);
define('WP_ENVIRONMENT_TYPE','local');
define('WP_DEBUG',false);
$table_prefix='nry_review_';
if (!defined('ABSPATH')) define('ABSPATH',__DIR__.'/');
require_once ABSPATH.'wp-settings.php';
PHP
# PHP cannot use network stream/curl or send mail in these CLI fixtures (mysqli remains local).
flags=(-d allow_url_fopen=0 -d disable_functions=curl_exec,curl_multi_exec,fsockopen,pfsockopen,stream_socket_client,socket_connect,mail)
export NRY_REVIEW_WP_ROOT="$tmp/wordpress"
php "${flags[@]}" "$here/test-private-create-real-wp.php" install
php "${flags[@]}" "$here/test-private-create-real-wp.php" test

# Exercise actual WordPress native Application Password authentication and JSON HTTP body
# solely on loopback with synthetic credentials/content and fixture-only manifest.
export NRY_REVIEW_TRANSPORT_FIXTURE="$tmp/private-transport.json"
export NRY_REVIEW_PLUGIN_SOURCE="$here/private-create-v1.php"
php "${flags[@]}" "$here/test-private-create-real-wp-transport.php" prepare
cp "$here/test-private-create-real-wp-transport-mu.php" wordpress/wp-content/mu-plugins/nry-review-only-transport.php
cat > "$tmp/router.php" <<'PHP'
<?php
if (PHP_SAPI !== 'cli-server' || ($_SERVER['REMOTE_ADDR']??'') !== '127.0.0.1' || ($_SERVER['HTTP_HOST']??'') !== '127.0.0.1:9999') { http_response_code(403); exit; }
require __DIR__.'/wordpress/index.php';
PHP
php "${flags[@]}" -S 127.0.0.1:9999 -t "$tmp/wordpress" "$tmp/router.php" > "$tmp/transport-server.log" 2>&1 &
server_pid=$!
# Only loopback HTTP; Python never follows redirects and never logs credentials/body.
python3 "$here/test-private-create-real-wp-transport.py"
kill "$server_pid"
wait "$server_pid" || true
server_pid=''
php "${flags[@]}" "$here/test-private-create-real-wp-transport.php" verify

# Dedicated disposable MyISAM claim fixture, not content promotion or live parity.
php "${flags[@]}" "$here/test-shared-lock-myisam.php" experiment

# Separate isolated *experimental* transactional promotion/rollback; server stopped.
# No live endpoint, no production contract change; failure means keep CAS HOLD.
php "${flags[@]}" "$here/test-private-create-real-wp-cas.php" experiment

# Final isolated production-engine draft-only experiment (never production tables).
php "${flags[@]}" "$here/test-private-create-real-wp.php" myisam
