<?php
/**
 * One release, every site: the hub (stock-system.ir by default) serves the
 * version of this plugin installed on it; every other site that runs the
 * plugin sees it in Dashboard → Updates and, by default, installs it on its
 * own (WordPress's automatic plugin updates, which roll back an update that
 * breaks the site). The rule book travels with the plugin, so a new rule or
 * a changed threshold reaches every site with the next release.
 *
 * Releasing = installing the new zip on the hub, as before.
 *
 * Hub routes (public, read-only):
 *   GET /wp-json/seoap/v1/release  → { version, requires, requires_php, rules_version, package }
 *   GET /wp-json/seoap/v1/package  → the plugin as a zip
 *
 * Another hub: define( 'SEOAP_HUB', 'https://example.com' ) in wp-config.php.
 * No updates at all: define( 'SEOAP_HUB', '' ).
 *
 * The hub is our own server, not GitHub: hosts in Iran often can't reach GitHub.
 *
 * @package SEOAutopilot
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SEOAP_Updater {

	const DEFAULT_HUB = 'https://stock-system.ir';
	const CACHE       = 'seoap_release';

	public static function hooks() {
		if ( self::is_hub() ) {
			add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
			return;
		}
		if ( '' === self::hub() ) {
			return;
		}
		add_filter( 'pre_set_site_transient_update_plugins', array( __CLASS__, 'offer' ) );
		add_filter( 'plugins_api', array( __CLASS__, 'info' ), 10, 3 );
		add_filter( 'auto_update_plugin', array( __CLASS__, 'auto' ), 10, 2 );
		add_action( 'upgrader_process_complete', array( __CLASS__, 'forget' ), 10, 0 );
	}

	public static function hub() {
		return untrailingslashit( defined( 'SEOAP_HUB' ) ? (string) SEOAP_HUB : self::DEFAULT_HUB );
	}

	public static function is_hub() {
		$hub = self::hub();
		return '' !== $hub && strtolower( (string) wp_parse_url( $hub, PHP_URL_HOST ) ) === strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	}

	/* ---- hub ------------------------------------------------------------- */

	public static function routes() {
		register_rest_route(
			'seoap/v1',
			'/release',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => function () {
					return array(
						'version'       => SEOAP_VERSION,
						'requires'      => '6.2',
						'requires_php'  => '7.4',
						'rules_version' => SEOAP_Rules::version(),
						'package'       => rest_url( 'seoap/v1/package' ) . '?v=' . rawurlencode( SEOAP_VERSION ),
					);
				},
			)
		);
		register_rest_route(
			'seoap/v1',
			'/package',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => array( __CLASS__, 'serve_package' ),
			)
		);
	}

	/** The zip of the plugin as installed here, built once per version. */
	public static function package_path() {
		$dir  = trailingslashit( wp_upload_dir()['basedir'] ) . 'seoap-release';
		$file = $dir . '/seo-autopilot-' . SEOAP_VERSION . '.zip';
		if ( file_exists( $file ) ) {
			return $file;
		}
		wp_mkdir_p( $dir );
		foreach ( (array) glob( $dir . '/seo-autopilot-*.zip' ) as $old ) {
			wp_delete_file( $old );
		}
		if ( ! file_exists( $dir . '/index.html' ) ) {
			file_put_contents( $dir . '/index.html', '' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
		$src   = untrailingslashit( SEOAP_DIR );
		$files = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $src, FilesystemIterator::SKIP_DOTS ) );
		$tmp   = $file . '.tmp';
		if ( class_exists( 'ZipArchive' ) ) {
			$zip = new ZipArchive();
			if ( true !== $zip->open( $tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE ) ) {
				return '';
			}
			foreach ( $files as $f ) {
				$rel = substr( $f->getPathname(), strlen( $src ) + 1 );
				if ( self::skip( $rel ) ) {
					continue;
				}
				$zip->addFile( $f->getPathname(), 'seo-autopilot/' . str_replace( '\\', '/', $rel ) );
			}
			$zip->close();
		} else {
			require_once ABSPATH . 'wp-admin/includes/class-pclzip.php';
			$list = array();
			foreach ( $files as $f ) {
				if ( ! self::skip( substr( $f->getPathname(), strlen( $src ) + 1 ) ) ) {
					$list[] = $f->getPathname();
				}
			}
			$zip = new PclZip( $tmp );
			if ( ! $zip->create( $list, PCLZIP_OPT_REMOVE_PATH, dirname( $src ), PCLZIP_OPT_ADD_PATH, '' ) ) {
				return '';
			}
		}
		rename( $tmp, $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		return $file;
	}

	private static function skip( $rel ) {
		return (bool) preg_match( '~(^|/)(\.git|\.DS_Store|node_modules)(/|$)~', $rel );
	}

	public static function serve_package() {
		$file = self::package_path();
		if ( ! $file ) {
			return new WP_Error( 'seoap_zip', 'zip could not be built', array( 'status' => 500 ) );
		}
		nocache_headers();
		header( 'Content-Type: application/zip' );
		header( 'Content-Disposition: attachment; filename="seo-autopilot.zip"' );
		header( 'Content-Length: ' . filesize( $file ) );
		readfile( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}

	/* ---- every other site ------------------------------------------------ */

	/** The hub's release, cached for 12 hours (an error for one). */
	public static function release( $fresh = false ) {
		$cached = get_site_transient( self::CACHE );
		if ( ! $fresh && is_array( $cached ) ) {
			return $cached;
		}
		$response = wp_remote_get( self::hub() . '/wp-json/seoap/v1/release', array( 'timeout' => 10 ) );
		$data     = is_wp_error( $response ) ? null : json_decode( (string) wp_remote_retrieve_body( $response ), true );
		$release  = is_array( $data ) && ! empty( $data['version'] ) && ! empty( $data['package'] )
			? $data + array( 'checked' => time() )
			: array( 'error' => is_wp_error( $response ) ? $response->get_error_message() : 'HTTP ' . wp_remote_retrieve_response_code( $response ), 'checked' => time() );
		set_site_transient( self::CACHE, $release, empty( $release['error'] ) ? 12 * HOUR_IN_SECONDS : HOUR_IN_SECONDS );
		return $release;
	}

	public static function forget() {
		delete_site_transient( self::CACHE );
	}

	public static function offer( $transient ) {
		if ( ! is_object( $transient ) ) {
			return $transient;
		}
		$release = self::release();
		$file    = plugin_basename( SEOAP_FILE );
		$item    = (object) array(
			'id'           => self::hub() . '/seo-autopilot',
			'slug'         => 'seo-autopilot',
			'plugin'       => $file,
			'new_version'  => $release['version'] ?? SEOAP_VERSION,
			'url'          => self::hub(),
			'package'      => $release['package'] ?? '',
			'requires'     => $release['requires'] ?? '',
			'requires_php' => $release['requires_php'] ?? '',
		);
		if ( ! empty( $release['version'] ) && version_compare( $release['version'], SEOAP_VERSION, '>' ) ) {
			$transient->response[ $file ] = $item;
		} else {
			$transient->no_update[ $file ] = $item; // Lets the auto-update toggle show.
		}
		return $transient;
	}

	public static function info( $result, $action, $args ) {
		if ( 'plugin_information' !== $action || 'seo-autopilot' !== ( $args->slug ?? '' ) ) {
			return $result;
		}
		$release = self::release();
		return (object) array(
			'name'          => 'سئوی خودکار (SEO Autopilot)',
			'slug'          => 'seo-autopilot',
			'version'       => $release['version'] ?? SEOAP_VERSION,
			'requires'      => $release['requires'] ?? '',
			'requires_php'  => $release['requires_php'] ?? '',
			'download_link' => $release['package'] ?? '',
			'homepage'      => self::hub(),
			'sections'      => array( 'description' => 'نسخه از ' . esc_html( self::hub() ) . ' می‌آید؛ قواعد نسخهٔ ' . (int) ( $release['rules_version'] ?? 0 ) . '.' ),
		);
	}

	/** Our updates install themselves unless the owner turned that off. */
	public static function auto( $update, $item ) {
		if ( isset( $item->plugin ) && plugin_basename( SEOAP_FILE ) === $item->plugin && SEOAP_Settings::get( 'auto_update' ) ) {
			return true;
		}
		return $update;
	}

	/** One line for the overview. */
	public static function status() {
		if ( '' === self::hub() ) {
			return 'به‌روزرسانی مرکزی خاموش است';
		}
		if ( self::is_hub() ) {
			return 'این سایت مرکز نسخه‌هاست؛ سایت‌های دیگر نسخهٔ ' . SEOAP_VERSION . ' را از این‌جا می‌گیرند';
		}
		$r = self::release();
		if ( ! empty( $r['error'] ) ) {
			return 'مرکز نسخه‌ها (' . self::hub() . ') در دسترس نبود: ' . $r['error'];
		}
		return version_compare( $r['version'], SEOAP_VERSION, '>' ) ? 'نسخهٔ ' . $r['version'] . ' آماده است (پیشخوان ← به‌روزرسانی‌ها)' : 'به‌روز (مرکز: ' . self::hub() . ')';
	}
}
