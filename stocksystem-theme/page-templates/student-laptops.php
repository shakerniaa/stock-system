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
$budget = stocksystem_majors_requested_budget();
$picks  = stocksystem_majors_picks( $budget );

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
		<p><?php esc_html_e( 'هر رشته نرم‌افزارهای خودش را دارد و لپ‌تاپ خوب یعنی لپ‌تاپی که همان‌ها را روان اجرا کند؛ نه گران‌ترین مدل. رشته و بودجه‌تان را انتخاب کنید تا ببینید چه مشخصاتی لازم دارید و کدام دستگاه‌های موجود ما با چه قیمتی برایتان مناسب‌اند. همهٔ دستگاه‌ها پیش از ارسال تست می‌شوند و گارانتی دارند.', 'stocksystem' ); ?></p>
		<nav class="majors__nav" aria-label="<?php esc_attr_e( 'رشته‌ها', 'stocksystem' ); ?>">
			<?php foreach ( $majors as $key => $major ) : ?>
				<a href="#<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $major['title'] ); ?></a>
			<?php endforeach; ?>
		</nav>
		<div class="majors__budget" data-majors-budget>
			<span class="majors__budget-label"><?php esc_html_e( 'بودجه‌تان حدوداً چقدر است؟', 'stocksystem' ); ?></span>
			<div class="majors__budget-options">
				<?php foreach ( stocksystem_majors_budgets() as $value => $label ) : ?>
					<button type="button" data-budget="<?php echo esc_attr( $value ); ?>" aria-pressed="<?php echo $value === $budget ? 'true' : 'false'; ?>"><?php echo esc_html( $label ); ?></button>
				<?php endforeach; ?>
			</div>
		</div>
	</header>

	<?php foreach ( $majors as $key => $major ) : ?>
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
				<a class="btn btn--outline majors__guide" href="<?php echo esc_url( stocksystem_majors_guide_url( $major['usage'] ) ); ?>" data-ss-assist-open=""><?php esc_html_e( 'سؤال دارید؟ از مشاور خرید بپرسید', 'stocksystem' ); ?></a>
			</div>

			<div class="majors__picks" data-majors-picks="<?php echo esc_attr( $key ); ?>" aria-live="polite">
				<?php echo stocksystem_majors_picks_html( isset( $picks[ $key ] ) ? $picks[ $key ] : array( 'products' => array() ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside. ?>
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
						'question' => __( 'خرید اقساطی دارید؟', 'stocksystem' ),
						'answer'   => '<p>' . esc_html__( 'فعلاً نه؛ فروش فقط نقدی است.', 'stocksystem' ) . '</p>',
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
