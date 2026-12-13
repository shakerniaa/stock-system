<?php
/**
 * «مرحلهٔ بعد» — one box at the top of the order screen that says where
 * the order is and what to do next, with a single button per step:
 *
 *   منتظر واریز  → [تأیید واریز]               → در حال انجام
 *   در حال انجام → [برگهٔ تست را پر کن]         → تست فنی و بسته‌بندی
 *   بسته‌بندی     → [تحویل شرکت حمل شد] + شرکت → تحویل به پیک/پست
 *                  (حضوری: [مشتری تحویل گرفت])
 *   ارسال‌شده     → [مشتری تحویل گرفت]          → تکمیل شده
 *
 * Each button just changes the status, so the SMS for that status goes
 * out exactly as if it were changed from the dropdown. The dropdown still
 * works for anything unusual.
 *
 * @package StockSystem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Allowed one-click moves: from => [to, ...]. */
function stocksystem_workflow_moves() {
	return array(
		'pending'      => array( 'cancelled' ),
		'on-hold'      => array( 'cancelled' ),
		'processing'   => array( 'qc-packing' ),
		'qc-packing'   => array( 'with-courier', 'completed' ),
		'with-courier' => array( 'completed' ),
	);
}

function stocksystem_workflow_url( WC_Order $order, $to ) {
	return wp_nonce_url(
		admin_url( 'admin-post.php?action=stocksystem_order_step&order=' . $order->get_id() . '&to=' . $to ),
		'stocksystem_order_step_' . $order->get_id()
	);
}

function stocksystem_workflow_meta_box() {
	$screens = array( 'shop_order' );
	if ( function_exists( 'wc_get_page_screen_id' ) ) {
		$screens[] = wc_get_page_screen_id( 'shop-order' );
	}
	foreach ( array_unique( $screens ) as $screen ) {
		add_meta_box( 'stocksystem-workflow', __( 'مرحلهٔ بعد', 'stocksystem' ), 'stocksystem_render_workflow_box', $screen, 'side', 'high' );
	}
}
// Registered first so it sits at the top of the side column.
add_action( 'add_meta_boxes', 'stocksystem_workflow_meta_box', 5 );

/** «پیامک … برای مشتری می‌رود» hint, when that SMS is switched on. */
function stocksystem_workflow_sms_hint( $event ) {
	if ( ! function_exists( 'stocksystem_sms_event_enabled' ) || ! stocksystem_sms_event_enabled( $event ) ) {
		return '';
	}
	$events = stocksystem_sms_events();
	return isset( $events[ $event ] ) ? sprintf( /* translators: %s: SMS name */ __( 'پیامک «%s» برای مشتری می‌رود.', 'stocksystem' ), $events[ $event ]['label'] ) : '';
}

