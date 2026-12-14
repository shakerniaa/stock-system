<?php
/**
 * Live chat with the shop — the «صحبت با کارشناس» step of the assistant.
 *
 * The customer leaves a mobile number (so the conversation survives them
 * closing the tab) and writes; the owner answers from «گفتگوهای آنلاین»
 * in the dashboard, which works on a phone browser too. The customer's
 * chat window picks the answer up within seconds.
 *
 * Notifications (each needs its SMS pattern on the «سرویس پیامک» page):
 *  - owner: SMS on a new conversation, and again when a customer writes
 *    after the owner has been away for a while;
 *  - customer: SMS «پاسخ داده شد» when the owner answers and the customer
 *    has already left the site.
 * The dashboard menu shows the unread count; the inbox page beeps.
 *
 * One private post (ss_chat) per conversation, messages in post meta.
 *
 * @package StockSystem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const STOCKSYSTEM_CHAT_CPT = 'ss_chat';

function stocksystem_chat_register_type() {
	register_post_type(
		STOCKSYSTEM_CHAT_CPT,
		array(
			'label'           => __( 'گفتگوها', 'stocksystem' ),
			'public'          => false,
			'show_ui'         => false,
			'rewrite'         => false,
			'query_var'       => false,
			'supports'        => array( 'title' ),
			'capability_type' => 'post',
		)
	);
}
add_action( 'init', 'stocksystem_chat_register_type' );

/* -------------------------------------------------------------------------
 * Settings (on the «سرویس پیامک» page, next to the other messages)
 * ---------------------------------------------------------------------- */

function stocksystem_chat_admin_fields( $pages ) {
	if ( ! isset( $pages['sms'] ) ) {
		return $pages;
	}
	$pages['sms']['sections'][] = array(
		'title'  => __( 'چت آنلاین و دستیار خرید', 'stocksystem' ),
		'help'   => __( 'ساعت پاسخگویی فقط برای نمایش به مشتری است؛ بیرون از این ساعت، چت به مشتری می‌گوید پیامش را بگذارد تا اول وقت جواب بدهید.', 'stocksystem' ),
		'fields' => array(
			'chat_on'    => array(
				'type'    => 'checkbox',
				'label'   => __( 'امکان «صحبت با کارشناس» در دستیار خرید', 'stocksystem' ),
				'default' => 1,
			),
			'chat_from'  => array(
				'type'    => 'text',
				'label'   => __( 'شروع ساعت پاسخگویی', 'stocksystem' ),
				'default' => '9',
			),
			'chat_to'    => array(
				'type'    => 'text',
				'label'   => __( 'پایان ساعت پاسخگویی', 'stocksystem' ),
				'default' => '21',
			),
			'chat_fri'   => array(
				'type'    => 'checkbox',
				'label'   => __( 'جمعه‌ها هم پاسخ می‌دهم', 'stocksystem' ),
				'default' => 0,
			),
		),
	);
	return $pages;
}
add_filter( 'stocksystem_admin_pages', 'stocksystem_chat_admin_fields', 25 );

function stocksystem_chat_enabled() {
	$on = stocksystem_opt( 'sms', 'chat_on' );
	return null === $on || '' === $on || ! empty( $on );
}

/** Online / within hours / away — what the customer sees in the header. */
function stocksystem_chat_status() {
	$now   = current_datetime();
	$hour  = (int) $now->format( 'G' ) + (int) $now->format( 'i' ) / 60;
	$from  = (float) stocksystem_to_latin_digits( (string) ( stocksystem_opt( 'sms', 'chat_from' ) ?: '9' ) );
	$to    = (float) stocksystem_to_latin_digits( (string) ( stocksystem_opt( 'sms', 'chat_to' ) ?: '21' ) );
	$fri   = ! empty( stocksystem_opt( 'sms', 'chat_fri' ) );
	$hours = ( $fri || '5' !== $now->format( 'w' ) ) && $hour >= $from && $hour < $to;
	// The inbox page pings while it is open: the owner is literally there.
	$online = ( time() - (int) get_option( 'stocksystem_chat_admin_seen', 0 ) ) < 120;

	if ( $online ) {
		$text = __( 'آنلاین — همین الان جواب می‌دهیم', 'stocksystem' );
	} elseif ( $hours ) {
		$text = __( 'معمولاً در چند دقیقه جواب می‌دهیم', 'stocksystem' );
	} else {
		$text = sprintf(
			/* translators: %s: opening hour */
			__( 'الان خارج از ساعت کاری هستیم؛ پیام بگذارید، از ساعت %s جواب می‌دهیم', 'stocksystem' ),
			stocksystem_to_persian_digits( (int) $from )
		);
	}

	return array(
		'enabled' => stocksystem_chat_enabled(),
		'online'  => $online,
		'hours'   => $hours,
		'text'    => $text,
	);
}

