<?php
/**
 * Template Name: لپ‌تاپ دانشجویی (رشته‌ها)
 *
 * The hub (pick your major) and, on a child page with _ss_major, that
 * major's page (pick your budget, see three machines). Logic in
 * inc/student-laptops.php, text in inc/student-laptops-content.php.
 *
 * @package StockSystem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$majors  = stocksystem_majors();
$key     = stocksystem_majors_current();
$hub_url = stocksystem_majors_url();

$faq_items = function ( array $rows ) {
	return array_map(
		function ( $q ) {
			return array(
				'question' => $q[0],
				'answer'   => '<p>' . esc_html( $q[1] ) . '</p>',
			);
		},
		$rows
	);
};

get_header();
?>

<div class="container page-crumb">
	<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'خانه', 'stocksystem' ); ?></a>
	<span>/</span>
	<?php if ( $key ) : ?>
		<a href="<?php echo esc_url( $hub_url ); ?>"><?php esc_html_e( 'لپ‌تاپ دانشجویی', 'stocksystem' ); ?></a>
		<span>/</span>
		<span><?php echo esc_html( $majors[ $key ]['name'] ); ?></span>
	<?php else : ?>
		<span><?php esc_html_e( 'لپ‌تاپ دانشجویی', 'stocksystem' ); ?></span>
	<?php endif; ?>
</div>

<?php if ( ! $key ) : ?>

	<article class="majors majors--hub">
		<header class="container majors__intro">
			<h1><?php esc_html_e( 'لپ‌تاپ دانشجویی مناسب رشتهٔ شما', 'stocksystem' ); ?></h1>
			<p><?php esc_html_e( 'رشته و بودجه‌تان را انتخاب کنید تا از بین لپ‌تاپ‌هایی که همین حالا موجود داریم، سه پیشنهاد مناسب ببینید.', 'stocksystem' ); ?></p>
		</header>

		<section class="container majors__step">
			<h2 class="majors__step-title"><?php esc_html_e( 'در چه رشته‌ای درس می‌خوانید؟', 'stocksystem' ); ?></h2>
			<div class="majors-tiles">
				<?php foreach ( $majors as $k => $major ) : ?>
					<?php $url = stocksystem_majors_url( $k ); ?>
					<?php if ( $url ) : ?>
						<a class="majors-tile" href="<?php echo esc_url( $url ); ?>">
							<span class="majors-tile__icon" aria-hidden="true"><?php echo esc_html( $major['icon'] ); ?></span>
							<span class="majors-tile__label"><?php echo esc_html( $major['label'] ); ?></span>
							<span class="majors-tile__from"><?php echo esc_html( stocksystem_majors_from_price( $k ) ); ?></span>
						</a>
					<?php endif; ?>
				<?php endforeach; ?>
				<a class="majors-tile majors-tile--other" href="<?php echo esc_url( home_url( '/guide/' ) ); ?>" data-ss-assist-open="">
					<span class="majors-tile__icon" aria-hidden="true">💬</span>
					<span class="majors-tile__label"><?php esc_html_e( 'رشتهٔ دیگری دارید؟', 'stocksystem' ); ?></span>
					<span class="majors-tile__from"><?php esc_html_e( 'از مشاور بپرسید', 'stocksystem' ); ?></span>
				</a>
			</div>
		</section>

		<section class="container majors__content">
			<h2><?php esc_html_e( 'لپ‌تاپ دانشجویی خوب چه ویژگی‌هایی دارد؟', 'stocksystem' ); ?></h2>
			<ul class="majors__need">
				<li><?php esc_html_e( 'حافظهٔ SSD: بیشترین تأثیر را در سرعت کار روزمره دارد، از روشن شدن ویندوز تا باز شدن فایل‌ها.', 'stocksystem' ); ?></li>
				<li><?php esc_html_e( 'پردازنده: Core i5 از نسل ۸ به بعد برای بیشتر رشته‌ها کافی است. رشته‌های مهندسی و طراحی پردازندهٔ قوی‌تری لازم دارند.', 'stocksystem' ); ?></li>
				<li><?php esc_html_e( 'رم: ۸ گیگ برای بیشتر رشته‌ها، و ۱۶ گیگ برای کامپیوتر، مهندسی و طراحی.', 'stocksystem' ); ?></li>
				<li><?php esc_html_e( 'کارت گرافیک: فقط عمران، معماری، مکانیک و طراحی سه‌بعدی به کارت گرافیک مجزا نیاز دارند.', 'stocksystem' ); ?></li>
				<li><?php esc_html_e( 'بدنه و کیبورد: لپ‌تاپ دانشجو هر روز جابه‌جا می‌شود و ساعت‌ها با آن تایپ می‌کنید، پس بدنهٔ محکم و کیبورد راحت مهم است.', 'stocksystem' ); ?></li>
			</ul>
			<p><?php esc_html_e( 'به همین دلیل لپ‌تاپ‌های تجاری استوک گزینهٔ خوبی برای دانشجوها هستند؛ مدل‌هایی مثل Dell Latitude، HP EliteBook، Lenovo ThinkPad و ورک‌استیشن‌های Precision و ZBook. با پول یک لپ‌تاپ نوِ ارزان، لپ‌تاپی می‌خرید که برای کار حرفه‌ای ساخته شده است. پیشنهادهای این صفحه هر بار از موجودی همان روز انتخاب می‌شوند، پس هرچه می‌بینید واقعاً موجود است.', 'stocksystem' ); ?></p>
		</section>

		<div class="container majors__faq">
			<?php
			get_template_part(
				'template-parts/global/faq-accordion',
				null,
				array(
					'title'     => __( 'سؤال‌های رایج خرید لپ‌تاپ دانشجویی', 'stocksystem' ),
					'id_prefix' => 'majors-faq',
					'items'     => $faq_items( stocksystem_majors_common_faq() ),
				)
			);
			?>
		</div>
	</article>

<?php else : ?>
	<?php
	$major  = $majors[ $key ];
	$budget = stocksystem_majors_requested_budget();
	$res    = stocksystem_majors_pick( $key, $budget );
	$h1     = sprintf( /* translators: %s: major */ __( 'لپ‌تاپ مناسب رشتهٔ %s', 'stocksystem' ), $major['name'] );

	// The machines on the page, for search engines.
	$items = array();
	foreach ( $res['products'] as $i => $p ) {
		$items[] = array(
			'@type'    => 'ListItem',
			'position' => $i + 1,
			'url'      => $p['url'],
			'name'     => $p['name'],
		);
	}
	?>
	<article class="majors majors--major">
		<header class="container majors__intro">
			<h1><?php echo esc_html( $h1 ); ?></h1>
			<p class="majors__also"><?php echo esc_html( sprintf( /* translators: %s: related majors */ __( 'دانشجوی %s هستید؟ همین پیشنهادها برای شما هم مناسب است.', 'stocksystem' ), $major['also'] ) ); ?></p>
		</header>

		<section class="container majors__step">
			<h2 class="majors__step-title"><?php esc_html_e( 'بودجه‌تان حدوداً چقدر است؟', 'stocksystem' ); ?></h2>
			<div class="majors-budget" data-majors-budget>
				<?php foreach ( stocksystem_majors_budgets() as $value => $label ) : ?>
					<button type="button" data-budget="<?php echo esc_attr( $value ); ?>" aria-pressed="<?php echo $value === $budget ? 'true' : 'false'; ?>"><?php echo esc_html( $label ); ?></button>
				<?php endforeach; ?>
			</div>
			<p class="majors__updated"><?php echo esc_html( sprintf( /* translators: %s: month */ __( 'فقط لپ‌تاپ‌های موجود · %s', 'stocksystem' ), stocksystem_majors_month() ) ); ?></p>

			<div class="majors__picks" data-majors-picks aria-live="polite">
				<?php echo stocksystem_majors_picks_html( $res ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside. ?>
			</div>

			<div class="majors__actions">
				<button type="button" class="btn btn--outline" data-majors-share data-title="<?php echo esc_attr( $h1 ); ?>"><?php esc_html_e( 'فرستادن برای هم‌کلاسی‌ها', 'stocksystem' ); ?></button>
				<a class="btn btn--outline" href="<?php echo esc_url( home_url( '/guide/' ) ); ?>" data-ss-assist-open=""><?php esc_html_e( 'سؤال دارید؟ از مشاور بپرسید', 'stocksystem' ); ?></a>
			</div>
		</section>

		<section class="container majors__content">
			<p class="majors__lead"><?php echo esc_html( $major['intro'] ); ?></p>

			<h2><?php echo esc_html( sprintf( /* translators: %s: major */ __( 'لپ‌تاپ رشتهٔ %s چه مشخصاتی لازم دارد؟', 'stocksystem' ), $major['name'] ) ); ?></h2>
			<ul class="majors__need">
				<?php foreach ( $major['need'] as $line ) : ?>
					<li><?php echo esc_html( $line ); ?></li>
				<?php endforeach; ?>
			</ul>

			<h2><?php esc_html_e( 'برای هر کار چه سیستمی لازم است؟', 'stocksystem' ); ?></h2>
			<dl class="majors__apps">
				<?php foreach ( $major['apps'] as $app ) : ?>
					<div><dt><?php echo esc_html( $app[0] ); ?></dt><dd><?php echo esc_html( $app[1] ); ?></dd></div>
				<?php endforeach; ?>
			</dl>

			<h2><?php esc_html_e( 'با هر بودجه چه لپ‌تاپی می‌شود خرید؟', 'stocksystem' ); ?></h2>
			<ul class="majors__tiers">
				<?php foreach ( $major['tiers'] as $line ) : ?>
					<li><?php echo esc_html( $line ); ?></li>
				<?php endforeach; ?>
			</ul>
		</section>

		<div class="container majors__faq">
			<?php
			get_template_part(
				'template-parts/global/faq-accordion',
				null,
				array(
					'title'     => sprintf( /* translators: %s: major */ __( 'سؤال‌های رایج دربارهٔ لپ‌تاپ رشتهٔ %s', 'stocksystem' ), $major['name'] ),
					'id_prefix' => 'majors-faq',
					'items'     => $faq_items( array_merge( $major['faq'], stocksystem_majors_common_faq() ) ),
				)
			);
			?>
		</div>

		<nav class="container majors__others" aria-label="<?php esc_attr_e( 'رشته‌های دیگر', 'stocksystem' ); ?>">
			<h2><?php esc_html_e( 'رشته‌های دیگر', 'stocksystem' ); ?></h2>
			<div class="majors__others-list">
				<?php foreach ( $majors as $k => $other ) : ?>
					<?php $url = $k !== $key ? stocksystem_majors_url( $k ) : ''; ?>
					<?php if ( $url ) : ?>
						<a href="<?php echo esc_url( $url ); ?>"><span aria-hidden="true"><?php echo esc_html( $other['icon'] ); ?></span> <?php echo esc_html( $other['label'] ); ?></a>
					<?php endif; ?>
				<?php endforeach; ?>
			</div>
		</nav>

		<?php if ( $items ) : ?>
			<script type="application/ld+json"><?php echo wp_json_encode( array( '@context' => 'https://schema.org', '@type' => 'ItemList', 'name' => $h1, 'itemListElement' => $items ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); ?></script>
		<?php endif; ?>
	</article>

<?php endif; ?>

<?php
get_footer();
