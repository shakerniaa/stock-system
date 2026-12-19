<?php
/**
 * «لپ‌تاپ دانشجویی بر اساس رشته»: one card per major page, with the live
 * «از …» price (inc/student-laptops.php). On/off and position: استوک سیستم ←
 * بخش‌های تازهٔ صفحهٔ اصلی ← «لپ‌تاپ دانشجویی».
 *
 * @package StockSystem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'stocksystem_majors' ) || ! stocksystem_majors_url() ) {
	return;
}

$cards = array();
foreach ( stocksystem_majors() as $key => $major ) {
	$url = stocksystem_majors_url( $key );
	if ( $url ) {
		$cards[] = array( $url, $major, stocksystem_majors_from_price( $key ) );
	}
}
if ( ! $cards ) {
	return;
}
?>
<section class="home-majors">
	<div class="container">
		<div class="home-categories__header">
			<div>
				<h2><?php esc_html_e( 'لپ‌تاپ دانشجویی، بر اساس رشته', 'stocksystem' ); ?></h2>
				<p class="home-majors__sub"><?php esc_html_e( 'رشته‌تان را بزنید تا بهترین لپ‌تاپ‌های موجود برایش را با قیمت امروز ببینید.', 'stocksystem' ); ?></p>
			</div>
			<a href="<?php echo esc_url( stocksystem_majors_url() ); ?>" data-track="home_majors"><?php esc_html_e( 'راهنمای خرید دانشجویی', 'stocksystem' ); ?></a>
		</div>
		<div class="home-majors__grid">
			<?php foreach ( $cards as $card ) : ?>
				<a class="home-majors__card" href="<?php echo esc_url( $card[0] ); ?>" data-track="home_major">
					<span class="home-majors__icon"><?php echo stocksystem_majors_icon( $card[1]['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- fixed SVG. ?></span>
					<span class="home-majors__name"><?php echo esc_html( $card[1]['label'] ); ?></span>
					<?php if ( $card[2] ) : ?>
						<span class="home-majors__from"><?php echo esc_html( $card[2] ); ?></span>
					<?php endif; ?>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
</section>