/* -------------------------------------------------------------------------
 * Storage
 * ---------------------------------------------------------------------- */

function stocksystem_chat_messages( $chat_id ) {
	$messages = get_post_meta( $chat_id, '_ss_chat_msgs', true );
	return is_array( $messages ) ? $messages : array();
}

/**
 * Adds a message. $from: c = customer, a = shop, s = context note.
 * Returns the new message.
 */
function stocksystem_chat_add( $chat_id, $from, $text ) {
	$messages   = stocksystem_chat_messages( $chat_id );
	$message    = array(
		'id' => count( $messages ) + 1,
		'f'  => $from,
		't'  => $text,
		'at' => time(),
	);
	$messages[] = $message;
	update_post_meta( $chat_id, '_ss_chat_msgs', $messages );
	update_post_meta( $chat_id, '_ss_chat_last', time() );

	if ( 'c' === $from ) {
		update_post_meta( $chat_id, '_ss_chat_unread', (int) get_post_meta( $chat_id, '_ss_chat_unread', true ) + 1 );
		update_post_meta( $chat_id, '_ss_chat_open', 1 );
	}
	stocksystem_chat_count_unread( true );
	return $message;
}

/** Conversations with unread customer messages (cached for the menu). */
function stocksystem_chat_count_unread( $refresh = false ) {
	$count = get_option( 'stocksystem_chat_unread' );
	if ( $refresh || false === $count ) {
		$count = count(
			get_posts(
				array(
					'post_type'      => STOCKSYSTEM_CHAT_CPT,
					'post_status'    => 'private',
					'fields'         => 'ids',
					'posts_per_page' => 99,
					'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
						array(
							'key'     => '_ss_chat_unread',
							'value'   => 0,
							'compare' => '>',
							'type'    => 'NUMERIC',
						),
					),
				)
			)
		);
		update_option( 'stocksystem_chat_unread', $count, false );
	}
	return (int) $count;
}

