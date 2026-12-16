<?php
/**
 * Template Name: مشاورهٔ خرید (دستیار)
 *
 * Full-page version of the «مشاورهٔ خرید» chat — the link for Instagram
 * bios and stories. ?usage=engineering&budget=120 (and &device=desktop)
 * skips straight to the picks. See inc/shop-assistant.php.
 *
 * @package StockSystem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>

<div class="container page-crumb">
	<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'خانه', 'stocksystem' ); ?></a>
	<span>/</span>
	<span><?php esc_html_e( 'مشاورهٔ خرید', 'stocksystem' ); ?></span>
</div>

<section class="guide-page">
	<div class="container guide-page__inner">
		<div class="guide-page__intro">
			<h1><?php esc_html_e( 'کدام لپ‌تاپ برای کار شما مناسب است؟', 'stocksystem' ); ?></h1>
			<p><?php esc_html_e( 'بگویید برای چه کاری می‌خواهید و بودجه‌تان چقدر است؛ دستیار ما از بین کالاهای موجود، بهترین گزینه‌ها را با مشخصات و قیمت دقیق پیشنهاد می‌دهد. سؤالی هم داشتید، همین‌جا از کارشناس بپرسید.', 'stocksystem' ); ?></p>
			<ul class="guide-page__points">
				<li><?php esc_html_e( 'فقط کالاهای موجود و تست‌شده پیشنهاد می‌شود', 'stocksystem' ); ?></li>
				<li><?php esc_html_e( 'کانفیگ مناسب (رم، حافظه، پردازنده) خودش انتخاب می‌شود', 'stocksystem' ); ?></li>
				<li><?php esc_html_e( 'برای هر پیشنهاد، دلیلش را به زبان ساده می‌گوید', 'stocksystem' ); ?></li>
				<li><?php esc_html_e( 'هر وقت خواستید، مستقیم با کارشناس صحبت کنید', 'stocksystem' ); ?></li>
			</ul>
			<?php $majors_url = function_exists( 'stocksystem_majors_url' ) ? stocksystem_majors_url() : ''; ?>
			<?php if ( $majors_url ) : ?>
				<p class="guide-page__majors"><a href="<?php echo esc_url( $majors_url ); ?>"><?php esc_html_e( 'دانشجو هستید؟ لپ‌تاپ مناسب رشته‌تان را ببینید ←', 'stocksystem' ); ?></a></p>
			<?php endif; ?>
		</div>
		<div id="ss-guide-inline"></div>
	</div>
</section>

<?php
get_footer();