function stocksystem_render_workflow_box( $post_or_order ) {
	$order = $post_or_order instanceof WC_Order ? $post_or_order : wc_get_order( $post_or_order->ID );
	if ( ! $order ) {
		return;
	}

	$status = $order->get_status();
	$pickup = function_exists( 'stocksystem_order_is_pickup' ) && stocksystem_order_is_pickup( $order );
	$steps  = array(
		'pay'     => __( 'واریز', 'stocksystem' ),
		'test'    => __( 'تست', 'stocksystem' ),
		'pack'    => __( 'بسته‌بندی', 'stocksystem' ),
		'ship'    => $pickup ? __( 'تحویل', 'stocksystem' ) : __( 'ارسال', 'stocksystem' ),
		'done'    => __( 'تمام', 'stocksystem' ),
	);
	$at = array(
		'pending'      => 'pay',
		'on-hold'      => 'pay',
		'processing'   => 'test',
		'qc-packing'   => 'pack',
		'with-courier' => 'ship',
		'completed'    => 'done',
	);
	$current = $at[ $status ] ?? '';
	$reached = true;
	?>
	<style>
		.ss-flow__steps { display: flex; gap: 3px; margin: 0 0 12px; padding: 0; list-style: none; }
		.ss-flow__steps li { flex: 1; text-align: center; font-size: 11px; padding: 5px 0 4px; border-radius: 4px; background: #f0f0f1; color: #787c82; }
		.ss-flow__steps li.is-done { background: #d1f2ee; color: #0a6b64; }
		.ss-flow__steps li.is-now { background: #0ebaaf; color: #fff; font-weight: 700; }
		.ss-flow__now { margin: 0 0 6px; font-size: 13px; }
		.ss-flow__todo { margin: 0 0 10px; color: #3c434a; line-height: 1.7; }
		.ss-flow .button-hero { width: 100%; text-align: center; font-size: 14px !important; }
		.ss-flow__hint { margin: 6px 0 0; color: #646970; font-size: 12px; }
		.ss-flow__alt { margin: 10px 0 0; font-size: 12px; }
		.ss-flow__prints { display: flex; flex-wrap: wrap; gap: 4px; margin: 0 0 10px; }
	</style>
	<div class="ss-flow">
		<?php if ( '' !== $current ) : ?>
			<ol class="ss-flow__steps">
				<?php foreach ( $steps as $key => $label ) : ?>
					<?php
					$cls = $key === $current ? 'is-now' : ( $reached ? 'is-done' : '' );
					if ( $key === $current ) {
						$reached = false;
					}
					?>
					<li class="<?php echo esc_attr( $cls ); ?>"><?php echo esc_html( $label ); ?></li>
				<?php endforeach; ?>
			</ol>
		<?php endif; ?>

		<p class="ss-flow__now"><?php esc_html_e( 'الان:', 'stocksystem' ); ?> <b><?php echo esc_html( wc_get_order_status_name( $status ) ); ?></b></p>
		<?php
		if ( function_exists( 'stocksystem_render_order_lead_box' ) && in_array( $status, array( 'pending', 'on-hold', 'processing', 'qc-packing' ), true ) ) {
			stocksystem_render_order_lead_box( $order );
		}
		?>

		<?php
		switch ( $status ) {
			case 'pending':
			case 'on-hold':
				$has_receipt = function_exists( 'stocksystem_order_has_receipt' ) && stocksystem_order_has_receipt( $order );
				echo '<p class="ss-flow__todo">' . esc_html( $has_receipt ? __( 'مشتری فیش فرستاده. حسابت را چک کن؛ اگر پول نشسته بود تأیید کن.', 'stocksystem' ) : __( 'منتظر واریز مشتری. وقتی پول در حساب نشست تأیید کن.', 'stocksystem' ) ) . '</p>';
				if ( 'stocksystem_bank' === $order->get_payment_method() || 'bacs' === $order->get_payment_method() ) {
					$confirm = wp_nonce_url( admin_url( 'admin-post.php?action=stocksystem_confirm_transfer&order=' . $order->get_id() ), 'stocksystem_confirm_transfer_' . $order->get_id() );
					printf( '<a class="button button-primary button-hero" href="%s" onclick="return confirm(%s)">%s</a>', esc_url( $confirm ), esc_attr( wp_json_encode( __( 'مبلغ در حساب نشسته است؟', 'stocksystem' ) ) ), esc_html__( '✓ واریز را تأیید کن', 'stocksystem' ) );
					echo '<p class="ss-flow__hint">' . esc_html( stocksystem_workflow_sms_hint( 'payment_confirmed' ) ) . ' ' . esc_html__( 'اگر مبلغ کمتر واریز شده، اول از باکس «تخفیف دستی» مبلغ را درست کن.', 'stocksystem' ) . '</p>';
				}
				printf(
					'<p class="ss-flow__alt"><a href="%s" style="color:#b32d2e" onclick="return confirm(%s)">%s</a></p>',
					esc_url( stocksystem_workflow_url( $order, 'cancelled' ) ),
					esc_attr( wp_json_encode( __( 'سفارش لغو شود؟ کالا دوباره قابل فروش می‌شود.', 'stocksystem' ) ) ),
					esc_html__( 'واریز نکرد؟ لغو سفارش', 'stocksystem' )
				);
				break;

			case 'processing':
				echo '<p class="ss-flow__todo">' . esc_html__( 'دستگاه را تست کن و «برگهٔ تست دستگاه» را (پایین همین صفحه) پر کن، بعد «به‌روزرسانی» را بزن. سفارش خودش به «تست فنی و بسته‌بندی» می‌رود.', 'stocksystem' ) . '</p>';
				echo '<a class="button button-primary button-hero" href="#stocksystem-test-sheet" onclick="var b=document.getElementById(\'stocksystem-test-sheet\');if(b){b.classList.remove(\'closed\');}">' . esc_html__( '↓ پر کردن برگهٔ تست', 'stocksystem' ) . '</a>';
				echo '<p class="ss-flow__hint">' . esc_html( stocksystem_workflow_sms_hint( 'qc_packing' ) ) . '</p>';
				printf( '<p class="ss-flow__alt"><a href="%s">%s</a></p>', esc_url( stocksystem_workflow_url( $order, 'qc-packing' ) ), esc_html__( 'بدون برگهٔ تست برو به بسته‌بندی', 'stocksystem' ) );
				break;

			case 'qc-packing':
				echo '<div class="ss-flow__prints">';
				if ( function_exists( 'stocksystem_label_url' ) && ! $pickup ) {
					printf( '<a class="button button-small" href="%s" target="_blank" rel="noopener">%s</a>', esc_url( stocksystem_label_url( $order->get_id() ) ), esc_html__( 'برچسب', 'stocksystem' ) );
				}
				if ( function_exists( 'stocksystem_test_sheet' ) && stocksystem_test_sheet( $order ) ) {
					printf( '<a class="button button-small" href="%s" target="_blank" rel="noopener">%s</a>', esc_url( stocksystem_test_sheet_url( $order ) ), esc_html__( 'برگهٔ تست', 'stocksystem' ) );
				}
				if ( function_exists( 'stocksystem_thanks_url' ) ) {
					printf( '<a class="button button-small" href="%s" target="_blank" rel="noopener">%s</a>', esc_url( stocksystem_thanks_url( $order->get_id() ) ), esc_html__( 'برگهٔ تشکر', 'stocksystem' ) );
				}
				echo '</div>';

				if ( $pickup ) {
					echo '<p class="ss-flow__todo">' . esc_html__( 'تحویل حضوری: وقتی مشتری دستگاه را گرفت بزن.', 'stocksystem' ) . '</p>';
					printf( '<a class="button button-primary button-hero" href="%s">%s</a>', esc_url( stocksystem_workflow_url( $order, 'completed' ) ), esc_html__( '✓ مشتری تحویل گرفت', 'stocksystem' ) );
					echo '<p class="ss-flow__hint">' . esc_html( stocksystem_workflow_sms_hint( 'completed' ) ) . '</p>';
				} else {
					$carrier = (string) $order->get_meta( '_stocksystem_carrier' );
					echo '<p class="ss-flow__todo">' . esc_html__( 'برگه‌ها را چاپ کن و داخل/روی بسته بگذار. وقتی بسته را به شرکت حمل دادی، شرکت را انتخاب کن و بزن.', 'stocksystem' ) . '</p>';
					echo '<p style="margin:0 0 8px"><select id="ss-flow-carrier" style="width:100%"><option value="">' . esc_html__( '— شرکت حمل —', 'stocksystem' ) . '</option>';
					foreach ( stocksystem_carriers() as $key => $label ) {
						printf( '<option value="%s" %s>%s</option>', esc_attr( $key ), selected( $carrier, $key, false ), esc_html( $label ) );
					}
					echo '</select></p>';
					printf(
						'<a class="button button-primary button-hero" href="%s" onclick="var c=document.getElementById(\'ss-flow-carrier\').value;if(!c){alert(%s);return false;}this.href+=\'&carrier=\'+c;">%s</a>',
						esc_url( stocksystem_workflow_url( $order, 'with-courier' ) ),
						esc_attr( wp_json_encode( __( 'شرکت حمل را انتخاب کن.', 'stocksystem' ) ) ),
						esc_html__( '🚚 تحویل شرکت حمل شد', 'stocksystem' )
					);
					echo '<p class="ss-flow__hint">' . esc_html( stocksystem_workflow_sms_hint( 'with_courier' ) ) . '</p>';
				}
				break;

			case 'with-courier':
				echo '<p class="ss-flow__todo">' . esc_html__( 'بسته در راه است. لازم نیست پیگیری کنی: مشتری خودش در صفحهٔ سفارش «تحویل گرفتم» را می‌زند', 'stocksystem' );
				$auto = function_exists( 'stocksystem_auto_complete_at' ) ? stocksystem_auto_complete_at( $order ) : 0;
				if ( $auto ) {
					echo esc_html( sprintf( /* translators: %s: date */ __( '، وگرنه %s خودکار تکمیل می‌شود.', 'stocksystem' ), stocksystem_jdate( 'j F', $auto ) ) );
				} else {
					echo '.';
				}
				echo '<br>' . esc_html__( 'اگر خبر داری رسیده، خودت هم می‌توانی بزنی:', 'stocksystem' ) . '</p>';
				printf( '<a class="button button-primary button-hero" href="%s">%s</a>', esc_url( stocksystem_workflow_url( $order, 'completed' ) ), esc_html__( '✓ مشتری تحویل گرفت', 'stocksystem' ) );
				echo '<p class="ss-flow__hint">' . esc_html( stocksystem_workflow_sms_hint( 'completed' ) ) . '</p>';
				break;

			case 'completed':
				$limits = function_exists( 'stocksystem_after_sale_deadlines' ) ? stocksystem_after_sale_deadlines( $order ) : array();
				echo '<p class="ss-flow__todo">' . esc_html__( 'سفارش تمام شد ✓', 'stocksystem' );
				if ( ! empty( $limits['warranty'] ) ) {
					echo '<br>' . esc_html(
						sprintf(
							/* translators: 1: date, 2: date */
							__( 'انصراف تا %1$s · گارانتی تا %2$s', 'stocksystem' ),
							stocksystem_jdate( 'j F', $limits['return'] ),
							stocksystem_jdate( 'j F Y', $limits['warranty'] )
						)
					);
				}
				echo '</p>';
				break;

			default:
				echo '<p class="ss-flow__todo">' . esc_html__( 'کاری لازم نیست.', 'stocksystem' ) . '</p>';
		}
		?>
	</div>
	<?php
}

function stocksystem_handle_order_step() {
	$order_id = isset( $_GET['order'] ) ? absint( $_GET['order'] ) : 0;
	if ( ! current_user_can( 'edit_shop_orders' ) || ! check_admin_referer( 'stocksystem_order_step_' . $order_id ) ) {
		wp_die( esc_html__( 'دسترسی ندارید.', 'stocksystem' ), 403 );
	}

	$order = wc_get_order( $order_id );
	$to    = isset( $_GET['to'] ) ? sanitize_key( wp_unslash( $_GET['to'] ) ) : '';
	$moves = stocksystem_workflow_moves();

	if ( $order && in_array( $to, $moves[ $order->get_status() ] ?? array(), true ) ) {
		if ( 'with-courier' === $to ) {
			$carrier = isset( $_GET['carrier'] ) ? sanitize_key( wp_unslash( $_GET['carrier'] ) ) : '';
			if ( isset( stocksystem_carriers()[ $carrier ] ) ) {
				$order->update_meta_data( '_stocksystem_carrier', $carrier );
				$order->save_meta_data();
			}
		}
		$order->update_status( $to, __( 'از باکس «مرحلهٔ بعد».', 'stocksystem' ) );
	}

	wp_safe_redirect( $order ? $order->get_edit_order_url() : admin_url() );
	exit;
}
add_action( 'admin_post_stocksystem_order_step', 'stocksystem_handle_order_step' );