/** The conversation a customer token belongs to, or 0. */
function stocksystem_chat_by_token( $token ) {
	$token = preg_replace( '/[^A-Za-z0-9]/', '', (string) $token );
	if ( strlen( $token ) < 24 ) {
		return 0;
	}
	$ids = get_posts(
		array(
			'post_type'      => STOCKSYSTEM_CHAT_CPT,
			'post_status'    => 'private',
			'fields'         => 'ids',
			'posts_per_page' => 1,
			'meta_key'       => '_ss_chat_token', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'     => hash( 'sha256', $token ), // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	return $ids ? (int) $ids[0] : 0;
}

/** Messages as sent to either side. */
function stocksystem_chat_public( array $messages, $after = 0, $with_notes = false ) {
	$out = array();
	foreach ( $messages as $m ) {
		if ( $m['id'] <= $after || ( 's' === $m['f'] && ! $with_notes ) ) {
			continue;
		}
		$out[] = array(
			'id'   => (int) $m['id'],
			'from' => $m['f'],
			'text' => $m['t'],
			'time' => stocksystem_to_persian_digits( wp_date( 'H:i', $m['at'] ) ),
		);
	}
	return $out;
}

/** Simple per-IP / per-chat flood limits. */
function stocksystem_chat_limited( $bucket, $max, $window ) {
	$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$key = 'ss_chat_rl_' . md5( $bucket . '|' . $ip );
	$hit = (int) get_transient( $key );
	if ( $hit >= $max ) {
		return true;
	}
	set_transient( $key, $hit + 1, $window );
	return false;
}

/* -------------------------------------------------------------------------
 * Customer side (REST)
 * ---------------------------------------------------------------------- */

function stocksystem_chat_routes() {
	$public = array(
		'permission_callback' => '__return_true',
	);
	register_rest_route( 'stocksystem/v1', '/chat/start', $public + array( 'methods' => 'POST', 'callback' => 'stocksystem_chat_rest_start' ) );
	register_rest_route( 'stocksystem/v1', '/chat/send', $public + array( 'methods' => 'POST', 'callback' => 'stocksystem_chat_rest_send' ) );
	register_rest_route( 'stocksystem/v1', '/chat/poll', $public + array( 'methods' => 'GET', 'callback' => 'stocksystem_chat_rest_poll' ) );
}
add_action( 'rest_api_init', 'stocksystem_chat_routes' );

function stocksystem_chat_clean_text( $text ) {
	$text = trim( mb_substr( sanitize_textarea_field( (string) $text ), 0, 1000 ) );
	return preg_replace( "/\n{3,}/", "\n\n", $text );
}

function stocksystem_chat_rest_start( WP_REST_Request $request ) {
	if ( ! stocksystem_chat_enabled() ) {
		return new WP_Error( 'off', __( 'چت آنلاین فعلاً خاموش است.', 'stocksystem' ), array( 'status' => 403 ) );
	}
	if ( '' !== (string) $request->get_param( 'website' ) ) { // Honeypot.
		return new WP_Error( 'spam', 'spam', array( 'status' => 400 ) );
	}
	$phone   = stocksystem_normalize_phone( sanitize_text_field( (string) $request->get_param( 'phone' ) ) );
	$name    = trim( mb_substr( sanitize_text_field( (string) $request->get_param( 'name' ) ), 0, 40 ) );
	$text    = stocksystem_chat_clean_text( $request->get_param( 'text' ) );
	$context = trim( mb_substr( sanitize_textarea_field( (string) $request->get_param( 'context' ) ), 0, 600 ) );
	$page    = esc_url_raw( (string) $request->get_param( 'page' ) );

	if ( ! stocksystem_is_valid_phone( $phone ) ) {
		return new WP_Error( 'phone', __( 'شمارهٔ موبایل درست نیست؛ مثل ۰۹۱۲۳۴۵۶۷۸۹ بنویسید.', 'stocksystem' ), array( 'status' => 400 ) );
	}
	if ( '' === $text ) {
		return new WP_Error( 'empty', __( 'پیامتان را بنویسید.', 'stocksystem' ), array( 'status' => 400 ) );
	}
	if ( stocksystem_chat_limited( 'start', 6, HOUR_IN_SECONDS ) ) {
		return new WP_Error( 'busy', __( 'تعداد پیام‌ها زیاد شد؛ کمی بعد دوباره امتحان کنید یا تماس بگیرید.', 'stocksystem' ), array( 'status' => 429 ) );
	}

	$token   = wp_generate_password( 32, false, false );
	$chat_id = wp_insert_post(
		array(
			'post_type'   => STOCKSYSTEM_CHAT_CPT,
			'post_status' => 'private',
			'post_title'  => ( '' !== $name ? $name . ' — ' : '' ) . $phone,
		)
	);
	if ( ! $chat_id || is_wp_error( $chat_id ) ) {
		return new WP_Error( 'fail', __( 'پیام ثبت نشد؛ دوباره امتحان کنید.', 'stocksystem' ), array( 'status' => 500 ) );
	}
	update_post_meta( $chat_id, '_ss_chat_token', hash( 'sha256', $token ) );
	update_post_meta( $chat_id, '_ss_chat_phone', $phone );
	update_post_meta( $chat_id, '_ss_chat_name', $name );
	update_post_meta( $chat_id, '_ss_chat_page', $page );
	update_post_meta( $chat_id, '_ss_chat_seen', time() );
	if ( '' !== $context ) {
		stocksystem_chat_add( $chat_id, 's', $context );
	}
	stocksystem_chat_add( $chat_id, 'c', $text );
	stocksystem_chat_notify_owner( $chat_id, true );

	return rest_ensure_response(
		array(
			'token'    => $token,
			'messages' => stocksystem_chat_public( stocksystem_chat_messages( $chat_id ) ),
		)
	);
}

function stocksystem_chat_rest_send( WP_REST_Request $request ) {
	$chat_id = stocksystem_chat_by_token( $request->get_header( 'x-ss-chat' ) );
	$text    = stocksystem_chat_clean_text( $request->get_param( 'text' ) );
	if ( ! $chat_id ) {
		return new WP_Error( 'gone', __( 'این گفتگو پیدا نشد؛ دوباره شروع کنید.', 'stocksystem' ), array( 'status' => 404 ) );
	}
	if ( '' === $text ) {
		return new WP_Error( 'empty', __( 'پیامتان را بنویسید.', 'stocksystem' ), array( 'status' => 400 ) );
	}
	if ( stocksystem_chat_limited( 'send' . $chat_id, 40, HOUR_IN_SECONDS ) ) {
		return new WP_Error( 'busy', __( 'تعداد پیام‌ها زیاد شد؛ کمی صبر کنید.', 'stocksystem' ), array( 'status' => 429 ) );
	}
	$after = (int) $request->get_param( 'after' );
	stocksystem_chat_add( $chat_id, 'c', $text );
	update_post_meta( $chat_id, '_ss_chat_seen', time() );
	stocksystem_chat_notify_owner( $chat_id, false );

	return rest_ensure_response( array( 'messages' => stocksystem_chat_public( stocksystem_chat_messages( $chat_id ), $after ) ) );
}

function stocksystem_chat_rest_poll( WP_REST_Request $request ) {
	$chat_id = stocksystem_chat_by_token( $request->get_header( 'x-ss-chat' ) );
	if ( ! $chat_id ) {
		return new WP_Error( 'gone', 'gone', array( 'status' => 404 ) );
	}
	// «Still here» — at most every 30 s, so a reply only goes by SMS when
	// the customer has really left.
	if ( time() - (int) get_post_meta( $chat_id, '_ss_chat_seen', true ) > 30 && $request->get_param( 'open' ) ) {
		update_post_meta( $chat_id, '_ss_chat_seen', time() );
	}
	$response = rest_ensure_response(
		array(
			'messages' => stocksystem_chat_public( stocksystem_chat_messages( $chat_id ), (int) $request->get_param( 'after' ) ),
			'online'   => ( time() - (int) get_option( 'stocksystem_chat_admin_seen', 0 ) ) < 120,
		)
	);
	$response->header( 'Cache-Control', 'no-store' );
	return $response;
}

/* -------------------------------------------------------------------------
 * Notifications
 * ---------------------------------------------------------------------- */

/**
 * Owner: SMS for a new conversation, or when the customer writes again
 * after 15 quiet minutes and the inbox isn't open. Email on new ones too.
 */
function stocksystem_chat_notify_owner( $chat_id, $is_new ) {
	$inbox_open = ( time() - (int) get_option( 'stocksystem_chat_admin_seen', 0 ) ) < 60;
	$last_sms   = (int) get_post_meta( $chat_id, '_ss_chat_owner_sms', true );
	$name       = (string) get_post_meta( $chat_id, '_ss_chat_name', true );
	$phone      = (string) get_post_meta( $chat_id, '_ss_chat_phone', true );

	if ( $is_new ) {
		$messages = stocksystem_chat_messages( $chat_id );
		$last     = end( $messages );
		wp_mail(
			stocksystem_notify_email( 'chat' ),
			sprintf( /* translators: %s: customer */ __( 'پیام جدید در چت سایت: %s', 'stocksystem' ), get_the_title( $chat_id ) ),
			( $last ? $last['t'] : '' ) . "\n\n" . admin_url( 'admin.php?page=stocksystem-chat&chat=' . $chat_id )
		);
	}

	if ( $inbox_open || ( ! $is_new && time() - $last_sms < 15 * MINUTE_IN_SECONDS ) ) {
		return;
	}
	if ( function_exists( 'stocksystem_sms_send_direct' ) ) {
		foreach ( stocksystem_sms_admin_phones() as $to ) {
			stocksystem_sms_send_direct( 'admin_chat', $to, array( '' !== $name ? $name : __( 'مشتری', 'stocksystem' ), $phone ) );
		}
		update_post_meta( $chat_id, '_ss_chat_owner_sms', time() );
	}
}

/** Customer: «پاسخ داده شد» by SMS if they've left (once per 30 min). */
function stocksystem_chat_notify_customer( $chat_id ) {
	$seen = (int) get_post_meta( $chat_id, '_ss_chat_seen', true );
	$sent = (int) get_post_meta( $chat_id, '_ss_chat_reply_sms', true );
	if ( time() - $seen < 90 || time() - $sent < 30 * MINUTE_IN_SECONDS || ! function_exists( 'stocksystem_sms_send_direct' ) ) {
		return false;
	}
	$name = (string) get_post_meta( $chat_id, '_ss_chat_name', true );
	$ok   = stocksystem_sms_send_direct( 'chat_reply', (string) get_post_meta( $chat_id, '_ss_chat_phone', true ), array( '' !== $name ? $name : __( 'مشتری', 'stocksystem' ) ) );
	if ( $ok ) {
		update_post_meta( $chat_id, '_ss_chat_reply_sms', time() );
	}
	return $ok;
}

/* -------------------------------------------------------------------------
 * Owner side: «گفتگوهای آنلاین»
 * ---------------------------------------------------------------------- */

function stocksystem_chat_admin_menu() {
	$unread = stocksystem_chat_count_unread();
	add_menu_page(
		__( 'گفتگوهای آنلاین', 'stocksystem' ),
		__( 'گفتگوها', 'stocksystem' ) . ( $unread ? ' <span class="awaiting-mod count-' . $unread . '"><span class="pending-count">' . esc_html( stocksystem_to_persian_digits( $unread ) ) . '</span></span>' : '' ),
		'manage_woocommerce',
		'stocksystem-chat',
		'stocksystem_chat_admin_page',
		'dashicons-format-chat',
		4
	);
}
add_action( 'admin_menu', 'stocksystem_chat_admin_menu' );

/** Admin bar bubble, so a new message is seen from any screen. */
function stocksystem_chat_admin_bar( $bar ) {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}
	$unread = stocksystem_chat_count_unread();
	if ( ! $unread ) {
		return;
	}
	$bar->add_node(
		array(
			'id'    => 'ss-chat',
			'title' => '💬 ' . esc_html( stocksystem_to_persian_digits( $unread ) ) . ' ' . esc_html__( 'پیام چت', 'stocksystem' ),
			'href'  => admin_url( 'admin.php?page=stocksystem-chat' ),
		)
	);
}
add_action( 'admin_bar_menu', 'stocksystem_chat_admin_bar', 80 );

/** AJAX for the inbox: list + one thread + reply + close, all in one call. */
function stocksystem_chat_ajax() {
	check_ajax_referer( 'ss_chat_admin' );
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_send_json_error( null, 403 );
	}
	update_option( 'stocksystem_chat_admin_seen', time(), false );

	$chat_id = isset( $_POST['chat'] ) ? absint( $_POST['chat'] ) : 0;
	$chat    = $chat_id ? get_post( $chat_id ) : null;
	$chat_id = $chat && STOCKSYSTEM_CHAT_CPT === $chat->post_type ? $chat_id : 0;
	$notice  = '';

	if ( $chat_id && ! empty( $_POST['reply'] ) ) {
		$text = stocksystem_chat_clean_text( wp_unslash( $_POST['reply'] ) );
		if ( '' !== $text ) {
			stocksystem_chat_add( $chat_id, 'a', $text );
			if ( stocksystem_chat_notify_customer( $chat_id ) ) {
				$notice = __( 'مشتری از سایت رفته بود؛ پیامک «پاسخ داده شد» برایش رفت.', 'stocksystem' );
			}
		}
	}
	if ( $chat_id && ! empty( $_POST['close'] ) ) {
		update_post_meta( $chat_id, '_ss_chat_open', 0 );
	}
	if ( $chat_id ) {
		update_post_meta( $chat_id, '_ss_chat_unread', 0 );
		stocksystem_chat_count_unread( true );
	}

	$list = array();
	foreach ( get_posts(
		array(
			'post_type'      => STOCKSYSTEM_CHAT_CPT,
			'post_status'    => 'private',
			'posts_per_page' => 40,
			'meta_key'       => '_ss_chat_last', // phpcs:ignore WordPress.DB.SlowDBQuery
			'orderby'        => 'meta_value_num',
			'order'          => 'DESC',
		)
	) as $post ) {
		$messages = stocksystem_chat_messages( $post->ID );
		$last     = end( $messages );
		$list[]   = array(
			'id'     => $post->ID,
			'title'  => $post->post_title,
			'last'   => $last ? mb_substr( $last['t'], 0, 70 ) : '',
			'when'   => $last ? stocksystem_to_persian_digits( human_time_diff( $last['at'] ) ) : '',
			'unread' => (int) get_post_meta( $post->ID, '_ss_chat_unread', true ),
			'open'   => (bool) get_post_meta( $post->ID, '_ss_chat_open', true ),
		);
	}

	$thread = null;
	if ( $chat_id ) {
		$phone  = (string) get_post_meta( $chat_id, '_ss_chat_phone', true );
		$thread = array(
			'id'       => $chat_id,
			'title'    => get_the_title( $chat_id ),
			'phone'    => $phone,
			'page'     => (string) get_post_meta( $chat_id, '_ss_chat_page', true ),
			'here'     => time() - (int) get_post_meta( $chat_id, '_ss_chat_seen', true ) < 90,
			'orders'   => stocksystem_chat_orders_url( $phone ),
			'messages' => stocksystem_chat_public( stocksystem_chat_messages( $chat_id ), 0, true ),
		);
	}

	wp_send_json_success(
		array(
			'list'   => $list,
			'thread' => $thread,
			'unread' => stocksystem_chat_count_unread(),
			'notice' => $notice,
		)
	);
}
add_action( 'wp_ajax_stocksystem_chat', 'stocksystem_chat_ajax' );

