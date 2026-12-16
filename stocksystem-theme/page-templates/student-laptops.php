<?php
/**
 * Template Name: لپ‌تاپ مناسب هر رشته
 *
 * Per-major buying guide with live in-stock picks. See inc/student-laptops.php.
 *
 * @package StockSystem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$majors = stocksystem_majors();
$picks  = stocksystem_majors_picks();

get_header();
?>

<div class="container page-crumb">
	<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'خانه', 'stocksystem' ); ?></a>
	<span>/</span>
	<span><?php esc_html_e( 'لپ‌تاپ مناسب هر رشته', 'stocksystem' ); ?></span>
</div>

<article class="majors">
	<header class="container majors__intro">
		<h1><?php esc_html_e( 'لپ‌تاپ مناسب رشتهٔ شما', 'stocksystem' ); ?></h1>
		<p><?php esc_html_e( 'هر رشته نرم‌افزارهای خودش را دارد و لپ‌تاپ خوب یعنی لپ‌تاپی که همان‌ها را روان اجرا کند؛ نه گران‌ترین مدل. رشته‌تان را انتخاب کنید تا ببینید چه مشخصاتی لازم دارید و کدام دستگاه‌های موجود ما با چه قیمتی برایش مناسب‌اند. همهٔ دستگاه‌ها پیش از ارسال تست می‌شوند و گارانتی دارند.', 'stocksystem' ); ?></p>
		<nav class="majors__nav" aria-label="<?php esc_attr_e( 'رشته‌ها', 'stocksystem' ); ?>">
			<?php foreach ( $majors as $key => $major ) : ?>
				<a href="#<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $major['title'] ); ?></a>
			<?php endforeach; ?>
		</nav>
	</header>

	<?php foreach ( $majors as $key => $major ) : ?>
		<?php $res = isset( $picks[ $key ] ) ? $picks[ $key ] : array( 'products' => array(), 'note' => '' ); ?>
		<section class="container majors__section" id="<?php echo esc_attr( $key ); ?>">
			<div class="majors__text">
				<h2><?php echo esc_html( sprintf( /* translators: %s: majors */ __( 'لپ‌تاپ مناسب %s', 'stocksystem' ), $major['title'] ) ); ?></h2>
				<p class="majors__also"><?php echo esc_html( sprintf( /* translators: %s: related majors */ __( 'همچنین برای: %s', 'stocksystem' ), $major['also'] ) ); ?></p>
				<p class="majors__apps"><strong><?php esc_html_e( 'نرم‌افزارهای رایج:', 'stocksystem' ); ?></strong> <?php echo esc_html( $major['apps'] ); ?></p>
				<ul class="majors__need">
					<?php foreach ( $major['need'] as $line ) : ?>
						<li><?php echo esc_html( $line ); ?></li>
					<?php endforeach; ?>
				</ul>
				<a class="btn btn--outline majors__guide" href="<?php echo esc_url( stocksystem_majors_guide_url( $major['usage'] ) ); ?>"><?php esc_html_e( 'پیشنهاد با بودجهٔ خودم', 'stocksystem' ); ?></a>
			</div>

			<div class="majors__picks">
				<?php if ( ! empty( $res['note'] ) && empty( $res['products'] ) ) : ?>
					<p class="majors__note"><?php echo esc_html( $res['note'] ); ?></p>
				<?php endif; ?>
				<?php foreach ( $res['products'] as $i => $p ) : ?>
					<a class="majors-pick" href="<?php echo esc_url( $p['url'] ); ?>">
						<span class="majors-pick__media"><img src="<?php echo esc_url( $p['image'] ); ?>" alt="<?php echo esc_attr( $p['name'] ); ?>" loading="lazy" width="120" height="120"></span>
						<span class="majors-pick__body">
							<?php if ( 0 === $i ) : ?>
								<span class="majors-pick__badge"><?php esc_html_e( 'پیشنهاد اول', 'stocksystem' ); ?></span>
							<?php endif; ?>
							<span class="majors-pick__name"><?php echo esc_html( $p['name'] ); ?></span>
							<?php if ( $p['spec'] ) : ?>
								<span class="majors-pick__spec"><?php echo implode( ' · ', array_map( function ( $v ) { return '<bdi>' . esc_html( $v ) . '</bdi>'; }, explode( ' · ', $p['spec'] ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
							<?php endif; ?>
							<?php if ( $p['why'] ) : ?>
								<span class="majors-pick__why"><?php echo esc_html( $p['why'] ); ?></span>
							<?php endif; ?>
							<span class="majors-pick__price"><?php echo esc_html( $p['price'] ); ?></span>
						</span>
					</a>
				<?php endforeach; ?>
				<?php if ( empty( $res['products'] ) && empty( $res['note'] ) ) : ?>
					<p class="majors__note"><?php esc_html_e( 'الان دستگاه موجودی برای این بخش نداریم؛ از مشاورهٔ خرید بپرسید تا موجودی بعدی را خبرتان کنیم.', 'stocksystem' ); ?></p>
				<?php endif; ?>
			</div>
		</section>
	<?php endforeach; ?>

	<div class="container majors__faq">
		<?php
		get_template_part(
			'template-parts/global/faq-accordion',
			null,
			array(
				'title'     => __( 'سؤال‌های رایج خرید لپ‌تاپ دانشجویی', 'stocksystem' ),
				'id_prefix' => 'majors-faq',
				'items'     => array(
					array(
						'question' => __( 'لپ‌تاپ استوک برای دانشگاه مناسب است؟', 'stocksystem' ),
						'answer'   => '<p>' . esc_html__( 'بله، اگر از سری‌های تجاری باشد (Dell Latitude و Precision، HP EliteBook و ZBook، Lenovo ThinkPad). این مدل‌ها برای کار روزانهٔ چندساله ساخته شده‌اند و بدنه، کیبورد و خنک‌کنندهٔ بهتری از لپ‌تاپ نوِ هم‌قیمت دارند. ما هر دستگاه را پیش از ارسال تست می‌کنیم و نتیجه را در برگهٔ تست همراه دستگاه می‌آوریم.', 'stocksystem' ) . '</p>',
					),
					array(
						'question' => __( 'رم ۸ گیگ کافی است یا ۱۶ گیگ بگیرم؟', 'stocksystem' ),
						'answer'   => '<p>' . esc_html__( 'برای حسابداری، علوم پزشکی و علوم انسانی ۸ گیگ کافی است. برای برنامه‌نویسی، MATLAB، اتوکد و نرم‌افزارهای مهندسی ۱۶ گیگ بگیرید؛ و برای رندر و پروژه‌های سه‌بعدی بزرگ ۳۲ گیگ.', 'stocksystem' ) . '</p>',
					),
					array(
						'question' => __( 'برای چهار سال دانشگاه و بعد از آن چه بخرم؟', 'stocksystem' ),
						'answer'   => '<p>' . esc_html__( 'یک پله بالاتر از نیاز امروزتان: اگر رشته‌تان ۸ گیگ رم می‌خواهد، دستگاهی بگیرید که رمش تا ۱۶ گیگ قابل ارتقا باشد، و پردازندهٔ نسل ۸ به بالا. این‌طور تا ارشد هم جواب می‌دهد.', 'stocksystem' ) . '</p>',
					),
					array(
						'question' => __( 'برای ترید و بازار سرمایه چه لپ‌تاپی لازم است؟', 'stocksystem' ),
						'answer'   => '<p>' . esc_html__( 'ترید به قدرت زیادی نیاز ندارد؛ Core i5 نسل ۸ به بالا، رم ۸ تا ۱۶ گیگ و SSD کافی است. اگر چند نمودار هم‌زمان باز می‌کنید، دستگاهی با خروجی برای مانیتور دوم انتخاب کنید.', 'stocksystem' ) . '</p>',
					),
					array(
						'question' => __( 'گارانتی دستگاه‌ها چطور است؟', 'stocksystem' ),
						'answer'   => '<p>' . esc_html( sprintf( /* translators: %s: warranty text */ __( 'همهٔ دستگاه‌ها از روز تحویل %s دارند، پیش از ارسال تست می‌شوند و تا ۷ روز پس از تحویل هم می‌توانید از خرید انصراف دهید.', 'stocksystem' ), stocksystem_business( 'warranty_text' ) ) ) . '</p>',
					),
				),
			)
		);
		?>
	</div>
</article>

<?php
get_footer();
