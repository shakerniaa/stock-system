<?php
/**
 * The owner's screen: coverage, open issues, the approval queue, the
 * change log (with undo) and settings.
 *
 * @package SEOAutopilot
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SEOAP_Admin {

	const SLUG = 'seo-autopilot';

	public static function hooks() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_seoap', array( __CLASS__, 'handle' ) );
		add_action( 'wp_ajax_seoap_tick', array( __CLASS__, 'ajax_tick' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	public static function menu() {
		$open  = count( SEOAP_DB::reviews( 'open' ) );
		$badge = $open ? ' <span class="awaiting-mod">' . number_format_i18n( $open ) . '</span>' : '';
		add_menu_page( 'سئوی خودکار', 'سئوی خودکار' . $badge, 'manage_options', self::SLUG, array( __CLASS__, 'render' ), 'dashicons-chart-line', 58 );
	}

	public static function assets( $hook ) {
		if ( 'toplevel_page_' . self::SLUG !== $hook ) {
			return;
		}
		wp_enqueue_style( 'seoap-admin', SEOAP_URL . 'assets/admin.css', array(), SEOAP_VERSION );
		wp_enqueue_script( 'seoap-admin', SEOAP_URL . 'assets/admin.js', array(), SEOAP_VERSION, true );
		wp_localize_script( 'seoap-admin', 'SEOAP', array( 'ajax' => admin_url( 'admin-ajax.php' ), 'nonce' => wp_create_nonce( 'seoap_tick' ) ) );
	}

	private static function url( $tab = 'overview', $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => self::SLUG, 'tab' => $tab ), $args ), admin_url( 'admin.php' ) );
	}

	private static function action_url( $action, $args = array() ) {
		return wp_nonce_url( add_query_arg( array_merge( array( 'action' => 'seoap', 'do' => $action ), $args ), admin_url( 'admin-post.php' ) ), 'seoap_' . $action );
	}

	/* ---- actions ---------------------------------------------------------- */

	public static function handle() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'دسترسی ندارید.' );
		}
		$do = sanitize_key( wp_unslash( $_REQUEST['do'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification
		check_admin_referer( 'seoap_' . $do );

		$id      = (int) ( $_REQUEST['id'] ?? 0 );
		$rule    = sanitize_key( wp_unslash( $_REQUEST['rule'] ?? '' ) );
		$tab     = 'overview';
		$message = '';

		switch ( $do ) {
			case 'approve':
				$message = SEOAP_Fixer::approve( $id ) ? 'انجام شد؛ در بررسی بعدی تأیید می‌شود.' : 'این مورد دیگر باز نیست.';
				$tab     = 'review';
				break;
			case 'dismiss':
				SEOAP_DB::set_review_status( $id, 'dismissed' );
				$message = 'کنار گذاشته شد و دوباره پیشنهاد نمی‌شود.';
				$tab     = 'review';
				break;
			case 'revert':
				$message = SEOAP_Fixer::revert( $id ) ? 'برگردانده شد؛ این تغییر دوباره خودکار انجام نمی‌شود.' : 'قبلاً برگردانده شده.';
				$tab     = 'log';
				break;
			case 'exempt':
				$reason = sanitize_text_field( wp_unslash( $_REQUEST['reason'] ?? '' ) );
				SEOAP_DB::set_exemption( $id, $rule, '' !== $reason ? $reason : 'معاف به تشخیص مدیر' );
				SEOAP_DB::set_result( $id, $rule, 'exempt', '' !== $reason ? $reason : 'معاف به تشخیص مدیر' );
				$message = 'معاف شد.';
				$tab     = 'issues';
				break;
			case 'unexempt':
				SEOAP_DB::remove_exemption( $id, $rule );
				SEOAP_DB::update_page( $id, array( 'dirty' => 1 ) );
				update_option( 'seoap_site_pass_needed', 1, false );
				$message = 'معافیت برداشته شد؛ در بررسی بعدی دوباره سنجیده می‌شود.';
				$tab     = 'issues';
				break;
			case 'settings':
				SEOAP_Settings::save( wp_unslash( $_POST['seoap'] ?? array() ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
				$message = 'تنظیمات ذخیره شد.';
				$tab     = 'settings';
				break;
			case 'aitest':
				list( $ok, $msg, $models ) = SEOAP_AI::test();
				set_transient( 'seoap_ai_test', array( 'ok' => $ok, 'msg' => $msg, 'models' => $models, 'at' => time() ), DAY_IN_SECONDS );
				if ( $ok ) {
					delete_option( 'seoap_ai_blocked' );
				}
				$message = $msg;
				$tab     = 'ai';
				break;
			case 'blogimport':
				$tab  = 'blog';
				$file = $_FILES['package'] ?? null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
				if ( ! $file || UPLOAD_ERR_OK !== (int) $file['error'] || ! preg_match( '/\.zip$/i', (string) $file['name'] ) ) {
					$message = 'یک فایل zip بستهٔ مقاله انتخاب کنید.';
					break;
				}
				list( , $message ) = SEOAP_Blog::import( $file['tmp_name'] );
				break;
			case 'reportsave':
				SEOAP_Settings::save_report( wp_unslash( $_POST['seoap'] ?? array() ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
				$message = 'تنظیمات گزارش ذخیره شد.';
				$tab     = 'report';
				break;
			case 'reporttest':
				$r       = SEOAP_Report::send( false );
				$parts   = array();
				$parts[] = true === $r['email'] ? 'ایمیل به ' . SEOAP_Report::email_to() . ' فرستاده شد' : 'ایمیل: ' . ( $r['email'] ? $r['email'] : 'نشانی ندارد' );
				if ( null !== $r['sms'] ) {
					$parts[] = true === $r['sms'] ? 'پیامک فرستاده شد' : 'پیامک: ' . $r['sms'];
				}
				$message = implode( ' · ', $parts ) . '.';
				$tab     = 'report';
				break;
			case 'gscsync':
				list( , $message ) = SEOAP_Google::sync();
				$tab               = 'google';
				break;
			case 'recheck':
				global $wpdb;
				$wpdb->query( 'UPDATE ' . SEOAP_DB::table( 'pages' ) . ' SET dirty = 1' ); // phpcs:ignore WordPress.DB.PreparedSQL
				update_option( 'seoap_site_pass_needed', 1, false );
				$message = 'همهٔ صفحه‌ها برای بررسی دوباره در صف رفتند.';
				break;
		}

		$back = self::url( $tab, array( 'msg' => rawurlencode( $message ) ) );
		if ( ! empty( $_REQUEST['rule_filter'] ) ) {
			$back = add_query_arg( 'rule', sanitize_key( wp_unslash( $_REQUEST['rule_filter'] ) ), $back );
		}
		wp_safe_redirect( $back );
		exit;
	}

	public static function ajax_tick() {
		check_ajax_referer( 'seoap_tick' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error();
		}
		$result = SEOAP_Scheduler::run( 15 );
		wp_send_json_success( $result + array( 'summary' => self::coverage() ) );
	}

	/* ---- numbers ---------------------------------------------------------- */

	/**
	 * Per rule: pages it applies to and how many of them are pass / fail /
	 * exempt / not applicable / not yet checked. "Not yet checked" is how
	 * the screen proves nothing was skipped.
	 */
	public static function matrix() {
		$pages   = SEOAP_DB::pages();
		$counts  = SEOAP_DB::counts();
		$matrix  = array();
		foreach ( SEOAP_Rules::all() as $id => $rule ) {
			$applies = 0;
			foreach ( $pages as $p ) {
				if ( SEOAP_Rules::applies( $rule, $p['subtype'] ) ) {
					++$applies;
				}
			}
			$c             = $counts[ $id ] ?? array();
			$done          = array_sum( $c );
			$matrix[ $id ] = array(
				'applies'   => $applies,
				'pass'      => $c['pass'] ?? 0,
				'fail'      => $c['fail'] ?? 0,
				'exempt'    => $c['exempt'] ?? 0,
				'na'        => $c['na'] ?? 0,
				'unchecked' => max( 0, $applies - $done ),
			);
		}
		return $matrix;
	}

	public static function coverage() {
		$pages   = SEOAP_DB::pages();
		$window  = time() - HOUR_IN_SECONDS * ( (int) SEOAP_Settings::get( 'recheck_hours' ) + 2 );
		$fresh   = 0;
		foreach ( $pages as $p ) {
			if ( $p['last_checked'] && strtotime( $p['last_checked'] . ' UTC' ) >= $window && ! $p['dirty'] ) {
				++$fresh;
			}
		}
		$fails = array( 'error' => 0, 'warning' => 0, 'notice' => 0 );
		foreach ( SEOAP_DB::failing() as $row ) {
			$rule = SEOAP_Rules::get( $row['rule_id'] );
			if ( $rule ) {
				++$fails[ $rule['severity'] ];
			}
		}
		return array(
			'pages'  => count( $pages ),
			'fresh'  => $fresh,
			'fails'  => $fails,
			'review' => count( SEOAP_DB::reviews( 'open' ) ),
		);
	}

	private static function ago( $timestamp ) {
		return $timestamp ? human_time_diff( (int) $timestamp ) . ' پیش' : 'هنوز نه';
	}

	private static function page_cell( $page ) {
		$path = rawurldecode( (string) wp_parse_url( $page['url'], PHP_URL_PATH ) );
		$edit = SEOAP_Inventory::edit_link( $page );
		$out  = '<strong>' . esc_html( SEOAP_Inventory::label( $page ) ) . '</strong> <span class="seoap-kind">' . esc_html( SEOAP_Inventory::kind_label( $page['subtype'] ) ) . '</span><br>';
		$out .= '<a href="' . esc_url( $page['url'] ) . '" target="_blank" dir="ltr">' . esc_html( $path ) . '</a>';
		if ( $edit ) {
			$out .= ' · <a href="' . esc_url( $edit ) . '">ویرایش</a>';
		}
		return $out;
	}

	/* ---- screens ---------------------------------------------------------- */

	public static function render() {
		$tab  = sanitize_key( wp_unslash( $_GET['tab'] ?? 'overview' ) ); // phpcs:ignore WordPress.Security.NonceVerification
		$tabs = array(
			'overview' => 'نمای کلی',
			'issues'   => 'ایرادها',
			'review'   => 'منتظر تأیید (' . number_format_i18n( count( SEOAP_DB::reviews( 'open' ) ) ) . ')',
			'log'      => 'تغییرات خودکار',
			'google'   => 'گوگل',
			'report'   => 'گزارش هفتگی',
			'blog'     => 'بلاگ',
			'ai'       => 'هوش مصنوعی',
			'settings' => 'تنظیمات',
		);
		echo '<div class="wrap seoap"><h1>سئوی خودکار</h1>';
		if ( ! empty( $_GET['msg'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( sanitize_text_field( wp_unslash( $_GET['msg'] ) ) ) . '</p></div>'; // phpcs:ignore WordPress.Security.NonceVerification
		}
		echo '<nav class="nav-tab-wrapper">';
		foreach ( $tabs as $key => $label ) {
			echo '<a class="nav-tab' . ( $key === $tab ? ' nav-tab-active' : '' ) . '" href="' . esc_url( self::url( $key ) ) . '">' . esc_html( $label ) . '</a>';
		}
		echo '</nav>';
		$method = 'screen_' . ( isset( $tabs[ $tab ] ) ? $tab : 'overview' );
		self::$method();
		echo '</div>';
	}

	private static function screen_overview() {
		$cov    = self::coverage();
		$pct    = $cov['pages'] ? round( 100 * $cov['fresh'] / $cov['pages'] ) : 0;
		$live   = 0;
		foreach ( SEOAP_DB::log_entries( 100000 ) as $e ) {
			$live += $e['reverted'] ? 0 : 1;
		}
		$next = wp_next_scheduled( SEOAP_Scheduler::HOOK );
		?>
		<div class="seoap-cards">
			<div class="seoap-card"><span>پوشش</span><b id="seoap-coverage"><?php echo esc_html( number_format_i18n( $pct ) ); ?>٪</b><small><?php echo esc_html( sprintf( '%s از %s صفحه در %s ساعت گذشته بررسی شده', number_format_i18n( $cov['fresh'] ), number_format_i18n( $cov['pages'] ), number_format_i18n( SEOAP_Settings::get( 'recheck_hours' ) ) ) ); ?></small></div>
			<div class="seoap-card is-error"><span>خطا</span><b><?php echo esc_html( number_format_i18n( $cov['fails']['error'] ) ); ?></b><small>مورد باز</small></div>
			<div class="seoap-card is-warning"><span>هشدار</span><b><?php echo esc_html( number_format_i18n( $cov['fails']['warning'] ) ); ?></b><small>مورد باز</small></div>
			<div class="seoap-card"><span>پیشنهاد</span><b><?php echo esc_html( number_format_i18n( $cov['fails']['notice'] ) ); ?></b><small>مورد باز</small></div>
			<a class="seoap-card is-review" href="<?php echo esc_url( self::url( 'review' ) ); ?>"><span>منتظر تأیید شما</span><b><?php echo esc_html( number_format_i18n( $cov['review'] ) ); ?></b><small>کار حساس</small></a>
			<a class="seoap-card is-ok" href="<?php echo esc_url( self::url( 'log' ) ); ?>"><span>اصلاح خودکار</span><b><?php echo esc_html( number_format_i18n( $live ) ); ?></b><small>قابل برگرداندن</small></a>
			<a class="seoap-card" href="<?php echo esc_url( self::url( 'ai' ) ); ?>"><span>هوش مصنوعی این ماه</span><b dir="ltr">$<?php echo esc_html( number_format( SEOAP_AI::month_spend(), 2 ) ); ?></b><small><?php echo esc_html( sprintf( 'از بودجهٔ %s دلار · %s', number_format_i18n( (float) SEOAP_Settings::get( 'ai_budget' ), 2 ), self::ai_state() ) ); ?></small></a>
		</div>

		<p class="seoap-status">
			افزونهٔ سئو: <b><?php echo esc_html( SEOAP_SEO_Plugin::label() ); ?></b> ·
			قواعد نسخهٔ <?php echo esc_html( number_format_i18n( SEOAP_Rules::version() ) ); ?> ·
			آخرین کار: <?php echo esc_html( self::ago( get_option( 'seoap_last_tick' ) ) ); ?> ·
			آخرین مقایسهٔ کل سایت: <?php echo esc_html( self::ago( get_option( 'seoap_last_site_pass' ) ) ); ?> ·
			نوبت بعد: <?php echo esc_html( $next ? human_time_diff( $next ) . ' دیگر' : 'زمان‌بندی نشده' ); ?><br>
			نسخهٔ <?php echo esc_html( SEOAP_VERSION ); ?> · <?php echo esc_html( SEOAP_Updater::status() ); ?>
		</p>
		<?php if ( ! SEOAP_SEO_Plugin::can_write_meta() ) : ?>
			<div class="notice notice-warning inline"><p>افزونهٔ سئو (Yoast یا Rank Math) پیدا نشد و قالب چاپ توضیحات را خودش برعهده گرفته؛ عنوان و توضیحات فقط گزارش می‌شوند و خودکار اصلاح نمی‌شوند.</p></div>
		<?php endif; ?>
		<p>
			<button type="button" class="button button-primary" id="seoap-run">بررسی الان</button>
			<a class="button" href="<?php echo esc_url( self::action_url( 'recheck' ) ); ?>">بررسی دوبارهٔ همهٔ صفحه‌ها</a>
			<span id="seoap-progress" aria-live="polite"></span>
		</p>

		<h2>همهٔ قواعد روی همهٔ صفحه‌ها</h2>
		<p class="description">هر ردیف یک قاعده است و نشان می‌دهد روی چند صفحه اعمال می‌شود. ستون «بررسی‌نشده» باید صفر باشد؛ یعنی هیچ صفحه‌ای از قلم نیفتاده.</p>
		<table class="widefat striped seoap-matrix">
			<thead><tr><th>قاعده</th><th>اهمیت</th><th>رفع</th><th>صفحه‌ها</th><th>سالم</th><th>ایراد</th><th>معاف</th><th>نامربوط</th><th>بررسی‌نشده</th></tr></thead>
			<tbody>
			<?php
			foreach ( self::matrix() as $id => $m ) :
				$rule = SEOAP_Rules::get( $id );
				?>
				<tr class="<?php echo $m['fail'] ? 'has-fail' : ''; ?>">
					<td><b><?php echo esc_html( $rule['title'] ); ?></b><br><small><?php echo esc_html( $rule['why'] ); ?></small></td>
					<td><span class="seoap-sev is-<?php echo esc_attr( $rule['severity'] ); ?>"><?php echo esc_html( SEOAP_Rules::severity_label( $rule['severity'] ) ); ?></span></td>
					<td><?php echo esc_html( SEOAP_Rules::fix_label( $rule['fix'] ) ); ?></td>
					<td><?php echo esc_html( number_format_i18n( $m['applies'] ) ); ?></td>
					<td><?php echo esc_html( number_format_i18n( $m['pass'] ) ); ?></td>
					<td><?php echo $m['fail'] ? '<a href="' . esc_url( self::url( 'issues', array( 'rule' => $id ) ) ) . '"><b>' . esc_html( number_format_i18n( $m['fail'] ) ) . '</b></a>' : '۰'; ?></td>
					<td><?php echo esc_html( number_format_i18n( $m['exempt'] ) ); ?></td>
					<td><?php echo esc_html( number_format_i18n( $m['na'] ) ); ?></td>
					<td class="<?php echo $m['unchecked'] ? 'is-unchecked' : ''; ?>"><?php echo esc_html( number_format_i18n( $m['unchecked'] ) ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}

	private static function screen_issues() {
		$filter = sanitize_key( wp_unslash( $_GET['rule'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification
		global $wpdb;
		$sql = 'SELECT r.*, p.obj_type, p.obj_id, p.subtype, p.url FROM ' . SEOAP_DB::table( 'results' ) . ' r JOIN ' . SEOAP_DB::table( 'pages' ) . " p ON p.id = r.page_id WHERE r.status IN ('fail','exempt')";
		if ( $filter ) {
			$sql .= $wpdb->prepare( ' AND r.rule_id = %s', $filter );
		}
		$rows = (array) $wpdb->get_results( $sql, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL
		$sev  = array( 'error' => 0, 'warning' => 1, 'notice' => 2 );
		usort(
			$rows,
			function ( $a, $b ) use ( $sev ) {
				$ra = SEOAP_Rules::get( $a['rule_id'] );
				$rb = SEOAP_Rules::get( $b['rule_id'] );
				return array( 'exempt' === $a['status'], $sev[ $ra['severity'] ?? 'notice' ], $a['rule_id'], $a['url'] ) <=> array( 'exempt' === $b['status'], $sev[ $rb['severity'] ?? 'notice' ], $b['rule_id'], $b['url'] );
			}
		);
		?>
		<form method="get" class="seoap-filter">
			<input type="hidden" name="page" value="<?php echo esc_attr( self::SLUG ); ?>"><input type="hidden" name="tab" value="issues">
			<select name="rule" onchange="this.form.submit()">
				<option value="">همهٔ قواعد</option>
				<?php foreach ( SEOAP_Rules::all() as $id => $rule ) : ?>
					<option value="<?php echo esc_attr( $id ); ?>" <?php selected( $filter, $id ); ?>><?php echo esc_html( $rule['title'] ); ?></option>
				<?php endforeach; ?>
			</select>
			<span><?php echo esc_html( number_format_i18n( count( $rows ) ) ); ?> مورد</span>
		</form>
		<table class="widefat striped">
			<thead><tr><th>صفحه</th><th>قاعده</th><th>جزئیات</th><th>رفع</th><th></th></tr></thead>
			<tbody>
			<?php if ( ! $rows ) : ?>
				<tr><td colspan="5">ایرادی نیست.</td></tr>
			<?php endif; ?>
			<?php
			foreach ( $rows as $row ) :
				$rule = SEOAP_Rules::get( $row['rule_id'] );
				if ( ! $rule ) {
					continue;
				}
				$page = array( 'obj_type' => $row['obj_type'], 'obj_id' => $row['obj_id'], 'subtype' => $row['subtype'], 'url' => $row['url'] );
				?>
				<tr class="<?php echo 'exempt' === $row['status'] ? 'is-exempt' : ''; ?>">
					<td><?php echo self::page_cell( $page ); // phpcs:ignore WordPress.Security.EscapeOutput ?></td>
					<td><span class="seoap-sev is-<?php echo esc_attr( $rule['severity'] ); ?>"><?php echo esc_html( SEOAP_Rules::severity_label( $rule['severity'] ) ); ?></span> <?php echo esc_html( $rule['title'] ); ?></td>
					<td class="seoap-detail"><?php echo esc_html( $row['detail'] ); ?><?php if ( ! empty( $rule['how'] ) && 'fail' === $row['status'] ) : ?><br><small class="seoap-how">راه رفع: <?php echo esc_html( $rule['how'] ); ?></small><?php endif; ?></td>
					<td><?php echo esc_html( SEOAP_Rules::fix_label( $rule['fix'] ) ); ?></td>
					<td>
						<?php if ( 'exempt' === $row['status'] ) : ?>
							<span class="seoap-kind">معاف</span>
							<a class="button button-small" href="<?php echo esc_url( self::action_url( 'unexempt', array( 'id' => $row['page_id'], 'rule' => $row['rule_id'], 'rule_filter' => $filter ) ) ); ?>">لغو معافیت</a>
						<?php else : ?>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="seoap-exempt">
								<?php wp_nonce_field( 'seoap_exempt' ); ?>
								<input type="hidden" name="action" value="seoap"><input type="hidden" name="do" value="exempt">
								<input type="hidden" name="id" value="<?php echo esc_attr( $row['page_id'] ); ?>"><input type="hidden" name="rule" value="<?php echo esc_attr( $row['rule_id'] ); ?>">
								<input type="hidden" name="rule_filter" value="<?php echo esc_attr( $filter ); ?>">
								<input type="text" name="reason" placeholder="دلیل (اختیاری)">
								<button class="button button-small">معاف کن</button>
							</form>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}

	private static function screen_review() {
		$items = SEOAP_DB::reviews( 'open' );
		?>
		<p class="description">کارهایی که اثر بزرگ‌تری دارند (noindex، پیش‌نویس کردن صفحه، جایگزینی متنی که خودتان نوشته‌اید، افزودن متن به صفحه) بدون تأیید شما انجام نمی‌شوند. هر تأیید از «تغییرات خودکار» برگرداندنی است.</p>
		<table class="widefat striped">
			<thead><tr><th>صفحه</th><th>پیشنهاد</th><th></th></tr></thead>
			<tbody>
			<?php if ( ! $items ) : ?>
				<tr><td colspan="3">چیزی منتظر تأیید نیست.</td></tr>
			<?php endif; ?>
			<?php
			foreach ( $items as $item ) :
				$page = SEOAP_DB::page( (int) $item['page_id'] );
				if ( ! $page ) {
					continue;
				}
				?>
				<tr>
					<td><?php echo self::page_cell( $page ); // phpcs:ignore WordPress.Security.EscapeOutput ?></td>
					<td class="seoap-detail">
						<?php echo nl2br( esc_html( $item['payload']['summary'] ?? $item['action'] ) ); ?>
						<?php if ( 'ai_body' === $item['action'] && ! empty( $item['payload']['html'] ) ) : ?>
							<details><summary>متن کامل</summary><div class="seoap-preview"><?php echo wp_kses_post( $item['payload']['html'] ); ?></div></details>
						<?php endif; ?>
					</td>
					<td class="seoap-actions">
						<a class="button button-primary" href="<?php echo esc_url( self::action_url( 'approve', array( 'id' => $item['id'] ) ) ); ?>">تأیید</a>
						<a class="button" href="<?php echo esc_url( self::action_url( 'dismiss', array( 'id' => $item['id'] ) ) ); ?>">نه</a>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}

	private static function field_label( $key ) {
		if ( 0 === strpos( $key, '_wp_attachment_image_alt' ) ) {
			return 'متن جایگزین تصویر';
		}
		$labels = array( '_seoap_title' => 'عنوان سئو', '_seoap_desc' => 'توضیحات متا', '_seoap_noindex' => 'noindex', 'post_status' => 'وضعیت انتشار', 'post_content' => 'متن افزوده به صفحه' );
		return $labels[ $key ] ?? $key;
	}

	private static function source_label( $source ) {
		$labels = array( 'approved' => 'با تأیید شما', 'ai' => 'هوش مصنوعی، خودکار', 'auto' => 'خودکار' );
		return $labels[ $source ] ?? $source;
	}

	/** One-line state of the AI service for the overview card. */
	private static function ai_state() {
		if ( ! SEOAP_Settings::get( 'ai_enabled' ) || 'none' === SEOAP_Settings::get( 'ai_provider' ) ) {
			return 'خاموش';
		}
		if ( ! SEOAP_AI::available() ) {
			return 'کلید API ندارد';
		}
		$blocked = get_option( 'seoap_ai_blocked' );
		$labels = array( 'key' => 'کلید API رد شد', 'rate' => 'سقف درخواست یا اعتبار سرویس پر است', 'model' => 'نام مدل را سرویس نشناخت' );
		if ( isset( $labels[ $blocked ] ) && time() - (int) get_option( 'seoap_ai_blocked_at' ) < SEOAP_AI::backoff( $blocked ) ) {
			return $labels[ $blocked ];
		}
		if ( 'budget' === $blocked || SEOAP_AI::budget_left() <= 0 ) {
			return 'بودجه تمام شد';
		}
		return 'فعال';
	}

	private static function screen_ai() {
		$month  = SEOAP_DB::ai_totals( gmdate( 'Y-m-01 00:00:00' ) );
		$all    = SEOAP_DB::ai_totals( '1970-01-01 00:00:00' );
		$creds  = SEOAP_AI::credentials();
		$rows   = SEOAP_DB::ai_rows( 200 );
		$labels = array( 'applied' => 'اعمال شد', 'proposed' => 'به صف تأیید رفت', 'rejected' => 'رد شد (کنترل کیفیت)', 'error' => 'خطا' );
		$jobs   = SEOAP_Writer::jobs();
		$paid   = max( 0, (int) $all['calls'] - (int) $all['errors'] );
		$avg    = $paid ? (float) $all['cost'] / $paid : 0; // Failed requests cost nothing and would drag the average down.
		?>
		<div class="seoap-cards">
			<div class="seoap-card"><span>وضعیت</span><b><?php echo esc_html( self::ai_state() ); ?></b><small><?php echo esc_html( ! empty( $creds['shared'] ) ? 'کلید از تنظیمات قالب/افزونهٔ دیگر' : ( '' !== $creds['api_key'] ? 'کلید خود افزونه' : '' ) ); ?></small></div>
			<div class="seoap-card"><span>هزینهٔ این ماه</span><b dir="ltr">$<?php echo esc_html( number_format( (float) $month['cost'], 3 ) ); ?></b><small><?php echo esc_html( sprintf( '%s درخواست · %s توکن ورودی · %s خروجی', number_format_i18n( (int) $month['calls'] ), number_format_i18n( (int) $month['tin'] ), number_format_i18n( (int) $month['tout'] ) ) ); ?></small></div>
			<div class="seoap-card"><span>میانگین هر درخواست</span><b dir="ltr">$<?php echo esc_html( number_format( $avg, 5 ) ); ?></b><small>از ابتدا، اندازه‌گیری‌شده (بدون درخواست‌های خطادار)</small></div>
			<div class="seoap-card"><span>کار باقی‌مانده</span><b><?php echo esc_html( number_format_i18n( count( $jobs ) ) ); ?></b><small><?php echo esc_html( $avg ? sprintf( 'حدود %s دلار با میانگین فعلی', number_format( $avg * count( $jobs ) * 1.3, 2 ) ) : 'هزینه پس از اولین درخواست برآورد می‌شود' ); ?></small></div>
			<div class="seoap-card"><span>امروز</span><b><?php echo esc_html( number_format_i18n( SEOAP_Writer::writes_today() ) ); ?></b><small><?php echo esc_html( sprintf( 'نوشته از سقف روزانهٔ %s', number_format_i18n( (int) SEOAP_Settings::get( 'ai_daily' ) ) ) ); ?></small></div>
		</div>
		<?php
		$gaps = array_filter( array_map( function ( $g ) { return (int) ( $g['gap'] ?? 0 ); }, (array) get_option( 'seoap_ai_gap', array() ) ) );
		if ( $gaps || time() - (int) get_option( 'seoap_ai_body_fallback' ) < DAY_IN_SECONDS ) :
			?>
			<p class="description">
				<?php foreach ( $gaps as $m => $g ) : ?>
					سرویس برای <span dir="ltr"><?php echo esc_html( $m ); ?></span> سقف درخواست در دقیقه دارد؛ بین درخواست‌ها <?php echo esc_html( number_format_i18n( $g ) ); ?> ثانیه فاصله گذاشته می‌شود (با بالا رفتن سطح حساب خودکار کم می‌شود).<br>
				<?php endforeach; ?>
				<?php if ( time() - (int) get_option( 'seoap_ai_body_fallback' ) < DAY_IN_SECONDS ) : ?>
					حساب فعلاً به مدل متن صفحه دسترسی ندارد؛ متن صفحه هم با مدل عنوان و توضیح نوشته می‌شود.
				<?php endif; ?>
			</p>
		<?php endif; ?>
		<?php
		$test = get_transient( 'seoap_ai_test' );
		?>
		<p><a class="button" href="<?php echo esc_url( self::action_url( 'aitest' ) ); ?>">آزمایش اتصال و نام مدل‌ها</a> <span class="description">رایگان است؛ هیچ متنی نوشته نمی‌شود.</span></p>
		<?php
		if ( $test ) :
			$models = (array) $test['models'];
			$check  = array();
			foreach ( array( 'ai_model' => 'مدل عنوان و توضیح', 'ai_model_body' => 'مدل متن صفحه' ) as $key => $label ) {
				$name    = (string) SEOAP_Settings::get( $key );
				$check[] = $label . ' «' . $name . '»: ' . ( ! $models ? 'نامشخص' : ( in_array( $name, $models, true ) ? 'موجود است ✓' : 'در فهرست سرویس نیست ✗' ) );
			}
			$claude = array_values( array_filter( $models, function ( $m ) {
				return (bool) preg_match( '/claude|haiku|sonnet/i', $m );
			} ) );
			?>
			<div class="notice inline <?php echo $test['ok'] ? 'notice-success' : 'notice-error'; ?>"><p>
				<?php echo esc_html( $test['msg'] . ' (' . self::ago( $test['at'] ) . ')' ); ?><br>
				<?php echo esc_html( implode( ' · ', $check ) ); ?>
				<?php if ( $claude ) : ?><br><small dir="ltr"><?php echo esc_html( implode( ', ', array_slice( $claude, 0, 40 ) ) ); ?></small><?php endif; ?>
			</p></div>
		<?php endif; ?>
		<p class="description">هوش مصنوعی فقط وقتی به کار می‌افتد که اصلاح بدون هوش مصنوعی ممکن نباشد. فقط اطلاعات خود سایت را می‌گیرد؛ هر پاسخی که عدد ناموجود، عبارت ممنوع، طول نادرست یا متن تکراری داشته باشد رد می‌شود. متنی که خودتان نوشته‌اید هرگز بدون تأیید عوض نمی‌شود.</p>
		<table class="widefat striped">
			<thead><tr><th>زمان</th><th>صفحه</th><th>کار</th><th>مدل</th><th>توکن</th><th>هزینه</th><th>نتیجه</th></tr></thead>
			<tbody>
			<?php if ( ! $rows ) : ?>
				<tr><td colspan="7">هنوز درخواستی فرستاده نشده.</td></tr>
			<?php endif; ?>
			<?php
			foreach ( $rows as $r ) :
				$page = SEOAP_DB::page( (int) $r['page_id'] );
				$note = (string) $r['note'];
				$json = json_decode( $note, true );
				if ( is_array( $json ) ) {
					$note = isset( $json['body'] ) ? mb_substr( SEOAP_Parser::clean( wp_strip_all_tags( str_replace( '><', '> <', $json['body'] ) ) ), 0, 160 ) . '…' : implode( ' · ', $json );
				}
				?>
				<tr>
					<td><?php echo esc_html( wp_date( 'Y/m/d H:i', strtotime( $r['created'] . ' UTC' ) ) ); ?></td>
					<td><?php echo $page ? self::page_cell( $page ) : '—'; // phpcs:ignore WordPress.Security.EscapeOutput ?></td>
					<td><?php echo esc_html( 'meta' === $r['kind'] ? 'عنوان/توضیح' : 'متن صفحه' ); ?></td>
					<td dir="ltr"><?php echo esc_html( $r['model'] ); ?></td>
					<td dir="ltr"><?php echo esc_html( $r['tokens_in'] . ' / ' . $r['tokens_out'] ); ?></td>
					<td dir="ltr">$<?php echo esc_html( number_format( (float) $r['cost'], 5 ) ); ?></td>
					<td class="seoap-detail"><b><?php echo esc_html( $labels[ $r['status'] ] ?? $r['status'] ); ?></b><br><small><?php echo esc_html( $note ); ?></small></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}

	/**
	 * A Jalali date in the site's time zone, e.g. «۲۰ آذر ۱۴۰۵». Computed
	 * here, not by wp_date(): date plugins rewrite wp_date() output, and
	 * some of them turn a future date into a Gregorian month name.
	 */
	public static function jdate( $ts, $with_time = false ) {
		list( $gy, $gm, $gd, $hm ) = explode( ' ', gmdate( 'Y n j H:i', (int) $ts + wp_timezone()->getOffset( new DateTime( '@' . (int) $ts ) ) ) );
		list( $jy, $jm, $jd )      = self::g2j( (int) $gy, (int) $gm, (int) $gd );
		$months                    = array( 'فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند' );
		$out                       = $jd . ' ' . $months[ $jm - 1 ] . ' ' . $jy . ( $with_time ? '، ساعت ' . $hm : '' );
		return strtr( $out, array( '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹' ) );
	}

	/** Gregorian → Jalali (the usual 33-year-cycle arithmetic). */
	public static function g2j( $gy, $gm, $gd ) {
		$g_d_m = array( 0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334 );
		$gy2   = $gm > 2 ? $gy + 1 : $gy;
		$days  = 355666 + 365 * $gy + intdiv( $gy2 + 3, 4 ) - intdiv( $gy2 + 99, 100 ) + intdiv( $gy2 + 399, 400 ) + $gd + $g_d_m[ $gm - 1 ];
		$jy    = -1595 + 33 * intdiv( $days, 12053 );
		$days %= 12053;
		$jy   += 4 * intdiv( $days, 1461 );
		$days %= 1461;
		if ( $days > 365 ) {
			$jy  += intdiv( $days - 1, 365 );
			$days = ( $days - 1 ) % 365;
		}
		if ( $days < 186 ) {
			return array( $jy, 1 + intdiv( $days, 31 ), 1 + $days % 31 );
		}
		return array( $jy, 7 + intdiv( $days - 186, 30 ), 1 + ( $days - 186 ) % 30 );
	}

	private static function screen_google() {
		$gsc   = SEOAP_Google::data();
		$pages = SEOAP_DB::pages( "obj_type <> 'site'" );
		$res   = array();
		global $wpdb;
		foreach ( $wpdb->get_results( 'SELECT page_id, rule_id, status, detail FROM ' . SEOAP_DB::table( 'results' ) . " WHERE rule_id IN ('in_google','inlinks')", ARRAY_A ) as $r ) { // phpcs:ignore WordPress.DB.PreparedSQL
			$res[ $r['page_id'] ][ $r['rule_id'] ] = $r;
		}
		$seen = $unseen = $fresh = array();
		foreach ( $pages as $p ) {
			$g = $res[ $p['id'] ]['in_google'] ?? null;
			if ( ! $g ) {
				continue;
			}
			if ( 'pass' === $g['status'] ) {
				$seen[] = $p + array( 'stats' => SEOAP_Google::stats( $p['url'] ) );
			} elseif ( 'fail' === $g['status'] || 'exempt' === $g['status'] ) {
				$unseen[] = $p + array( 'why' => $g['detail'] );
			} elseif ( '' !== (string) $g['detail'] ) {
				$fresh[] = $p + array( 'why' => $g['detail'] );
			}
		}
		usort( $seen, function ( $a, $b ) { return $b['stats'][0] - $a['stats'][0]; } );
		$orphans = count( array_filter( $res, function ( $r ) { return isset( $r['inlinks'] ) && 'fail' === $r['inlinks']['status']; } ) );
		?>
		<p class="seoap-status">
			<?php if ( ! SEOAP_Google::available() ) : ?>
				<b>Site Kit یا ماژول Search Console آن فعال نیست؛</b> بدون آن این بخش داده‌ای ندارد.
			<?php elseif ( $gsc['at'] && ! empty( $gsc['from'] ) ) : ?>
				دادهٔ Search Console از <?php echo esc_html( self::jdate( strtotime( $gsc['from'] . ' 12:00 UTC' ) ) ); ?> تا <?php echo esc_html( self::jdate( strtotime( $gsc['to'] . ' 12:00 UTC' ) ) ); ?> ·
				خوانده‌شده <?php echo esc_html( self::ago( $gsc['at'] ) ); ?> · هر روز خودکار به‌روز می‌شود.
			<?php else : ?>
				هنوز داده‌ای از Search Console خوانده نشده.
			<?php endif; ?>
			<?php if ( '' !== (string) $gsc['error'] ) : ?>
				<br><span class="seoap-sev is-error">آخرین تلاش ناموفق بود</span> <?php echo esc_html( $gsc['error'] ); ?>
			<?php endif; ?>
		</p>
		<p><a class="button" href="<?php echo esc_url( self::action_url( 'gscsync' ) ); ?>">خواندن الان از گوگل</a></p>
		<div class="seoap-cards">
			<div class="seoap-card is-ok"><span>در نتایج گوگل دیده شده</span><b><?php echo esc_html( number_format_i18n( count( $seen ) ) ); ?></b><small>صفحه در ۹۰ روز گذشته</small></div>
			<a class="seoap-card is-warning" href="<?php echo esc_url( self::url( 'issues', array( 'rule' => 'in_google' ) ) ); ?>"><span>دیده نشده</span><b><?php echo esc_html( number_format_i18n( count( $unseen ) ) ); ?></b><small>صفحهٔ قابل ایندکسِ قدیمی‌تر از سه هفته</small></a>
			<div class="seoap-card"><span>تازه</span><b><?php echo esc_html( number_format_i18n( count( $fresh ) ) ); ?></b><small>کمتر از سه هفته؛ هنوز سنجیده نمی‌شود</small></div>
			<a class="seoap-card is-warning" href="<?php echo esc_url( self::url( 'issues', array( 'rule' => 'inlinks' ) ) ); ?>"><span>صفحهٔ یتیم</span><b><?php echo esc_html( number_format_i18n( $orphans ) ); ?></b><small>هیچ صفحه‌ای از متنش به آن لینک نمی‌دهد</small></a>
		</div>
		<p class="description">«دیده شده» یعنی صفحه دست‌کم یک بار در نتایج جستجوی گوگل نمایش داده شده، پس حتماً ایندکس است. «دیده نشده» یا ایندکس نشده یا برای هیچ جستجویی بالا نمی‌آید. برای اطمینان، نشانی را در Search Console «بازرسی» کنید.</p>

		<h2>پربازدیدترین صفحه‌ها در گوگل</h2>
		<?php if ( ! $seen ) : ?>
			<p>هنوز چیزی نیست.</p>
		<?php else : ?>
			<table class="widefat striped"><thead><tr><th>صفحه</th><th>نمایش</th><th>کلیک</th><th>نرخ کلیک</th><th>جایگاه میانگین</th></tr></thead><tbody>
			<?php foreach ( array_slice( $seen, 0, 30 ) as $p ) : ?>
				<tr>
					<td><?php echo self::page_cell( $p ); // phpcs:ignore WordPress.Security.EscapeOutput ?></td>
					<td><?php echo esc_html( number_format_i18n( $p['stats'][0] ) ); ?></td>
					<td><?php echo esc_html( number_format_i18n( $p['stats'][1] ) ); ?></td>
					<td><?php echo esc_html( number_format_i18n( $p['stats'][0] ? 100 * $p['stats'][1] / $p['stats'][0] : 0, 1 ) ); ?>٪</td>
					<td><?php echo esc_html( number_format_i18n( $p['stats'][2], 1 ) ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody></table>
		<?php endif; ?>

		<h2>صفحه‌هایی که در گوگل دیده نشده‌اند</h2>
		<?php if ( ! $unseen ) : ?>
			<p>هیچ.</p>
		<?php else : ?>
			<table class="widefat striped"><thead><tr><th>صفحه</th><th>دلیل‌های احتمالی</th></tr></thead><tbody>
			<?php foreach ( $unseen as $p ) : ?>
				<tr><td><?php echo self::page_cell( $p ); // phpcs:ignore WordPress.Security.EscapeOutput ?></td><td><?php echo esc_html( $p['why'] ); ?></td></tr>
			<?php endforeach; ?>
			</tbody></table>
		<?php endif; ?>
		<?php
	}

	private static function screen_report() {
		$s     = SEOAP_Settings::all();
		$sent  = get_option( SEOAP_Report::SENT );
		$days  = array( 6 => 'شنبه', 0 => 'یکشنبه', 1 => 'دوشنبه', 2 => 'سه‌شنبه', 3 => 'چهارشنبه', 4 => 'پنجشنبه', 5 => 'جمعه' );
		$label = function ( $v ) {
			return true === $v ? 'فرستاده شد' : ( null === $v ? '—' : $v );
		};
		?>
		<p class="seoap-status">
			هر <?php echo esc_html( $days[ (int) $s['report_day'] ] ); ?> از ساعت <?php echo esc_html( SEOAP_Report::n( (int) $s['report_hour'] ) ); ?> (با اولین نوبت کار پس‌زمینه).
			<?php if ( is_array( $sent ) && ! empty( $sent['at'] ) ) : ?>
				· آخرین ارسال (<?php echo esc_html( 'weekly' === ( $sent['kind'] ?? '' ) ? 'هفتگی' : 'آزمایشی' ); ?>): <?php echo esc_html( self::ago( $sent['at'] ) ); ?> — ایمیل: <?php echo esc_html( $label( $sent['result']['email'] ?? null ) ); ?>، پیامک: <?php echo esc_html( $label( $sent['result']['sms'] ?? null ) ); ?>
			<?php endif; ?>
		</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'seoap_reportsave' ); ?>
			<input type="hidden" name="action" value="seoap"><input type="hidden" name="do" value="reportsave">
			<table class="form-table">
				<tr><th>گزارش هفتگی</th><td><label><input type="checkbox" name="seoap[report_enabled]" value="1" <?php checked( $s['report_enabled'] ); ?>> فرستاده شود</label></td></tr>
				<tr><th>زمان</th><td><select name="seoap[report_day]">
					<?php foreach ( $days as $v => $l ) : ?>
						<option value="<?php echo esc_attr( $v ); ?>" <?php selected( (int) $s['report_day'], $v ); ?>><?php echo esc_html( $l ); ?></option>
					<?php endforeach; ?>
				</select> ساعت <input type="number" min="0" max="23" name="seoap[report_hour]" value="<?php echo esc_attr( $s['report_hour'] ); ?>"></td></tr>
				<tr><th>ایمیل</th><td><input class="regular-text" dir="ltr" type="text" name="seoap[report_email]" value="<?php echo esc_attr( $s['report_email'] ); ?>" placeholder="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>"> <span class="description">خالی: ایمیل مدیر سایت. چند نشانی را با , جدا کنید.</span></td></tr>
				<tr><th>پیامک</th><td>
					<label><input type="checkbox" name="seoap[report_sms]" value="1" <?php checked( $s['report_sms'] ); ?>> خلاصهٔ گزارش با پیامک هم فرستاده شود</label><br>
					کد الگو (bodyId): <input type="text" dir="ltr" inputmode="numeric" name="seoap[report_sms_body]" value="<?php echo esc_attr( $s['report_sms_body'] ); ?>" style="width:110px">
					شماره‌ها: <input class="regular-text" dir="ltr" type="text" name="seoap[report_sms_phones]" value="<?php echo esc_attr( $s['report_sms_phones'] ); ?>" placeholder="<?php echo esc_attr( implode( ', ', (array) apply_filters( 'seoap_sms_phones', array() ) ) ); ?>">
					<p class="description">شماره‌ها خالی: همان شماره‌های مدیر در تنظیمات پیامک سایت. اول این الگو را در پنل ملی‌پیامک (ابزار ویژه ← وب‌سرویس خدماتی (الگو)) بسازید و کدش را این‌جا بنویسید:</p>
					<pre style="background:#fff;border:1px solid #dcdcde;padding:8px;max-width:520px;white-space:pre-wrap"><?php echo esc_html( str_replace( '{site}', get_bloginfo( 'name' ), SEOAP_Report::SMS_PATTERN ) ); ?></pre>
				</td></tr>
			</table>
			<p><button class="button button-primary">ذخیره</button>
			<a class="button" href="<?php echo esc_url( self::action_url( 'reporttest' ) ); ?>">فرستادن آزمایشی الان</a>
			<span class="description">ارسال آزمایشی مبنای «ایراد تازه» هفتهٔ بعد را جابه‌جا نمی‌کند.</span></p>
		</form>
		<h2>پیش‌نمایش گزارش این هفته</h2>
		<div style="background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:16px;max-width:700px">
			<?php echo SEOAP_Report::html( SEOAP_Report::collect() ); // phpcs:ignore WordPress.Security.EscapeOutput -- built with esc_* ?>
		</div>
		<?php
	}

	private static function screen_blog() {
		$posts   = SEOAP_Blog::posts();
		$overdue = SEOAP_Settings::get( 'blog_overdue' );
		?>
		<div class="seoap-card">
			<h2>افزودن مقاله</h2>
			<p>بستهٔ مقاله (zip با post.json، article.md و عکس‌ها) را بدهید. مقاله با نامک، توضیح متا، کلیدواژه، تصویر شاخص و دسته‌اش ساخته می‌شود و در تاریخ برنامه‌اش منتشر می‌شود.
			<?php echo 'now' === $overdue ? 'اگر تاریخش گذشته باشد، همان لحظه منتشر می‌شود.' : 'اگر تاریخش گذشته باشد، پیش‌نویس می‌ماند.'; ?>
			دادن دوبارهٔ همان مقاله، همان نوشته را به‌روز می‌کند.</p>
			<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="seoap"><input type="hidden" name="do" value="blogimport">
				<?php wp_nonce_field( 'seoap_blogimport' ); ?>
				<input type="file" name="package" accept=".zip" required> <button class="button button-primary">افزودن</button>
			</form>
		</div>
		<h2>مقاله‌های واردشده</h2>
		<?php if ( ! $posts ) : ?>
			<p>هنوز مقاله‌ای وارد نشده.</p>
		<?php else : ?>
			<table class="widefat striped"><thead><tr><th>مقاله</th><th>شناسه</th><th>وضعیت</th><th>لینک‌های منتظر</th></tr></thead><tbody>
			<?php
			foreach ( $posts as $p ) :
				$pending = (array) get_post_meta( $p->ID, SEOAP_Blog::PENDING_META, true );
				$pending = array_filter( $pending );
				$state   = array(
					'publish' => 'منتشرشده، ' . self::jdate( get_post_timestamp( $p ) ),
					'future'  => 'زمان‌بندی‌شده: ' . self::jdate( get_post_timestamp( $p ), true ),
					'draft'   => 'پیش‌نویس',
					'pending' => 'منتظر بازبینی',
				);
				?>
				<tr>
					<td><a href="<?php echo esc_url( get_edit_post_link( $p->ID ) ); ?>"><?php echo esc_html( get_the_title( $p ) ); ?></a> · <a href="<?php echo esc_url( get_permalink( $p ) ); ?>" target="_blank"><?php echo 'publish' === $p->post_status ? 'دیدن' : 'پیش‌نمایش'; ?></a></td>
					<td dir="ltr"><?php echo esc_html( get_post_meta( $p->ID, SEOAP_Blog::ID_META, true ) ); ?></td>
					<td><?php echo esc_html( $state[ $p->post_status ] ?? $p->post_status ); ?></td>
					<td><?php echo $pending ? esc_html( implode( '، ', $pending ) ) . ' <span class="description">(با انتشارشان وصل می‌شوند)</span>' : '—'; ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody></table>
		<?php endif; ?>
		<?php
	}

	private static function screen_log() {
		$entries = SEOAP_DB::log_entries( 500 );
		?>
		<p class="description">هر تغییری که افزونه در سایت داده، با مقدار قبلی. «برگرداندن» مقدار قبلی را برمی‌گرداند و آن تغییر دیگر خودکار تکرار نمی‌شود.</p>
		<table class="widefat striped">
			<thead><tr><th>زمان</th><th>کجا</th><th>چه چیزی</th><th>قبل</th><th>بعد</th><th></th></tr></thead>
			<tbody>
			<?php if ( ! $entries ) : ?>
				<tr><td colspan="6">هنوز تغییری داده نشده.</td></tr>
			<?php endif; ?>
			<?php
			foreach ( $entries as $e ) :
				$page = $e['page_id'] ? SEOAP_DB::page( (int) $e['page_id'] ) : null;
				$old  = maybe_unserialize( $e['old_value'] );
				$new  = maybe_unserialize( $e['new_value'] );
				if ( 'post_content' === $e['meta_key'] ) {
					$old = '';
					$new = mb_substr( SEOAP_Parser::clean( wp_strip_all_tags( str_replace( '><', '> <', (string) $new ) ) ), 0, 200 ) . '…';
				}
				?>
				<tr class="<?php echo $e['reverted'] ? 'is-reverted' : ''; ?>">
					<td><?php echo esc_html( wp_date( 'Y/m/d H:i', strtotime( $e['created'] . ' UTC' ) ) ); ?><br><small><?php echo esc_html( self::source_label( $e['source'] ) ); ?></small></td>
					<td>
						<?php
						if ( $page ) {
							echo self::page_cell( $page ); // phpcs:ignore WordPress.Security.EscapeOutput
						} else {
							echo esc_html( get_the_title( (int) $e['obj_id'] ) );
						}
						?>
					</td>
					<td><?php echo esc_html( self::field_label( $e['meta_key'] ) ); ?></td>
					<td class="seoap-detail"><?php echo esc_html( '' === (string) $old ? '—' : $old ); ?></td>
					<td class="seoap-detail"><?php echo esc_html( $new ); ?></td>
					<td>
						<?php if ( $e['reverted'] ) : ?>
							<span class="seoap-kind">برگردانده شد</span>
						<?php else : ?>
							<a class="button button-small" href="<?php echo esc_url( self::action_url( 'revert', array( 'id' => $e['id'] ) ) ); ?>">برگرداندن</a>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}

	private static function screen_settings() {
		$s = SEOAP_Settings::all();
		$checkbox = function ( $key, $label ) use ( $s ) {
			echo '<label><input type="checkbox" name="seoap[' . esc_attr( $key ) . ']" value="1" ' . checked( ! empty( $s[ $key ] ), true, false ) . '> ' . esc_html( $label ) . '</label><br>';
		};
		$text = function ( $key, $label ) use ( $s ) {
			echo '<tr><th>' . esc_html( $label ) . '</th><td><input class="large-text" type="text" name="seoap[' . esc_attr( $key ) . ']" value="' . esc_attr( $s[ $key ] ) . '"></td></tr>';
		};
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'seoap_settings' ); ?>
			<input type="hidden" name="action" value="seoap"><input type="hidden" name="do" value="settings">
			<h2>اصلاح خودکار</h2>
			<p>
				<?php
				$checkbox( 'auto_meta', 'نوشتن عنوان و توضیحات برای صفحه‌هایی که ندارند یا تکراری است (مقداری که خودتان نوشته‌اید هرگز عوض نمی‌شود)' );
				$checkbox( 'auto_alt', 'متن جایگزین تصویرهای بی‌alt از روی نام محصول یا نوشته' );
				$checkbox( 'compat_breadcrumb', 'حذف BreadcrumbList دومِ ووکامرس وقتی افزونهٔ سئو خودش آن را چاپ می‌کند' );
				$checkbox( 'auto_update', 'نسخه‌های تازه از مرکز (' . ( '' !== SEOAP_Updater::hub() ? SEOAP_Updater::hub() : 'خاموش' ) . ') خودکار نصب شوند؛ اگر به‌روزرسانی سایت را خراب کند، وردپرس آن را برمی‌گرداند' );
				$checkbox( 'related_articles', 'نمایش «راهنما و مقاله‌های مرتبط» روی دسته، برند و محصول: مقاله‌هایی که در متنشان به آن صفحه لینک داده‌اند' );
				?>
			</p>
			<h2>هوش مصنوعی</h2>
			<?php $creds = SEOAP_AI::credentials(); ?>
			<p><?php $checkbox( 'ai_enabled', 'نوشتن عنوان، توضیح و متن صفحه‌های کم‌محتوا با هوش مصنوعی' ); ?></p>
			<table class="form-table">
				<tr><th>سرویس</th><td><select name="seoap[ai_provider]">
					<?php foreach ( array( 'avalai' => 'AvalAI (avalai.ir)', 'openai' => 'OpenAI', 'anthropic' => 'Anthropic', 'custom' => 'سازگار با OpenAI (نشانی دلخواه)', 'none' => 'هیچ‌کدام' ) as $val => $label ) : ?>
						<option value="<?php echo esc_attr( $val ); ?>" <?php selected( $s['ai_provider'], $val ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select></td></tr>
				<tr><th>کلید API</th><td>
					<input class="regular-text" type="password" name="seoap[ai_key]" value="" autocomplete="new-password" placeholder="<?php echo esc_attr( '' !== $s['ai_key'] ? 'ذخیره شده — برای تغییر، کلید تازه بنویسید' : ( ! empty( $creds['shared'] ) ? 'از کلید قالب استفاده می‌شود' : '' ) ); ?>">
					<?php if ( '' !== $s['ai_key'] ) : ?><label><input type="checkbox" name="seoap[ai_key_clear]" value="1"> پاک کردن کلید</label><?php endif; ?>
				</td></tr>
				<tr><th>نشانی API (فقط «سازگار با OpenAI»)</th><td><input class="regular-text" dir="ltr" type="url" name="seoap[ai_base_url]" value="<?php echo esc_attr( $s['ai_base_url'] ); ?>" placeholder="https://…/v1"></td></tr>
				<tr><th>مدل عنوان و توضیح</th><td><input class="regular-text" dir="ltr" type="text" name="seoap[ai_model]" value="<?php echo esc_attr( $s['ai_model'] ); ?>"> <span class="description">ارزان و سریع (Haiku)</span></td></tr>
				<tr><th>مدل متن صفحه</th><td><input class="regular-text" dir="ltr" type="text" name="seoap[ai_model_body]" value="<?php echo esc_attr( $s['ai_model_body'] ); ?>"> <span class="description">دقیق‌تر (Sonnet)</span></td></tr>
				<tr><th>بودجهٔ ماهانه</th><td><input type="number" min="0" step="0.5" name="seoap[ai_budget]" value="<?php echo esc_attr( $s['ai_budget'] ); ?>"> دلار — با تمام شدنش درخواست‌ها تا ماه بعد متوقف می‌شوند</td></tr>
				<tr><th>سقف روزانه</th><td><input type="number" min="0" name="seoap[ai_daily]" value="<?php echo esc_attr( $s['ai_daily'] ); ?>"> نوشته در روز — انتشار انبوه و یک‌باره از نظر گوگل نشانهٔ محتوای انبوه است</td></tr>
				<tr><th>متن صفحه‌های کم‌محتوا</th><td><select name="seoap[ai_body_mode]">
					<?php foreach ( array( 'empty' => 'محصولِ بی‌متن خودکار؛ بقیه با تأیید شما', 'review' => 'همه با تأیید شما', 'auto' => 'همه خودکار' ) as $val => $label ) : ?>
						<option value="<?php echo esc_attr( $val ); ?>" <?php selected( $s['ai_body_mode'], $val ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select> <span class="description">متن همیشه بعد از متن فعلی اضافه می‌شود و برگرداندنی است.</span></td></tr>
				<tr><th>مقاله‌ای که تاریخش گذشته</th><td><select name="seoap[blog_overdue]">
					<?php foreach ( array( 'now' => 'همان لحظهٔ افزودن منتشر شود', 'draft' => 'پیش‌نویس بماند' ) as $val => $label ) : ?>
						<option value="<?php echo esc_attr( $val ); ?>" <?php selected( $s['blog_overdue'], $val ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select></td></tr>
				<tr><th>معرفی سایت برای هوش مصنوعی</th><td><textarea class="large-text" rows="2" name="seoap[ai_brief]" placeholder="<?php echo esc_attr( SEOAP_Writer::site_brief() ); ?>"><?php echo esc_textarea( $s['ai_brief'] ); ?></textarea><p class="description">یکی دو جمله: سایت چه می‌فروشد یا درباره چیست، و چه ادعایی نباید بشود.</p></td></tr>
			</table>
			<h2>الگوی عنوان و توضیحات آرشیوها</h2>
			<p class="description">جای‌نگهدارها: {name} نام، {site} نام سایت، {count} تعداد، {examples} چند نمونه از موارد، {tax} نوع (برچسب، برند…)، {parent} والد. متن داخل [ ] فقط وقتی نمایش داده می‌شود که موارد بیشتر از نمونه‌های نام‌برده باشد.</p>
			<table class="form-table">
				<?php
				$text( 'tpl_shop_term_title', 'عنوان دسته/برند/برچسب محصول' );
				$text( 'tpl_shop_term_desc', 'توضیحات دسته/برند/برچسب محصول' );
				$text( 'tpl_blog_term_title', 'عنوان دسته/برچسب مقاله' );
				$text( 'tpl_blog_term_desc', 'توضیحات دسته/برچسب مقاله' );
				$text( 'tpl_other_term_title', 'عنوان سایر آرشیوها' );
				$text( 'tpl_other_term_desc', 'توضیحات سایر آرشیوها' );
				?>
			</table>
			<h2>آستانه‌ها</h2>
			<table class="form-table">
				<tr><th>بررسی دوبارهٔ هر صفحه</th><td><input type="number" min="1" name="seoap[recheck_hours]" value="<?php echo esc_attr( $s['recheck_hours'] ); ?>"> ساعت</td></tr>
				<tr><th>پاسخ کُند</th><td>بیش از <input type="number" min="1" name="seoap[slow_seconds]" value="<?php echo esc_attr( $s['slow_seconds'] ); ?>"> ثانیه</td></tr>
				<tr><th>زمان هر نوبت کار</th><td><input type="number" min="5" name="seoap[batch_seconds]" value="<?php echo esc_attr( $s['batch_seconds'] ); ?>"> ثانیه</td></tr>
				<tr><th>کمینهٔ کلمه</th><td>
					<?php foreach ( $s['thin_words'] as $type => $words ) : ?>
						<?php echo esc_html( SEOAP_Inventory::kind_label( 'post:' . $type ) ); ?>
						<input type="number" min="0" name="seoap[thin_words][<?php echo esc_attr( $type ); ?>]" value="<?php echo esc_attr( $words ); ?>">&nbsp;
					<?php endforeach; ?>
				</td></tr>
			</table>
			<?php submit_button( 'ذخیره' ); ?>
		</form>
		<h2>اجرای منظم روی هاست</h2>
		<p>بررسی‌ها هر ۵ دقیقه با WP-Cron اجرا می‌شوند، ولی WP-Cron فقط وقتی کسی سایت را باز کند راه می‌افتد. برای اجرای مطمئن، در cPanel ← Cron Jobs این دستور را هر ۵ دقیقه بگذارید:</p>
		<code dir="ltr">wget -q -O - <?php echo esc_html( site_url( '/wp-cron.php?doing_wp_cron' ) ); ?> &gt;/dev/null 2&gt;&amp;1</code>
		<?php
	}
}
