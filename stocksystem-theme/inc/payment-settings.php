<?php
/**
 * Bank-transfer details and the copy that goes with them.
 *
 * There is no payment gateway yet, so the shop collects money by
 * transfer: the customer sees the account/card/IBAN at checkout, pays
 * from their own bank app, then uploads the receipt. Everything the
 * owner needs to change — account rows, deadline, wording — lives on
 * one admin page so no code edit is ever needed for a bank change.
 *
 * @package StockSystem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Bank rows that are complete enough to show, in configured order. */
function stocksystem_bank_accounts() {
	$rows = stocksystem_opt( 'payx', 'accounts' );
	$rows = is_array( $rows ) ? $rows : array();

	$accounts = array();

	foreach ( $rows as $row ) {
		$bank  = isset( $row['bank'] ) ? trim( (string) $row['bank'] ) : '';
		$card  = isset( $row['card'] ) ? preg_replace( '/\D/', '', stocksystem_to_latin_digits( (string) $row['card'] ) ) : '';
		$acct  = isset( $row['account'] ) ? trim( (string) $row['account'] ) : '';
		$iban  = isset( $row['iban'] ) ? strtoupper( preg_replace( '/\s+/', '', stocksystem_to_latin_digits( (string) $row['iban'] ) ) ) : '';
		$owner = isset( $row['owner'] ) ? trim( (string) $row['owner'] ) : '';

		// A row with no number at all is just a bank name — useless to
		// the customer, so it doesn't get rendered.
		if ( '' === $card && '' === $acct && '' === $iban ) {
			continue;
		}

		// IBANs are quoted with or without the IR prefix; normalise so
		// the page never shows "IRIR…" or a bare 24 digits.
		if ( '' !== $iban ) {
			$iban = 'IR' . preg_replace( '/\D/', '', $iban );
		}

		$accounts[] = array(
			'bank'    => $bank,
			'owner'   => $owner,
			'card'    => $card,
			'account' => $acct,
			'iban'    => $iban,
		);
	}

	return $accounts;
}

/** Whether the shop has anything to show at the payment step. */
function stocksystem_has_bank_accounts() {
	return ! empty( stocksystem_bank_accounts() );
}

/** How long the customer has to upload a receipt, in hours. */
function stocksystem_receipt_deadline_hours() {
	$hours = (int) stocksystem_opt( 'payx', 'deadline_hours' );

	return $hours > 0 ? $hours : 24;
}

/** Groups a card number into 4-digit blocks for display. */
function stocksystem_format_card_number( $card ) {
	$card = preg_replace( '/\D/', '', (string) $card );

	return trim( chunk_split( $card, 4, ' ' ) );
}

/** Groups an IBAN as IR + 4-digit blocks. */
function stocksystem_format_iban( $iban ) {
	$digits = preg_replace( '/\D/', '', (string) $iban );

	return 'IR' . ' ' . trim( chunk_split( $digits, 4, ' ' ) );
}

function stocksystem_payment_admin_page( $pages ) {
	$pages['payx'] = array(
		'group'    => 'فروشگاه',
		'title'    => __( 'پرداخت و حساب بانکی', 'stocksystem' ),
		'menu'     => __( 'پرداخت بانکی', 'stocksystem' ),
		'intro'    => __( 'تا وقتی درگاه پرداخت اینترنتی نداریم، مشتری مبلغ را کارت‌به‌کارت یا واریز به حساب می‌کند و فیش را آپلود می‌کند. شماره‌هایی که اینجا وارد می‌کنی، در مرحلهٔ پرداخت و در صفحهٔ سفارش به مشتری نشان داده می‌شود. حتماً «صاحب حساب» را پر کن؛ مشتری قبل از واریز اسم را چک می‌کند.', 'stocksystem' ),
		'view'     => '',
		'sections' => array(
			array(
				'title'  => __( 'حساب‌های دریافت وجه', 'stocksystem' ),
				'fields' => array(
					'accounts' => array(
						'type'      => 'repeater',
						'label'     => __( 'حساب‌ها', 'stocksystem' ),
						'max'       => 6,
						'add_label' => __( '+ حساب تازه', 'stocksystem' ),
						'fields'    => array(
							'bank'    => array( 'type' => 'text', 'label' => __( 'نام بانک', 'stocksystem' ), 'placeholder' => __( 'مثال: بانک ملت', 'stocksystem' ), 'allow_empty' => true ),
							'owner'   => array( 'type' => 'text', 'label' => __( 'صاحب حساب', 'stocksystem' ), 'placeholder' => __( 'نام و نام خانوادگی', 'stocksystem' ), 'allow_empty' => true ),
							'card'    => array( 'type' => 'text', 'label' => __( 'شمارهٔ کارت (۱۶ رقم)', 'stocksystem' ), 'allow_empty' => true ),
							'account' => array( 'type' => 'text', 'label' => __( 'شمارهٔ حساب', 'stocksystem' ), 'allow_empty' => true ),
							'iban'    => array( 'type' => 'text', 'label' => __( 'شمارهٔ شبا (بدون IR)', 'stocksystem' ), 'allow_empty' => true ),
						),
						'default'   => array(),
					),
				),
			),
			array(
				'title'  => __( 'متن‌های مرحلهٔ پرداخت', 'stocksystem' ),
				'fields' => array(
					'method_title'   => array(
						'type'    => 'text',
						'label'   => __( 'عنوان روش پرداخت', 'stocksystem' ),
						'default' => __( 'کارت‌به‌کارت یا واریز به حساب', 'stocksystem' ),
					),
					'instructions'   => array(
						'type'    => 'textarea',
						'label'   => __( 'توضیح زیر عنوان', 'stocksystem' ),
						'rows'    => 3,
						'default' => __( 'مبلغ سفارش را به یکی از حساب‌های زیر واریز کنید و سپس تصویر فیش واریزی را آپلود کنید. سفارش پس از تأیید فیش، نهایی و آمادهٔ ارسال می‌شود.', 'stocksystem' ),
					),
					'deadline_hours' => array(
						'type'    => 'number',
						'label'   => __( 'مهلت آپلود فیش (ساعت)', 'stocksystem' ),
						'min'     => 1,
						'max'     => 168,
						'default' => 24,
						'help'    => __( 'بعد از این مدت، سفارش رزرو نمی‌ماند. فقط برای نمایش به مشتری استفاده می‌شود؛ سفارش به‌طور خودکار لغو نمی‌شود.', 'stocksystem' ),
					),
					'receipt_note'   => array(
						'type'    => 'textarea',
						'label'   => __( 'راهنمای آپلود فیش', 'stocksystem' ),
						'rows'    => 3,
						'default' => __( 'تصویر یا اسکرین‌شات رسید بانکی را آپلود کنید؛ شمارهٔ پیگیری و مبلغ باید در تصویر خوانا باشد.', 'stocksystem' ),
					),
				),
			),
		),
	);

	return $pages;
}
add_filter( 'stocksystem_admin_pages', 'stocksystem_payment_admin_page' );