function stocksystem_chat_admin_page() {
	$sms_on = function_exists( 'stocksystem_sms_event_enabled' ) && stocksystem_sms_event_enabled( 'admin_chat' );
	?>
	<div class="wrap ss-inbox-wrap">
		<h1><?php esc_html_e( 'گفتگوهای آنلاین', 'stocksystem' ); ?></h1>
		<p class="description">
			<?php esc_html_e( 'وقتی این صفحه باز است، در چت سایت «آنلاین» نشان داده می‌شوید و پیام تازه با صدا خبر داده می‌شود.', 'stocksystem' ); ?>
			<?php if ( ! $sms_on ) : ?>
				<strong><?php esc_html_e( 'برای اینکه پیام تازه با پیامک هم خبرتان کند، کد متن «مدیر: پیام چت» را در صفحهٔ سرویس پیامک وارد کنید.', 'stocksystem' ); ?></strong>
			<?php endif; ?>
		</p>
		<div class="ss-inbox" id="ss-inbox" data-nonce="<?php echo esc_attr( wp_create_nonce( 'ss_chat_admin' ) ); ?>" data-chat="<?php echo isset( $_GET['chat'] ) ? (int) $_GET['chat'] : 0; // phpcs:ignore WordPress.Security.NonceVerification ?>">
			<div class="ss-inbox__list" id="ss-inbox-list"><p class="ss-inbox__empty"><?php esc_html_e( 'در حال بارگذاری…', 'stocksystem' ); ?></p></div>
			<div class="ss-inbox__thread" id="ss-inbox-thread">
				<p class="ss-inbox__empty"><?php esc_html_e( 'یک گفتگو را از فهرست انتخاب کنید.', 'stocksystem' ); ?></p>
			</div>
		</div>
	</div>
	<style>
		.ss-inbox{display:grid;grid-template-columns:300px 1fr;gap:16px;margin-top:12px;height:calc(100vh - 210px);min-height:420px}
		.ss-inbox__list,.ss-inbox__thread{background:#fff;border:1px solid #dcdcde;border-radius:10px;overflow:auto}
		.ss-inbox__item{display:block;width:100%;text-align:right;border:0;border-bottom:1px solid #f0f0f1;background:none;padding:12px 14px;cursor:pointer;font:inherit}
		.ss-inbox__item:hover,.ss-inbox__item.is-active{background:#f0faf9}
		.ss-inbox__item b{display:flex;justify-content:space-between;gap:8px;font-size:13px}
		.ss-inbox__item span{display:block;color:#646970;font-size:12px;margin-top:4px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
		.ss-inbox__item.is-closed{opacity:.6}
		.ss-inbox__dot{background:#d63638;color:#fff;border-radius:10px;padding:0 7px;font-size:11px;line-height:18px}
		.ss-inbox__thread{display:flex;flex-direction:column}
		.ss-inbox__head{padding:12px 16px;border-bottom:1px solid #f0f0f1;display:flex;flex-wrap:wrap;gap:8px 16px;align-items:center}
		.ss-inbox__head h2{margin:0;font-size:15px}
		.ss-inbox__head a{font-size:12px}
		.ss-inbox__msgs{flex:1;overflow:auto;padding:16px;display:flex;flex-direction:column;gap:8px;background:#f6f7f7}
		.ss-inbox__msg{max-width:75%;padding:8px 12px;border-radius:12px;white-space:pre-wrap;line-height:1.9;font-size:13px}
		.ss-inbox__msg small{display:block;opacity:.6;font-size:11px}
		.ss-inbox__msg--c{align-self:flex-start;background:#fff;border:1px solid #dcdcde}
		.ss-inbox__msg--a{align-self:flex-end;background:#0EBAAF;color:#fff}
		.ss-inbox__msg--s{align-self:center;max-width:95%;background:#fcf9e8;border:1px dashed #dba617;font-size:12px}
		.ss-inbox__form{display:flex;gap:8px;padding:12px;border-top:1px solid #f0f0f1}
		.ss-inbox__form textarea{flex:1;min-height:44px;max-height:140px}
		.ss-inbox__empty{padding:24px;color:#646970;text-align:center}
		.ss-inbox__notice{margin:0;padding:6px 16px;background:#edfaef;font-size:12px}
		@media (max-width:782px){.ss-inbox{grid-template-columns:1fr;height:auto}.ss-inbox__list{max-height:220px}.ss-inbox__thread{height:70vh}}
	</style>
	<script>
	(function () {
		var box = document.getElementById('ss-inbox');
		var listEl = document.getElementById('ss-inbox-list');
		var threadEl = document.getElementById('ss-inbox-thread');
		var current = parseInt(box.dataset.chat, 10) || 0;
		var lastUnread = -1, lastCount = 0, title = document.title, busy = false;

		function esc(t) { var d = document.createElement('div'); d.textContent = t == null ? '' : String(t); return d.innerHTML; }
		function beep() {
			try {
				var ctx = new (window.AudioContext || window.webkitAudioContext)();
				var o = ctx.createOscillator(), g = ctx.createGain();
				o.frequency.value = 880; o.connect(g); g.connect(ctx.destination);
				g.gain.setValueAtTime(0.15, ctx.currentTime); g.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.5);
				o.start(); o.stop(ctx.currentTime + 0.5);
			} catch (e) {}
		}

		function call(extra) {
			if (busy && !extra) { return; }
			busy = true;
			var body = new FormData();
			body.append('action', 'stocksystem_chat');
			body.append('_ajax_nonce', box.dataset.nonce);
			body.append('chat', current);
			Object.keys(extra || {}).forEach(function (k) { body.append(k, extra[k]); });
			return fetch(ajaxurl, { method: 'POST', body: body, credentials: 'same-origin' })
				.then(function (r) { return r.json(); })
				.then(function (res) { busy = false; if (res && res.success) { render(res.data); } })
				.catch(function () { busy = false; });
		}

		function render(data) {
			if (lastUnread >= 0 && data.unread > lastUnread) { beep(); }
			lastUnread = data.unread;
			document.title = (data.unread ? '(' + data.unread + ') ' : '') + title;

			listEl.innerHTML = data.list.length ? data.list.map(function (c) {
				return '<button type="button" class="ss-inbox__item' + (c.id === current ? ' is-active' : '') + (c.open ? '' : ' is-closed') + '" data-id="' + c.id + '"><b>' + esc(c.title) +
					(c.unread ? ' <i class="ss-inbox__dot">' + c.unread + '</i>' : '') + '</b><span>' + esc(c.when) + ' — ' + esc(c.last) + '</span></button>';
			}).join('') : '<p class="ss-inbox__empty">هنوز گفتگویی نیست.</p>';

			var t = data.thread;
			if (!t) { return; }
			var keep = document.getElementById('ss-inbox-reply');
			var draft = keep ? keep.value : '';
			var msgs = t.messages.map(function (m) {
				return '<div class="ss-inbox__msg ss-inbox__msg--' + m.from + '">' + (m.from === 's' ? '🧭 ' : '') + esc(m.text) + '<small>' + esc(m.time) + '</small></div>';
			}).join('');
			if (!keep || t.messages.length !== lastCount || data.notice) {
				threadEl.innerHTML =
					'<div class="ss-inbox__head"><h2>' + esc(t.title) + '</h2>' +
					'<a href="tel:' + esc(t.phone) + '">📞 تماس</a>' +
					'<a href="' + esc(t.orders) + '" target="_blank">سفارش‌های این شماره</a>' +
					(t.page ? '<a href="' + esc(t.page) + '" target="_blank">صفحه‌ای که از آن پیام داد</a>' : '') +
					'<span>' + (t.here ? '🟢 الان در سایت است' : '⚪ از سایت رفته (پاسخ شما با پیامک خبرش می‌کند)') + '</span>' +
					'<button type="button" class="button-link" id="ss-inbox-close">بستن گفتگو</button></div>' +
					(data.notice ? '<p class="ss-inbox__notice">' + esc(data.notice) + '</p>' : '') +
					'<div class="ss-inbox__msgs" id="ss-inbox-msgs">' + msgs + '</div>' +
					'<form class="ss-inbox__form" id="ss-inbox-form"><textarea id="ss-inbox-reply" placeholder="پاسخ… (Enter = ارسال، Shift+Enter = خط بعد)"></textarea><button class="button button-primary">ارسال</button></form>';
				var area = document.getElementById('ss-inbox-reply');
				area.value = draft;
				var list = document.getElementById('ss-inbox-msgs');
				list.scrollTop = list.scrollHeight;
				lastCount = t.messages.length;
			}
		}

		listEl.addEventListener('click', function (e) {
			var item = e.target.closest('.ss-inbox__item');
			if (!item) { return; }
			current = parseInt(item.dataset.id, 10);
			lastCount = -1;
			threadEl.innerHTML = '<p class="ss-inbox__empty">…</p>';
			history.replaceState(null, '', location.pathname + '?page=stocksystem-chat&chat=' + current);
			call({});
		});
		threadEl.addEventListener('submit', function (e) {
			e.preventDefault();
			var area = document.getElementById('ss-inbox-reply');
			var text = area.value.trim();
			if (!text) { return; }
			area.value = '';
			lastCount = -1;
			call({ reply: text });
		});
		threadEl.addEventListener('keydown', function (e) {
			if (e.target.id === 'ss-inbox-reply' && e.key === 'Enter' && !e.shiftKey) {
				e.preventDefault();
				threadEl.querySelector('form').requestSubmit();
			}
		});
		threadEl.addEventListener('click', function (e) {
			if (e.target.id === 'ss-inbox-close' && confirm('این گفتگو بسته شود؟ (اگر مشتری دوباره بنویسد باز می‌شود)')) {
				call({ close: 1 });
			}
		});

		call({});
		setInterval(function () { call(); }, 5000);
	})();
	</script>
	<?php
}

/** Orders screen searched by phone (HPOS or classic). */
function stocksystem_chat_orders_url( $phone ) {
	$hpos = class_exists( '\\Automattic\\WooCommerce\\Utilities\\OrderUtil' ) && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();
	return $hpos
		? admin_url( 'admin.php?page=wc-orders&s=' . rawurlencode( $phone ) )
		: admin_url( 'edit.php?post_type=shop_order&s=' . rawurlencode( $phone ) );
}
