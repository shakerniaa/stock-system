<?php
/**
 * Template Name: لپ‌تاپ دانشجویی (رشته‌ها)
 *
 * The hub (pick your major) and, on a child page with _ss_major, that
 * major's page (pick your budget, see three machines). Logic in
 * inc/student-laptops.php, text in inc/student-laptops-content.php,
 * motion in assets/js/student-laptops.js.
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

/** Step dots: 1 major, 2 budget, 3 picks. */
$steps = function ( $current ) use ( $hub_url ) {
	$labels = array(
		1 => __( 'رشته', 'stocksystem' ),
		2 => __( 'بودجه', 'stocksystem' ),
		3 => __( 'پیشنهاد', 'stocksystem' ),
	);
	echo '<ol class="majors-steps" data-majors-steps>';
	foreach ( $labels as $n => $label ) {
		$state = $n < $current ? 'is-done' : ( $n === $current ? 'is-current' : '' );
		$inner = '<span class="majors-steps__dot" aria-hidden="true">' . ( $n < $current ? '✓' : esc_html( number_format_i18n( $n ) ) ) . '</span>' . esc_html( $label );
		echo '<li class="' . esc_attr( $state ) . '"' . ( $n === $current ? ' aria-current="step"' : '' ) . '>';
		echo 1 === $n && $n < $current ? '<a href="' . esc_url( $hub_url ) . '">' . $inner . '</a>' : $inner; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts.
		echo '</li>';
	}
	echo '</ol>';
};

$reading = stocksystem_majors_reading();

/** «بیشتر بخوانید»: our blog posts on the subject. */
$read_more = function () use ( $reading ) {
	if ( ! $reading ) {
		return;
	}
	echo '<section class="container majors__read" data-reveal><h2>' . esc_html__( 'بیشتر بخوانید', 'stocksystem' ) . '</h2><div class="majors__read-list">';
	foreach ( $reading as $post ) {
		echo '<a class="majors-read" href="' . esc_url( $post['url'] ) . '"><span class="majors-read__title">' . esc_html( $post['title'] ) . '</span>';
		if ( $post['excerpt'] ) {
			echo '<span class="majors-read__text">' . esc_html( $post['excerpt'] ) . '</span>';
		}
		echo '<span class="majors-read__go">' . esc_html__( 'خواندن مقاله', 'stocksystem' ) . ' <span aria-hidden="true">←</span></span></a>';
	}
	echo '</div></section>';
};


get_header();
?>

<div class="majors" data-majors-root>

<?php if ( ! $key ) : ?>

	<header class="majors-hero">
		<div class="container">
			<nav class="page-crumb majors-hero__crumb" aria-label="<?php esc_attr_e( 'مسیر', 'stocksystem' ); ?>">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'خانه', 'stocksystem' ); ?></a>
				<span>/</span>
				<span><?php esc_html_e( 'لپ‌تاپ دانشجویی', 'stocksystem' ); ?></span>
			</nav>
			<p class="majors-hero__kicker"><?php echo esc_html( sprintf( /* translators: %s: month */ __( 'راهنمای خرید · %s', 'stocksystem' ), stocksystem_majors_month() ) ); ?></p>
			<h1><?php esc_html_e( 'لپ‌تاپ دانشجویی مناسب رشتهٔ شما', 'stocksystem' ); ?></h1>
			<p class="majors-hero__lead"><?php esc_html_e( 'رشته و بودجه‌تان را انتخاب کنید تا از بین لپ‌تاپ‌هایی که همین حالا موجود داریم، سه پیشنهاد مناسب ببینید.', 'stocksystem' ); ?></p>
			<?php $steps( 1 ); ?>
		</div>
	</header>

	<section class="container majors-panel">
		<h2 class="majors__step-title"><?php esc_html_e( 'در چه رشته‌ای درس می‌خوانید؟', 'stocksystem' ); ?></h2>
		<div class="majors-tiles">
			<?php $i = 0; ?>
			<?php foreach ( $majors as $k => $major ) : ?>
				<?php $url = stocksystem_majors_url( $k ); ?>
				<?php if ( $url ) : ?>
					<a class="majors-tile" data-track="majors_tile" href="<?php echo esc_url( $url ); ?>" style="<?php echo esc_attr( '--i:' . $i++ ); ?>">
						<span class="majors-tile__icon"><?php echo stocksystem_majors_icon( $major['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- fixed SVG. ?></span>
						<span class="majors-tile__label"><?php echo esc_html( $major['label'] ); ?></span>
						<span class="majors-tile__from"><?php echo esc_html( stocksystem_majors_from_price( $k ) ); ?></span>
						<span class="majors-tile__go" aria-hidden="true">←</span>
					</a>
				<?php endif; ?>
			<?php endforeach; ?>
			<a class="majors-tile majors-tile--other" href="<?php echo esc_url( home_url( '/guide/' ) ); ?>" data-ss-assist-open="" style="<?php echo esc_attr( '--i:' . $i ); ?>">
				<span class="majors-tile__icon"><?php echo stocksystem_majors_icon( 'chat' ); // phpcs:ignore WordPress.Security.EscapeOutput -- fixed SVG. ?></span>
				<span class="majors-tile__label"><?php esc_html_e( 'رشتهٔ دیگری دارید؟', 'stocksystem' ); ?></span>
				<span class="majors-tile__from"><?php esc_html_e( 'از مشاور بپرسید', 'stocksystem' ); ?></span>
				<span class="majors-tile__go" aria-hidden="true">←</span>
			</a>
		</div>
	</section>

	<?php echo stocksystem_majors_how_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside. ?>

	<section class="container majors__content" data-reveal>
		<h2><?php esc_html_e( 'لپ‌تاپ دانشجویی خوب چه ویژگی‌هایی دارد؟', 'stocksystem' ); ?></h2>
		<ul class="majors__need">
			<li><strong><?php esc_html_e( 'حافظهٔ SSD:', 'stocksystem' ); ?></strong> <?php esc_html_e( 'بیشترین تأثیر را در سرعت کار روزمره دارد، از روشن شدن ویندوز تا باز شدن فایل‌ها.', 'stocksystem' ); ?></li>
			<li><strong><?php esc_html_e( 'پردازنده:', 'stocksystem' ); ?></strong> <?php esc_html_e( 'Core i5 از نسل ۸ به بعد برای بیشتر رشته‌ها کافی است. رشته‌های مهندسی و طراحی پردازندهٔ قوی‌تری لازم دارند.', 'stocksystem' ); ?></li>
			<li><strong><?php esc_html_e( 'رم:', 'stocksystem' ); ?></strong> <?php esc_html_e( '۸ گیگ برای بیشتر رشته‌ها، و ۱۶ گیگ برای کامپیوتر، مهندسی و طراحی.', 'stocksystem' ); ?></li>
			<li><strong><?php esc_html_e( 'کارت گرافیک:', 'stocksystem' ); ?></strong> <?php esc_html_e( 'فقط عمران، معماری، مکانیک و طراحی سه‌بعدی به کارت گرافیک مجزا نیاز دارند.', 'stocksystem' ); ?></li>
			<li><strong><?php esc_html_e( 'بدنه و کیبورد:', 'stocksystem' ); ?></strong> <?php esc_html_e( 'لپ‌تاپ دانشجو هر روز جابه‌جا می‌شود و ساعت‌ها با آن تایپ می‌کنید، پس بدنهٔ محکم و کیبورد راحت مهم است.', 'stocksystem' ); ?></li>
		</ul>
		<p><?php esc_html_e( 'به همین دلیل لپ‌تاپ‌های تجاری استوک گزینهٔ خوبی برای دانشجوها هستند؛ مدل‌هایی مثل Dell Latitude، HP EliteBook، Lenovo ThinkPad و ورک‌استیشن‌های Precision و ZBook. با پول یک لپ‌تاپ نوِ ارزان، لپ‌تاپی می‌خرید که برای کار حرفه‌ای ساخته شده است. پیشنهادهای این صفحه هر بار از موجودی همان روز انتخاب می‌شوند، پس هرچه می‌بینید واقعاً موجود است.', 'stocksystem' ); ?></p>
		<?php if ( $reading ) : ?>
			<p><?php esc_html_e( 'اگر هنوز مطمئن نیستید چه دستگاهی به کارتان می‌آید، مقالهٔ', 'stocksystem' ); ?> <a href="<?php echo esc_url( $reading[0]['url'] ); ?>"><?php echo esc_html( $reading[0]['title'] ); ?></a> <?php esc_html_e( 'را بخوانید؛ آنجا لپ‌تاپ، آیمک و مینی‌کیس را برای هر نوع کار کنار هم گذاشته‌ایم.', 'stocksystem' ); ?></p>
		<?php endif; ?>
	</section>

	<?php $read_more(); ?>

	<div class="container majors__faq" data-reveal>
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

<?php else : ?>
	<?php
	$major  = $majors[ $key ];
	$budget = stocksystem_majors_requested_budget();
	$res    = stocksystem_majors_pick( $key, $budget );
	$h1     = sprintf( /* translators: %s: major */ __( 'لپ‌تاپ مناسب رشتهٔ %s', 'stocksystem' ), $major['name'] );
	$subs   = array(
		80  => __( 'اقتصادی', 'stocksystem' ),
		120 => __( 'متعادل', 'stocksystem' ),
		200 => __( 'حرفه‌ای', 'stocksystem' ),
		-1  => __( 'بهترین موجود', 'stocksystem' ),
	);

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

	/** «پردازنده: …» → bold lead-in. */
	$lead_in = function ( $line ) {
		$parts = explode( ': ', $line, 2 );
		return 2 === count( $parts ) ? '<strong>' . esc_html( $parts[0] ) . ':</strong> ' . esc_html( $parts[1] ) : esc_html( $line );
	};
	?>
	<header class="majors-hero majors-hero--major">
		<div class="container">
			<nav class="page-crumb majors-hero__crumb" aria-label="<?php esc_attr_e( 'مسیر', 'stocksystem' ); ?>">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'خانه', 'stocksystem' ); ?></a>
				<span>/</span>
				<a href="<?php echo esc_url( $hub_url ); ?>"><?php esc_html_e( 'لپ‌تاپ دانشجویی', 'stocksystem' ); ?></a>
				<span>/</span>
				<span><?php echo esc_html( $major['name'] ); ?></span>
			</nav>
			<div class="majors-hero__head">
				<span class="majors-hero__icon"><?php echo stocksystem_majors_icon( $major['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- fixed SVG. ?></span>
				<div>
					<h1><?php echo esc_html( $h1 ); ?></h1>
					<p class="majors-hero__lead"><?php echo esc_html( sprintf( /* translators: %s: related majors */ __( 'دانشجوی %s هستید؟ همین پیشنهادها برای شما هم مناسب است.', 'stocksystem' ), $major['also'] ) ); ?></p>
				</div>
			</div>
			<?php $steps( $budget ? 3 : 2 ); ?>
		</div>
	</header>

	<section class="container majors-panel">
		<h2 class="majors__step-title"><?php esc_html_e( 'بودجه‌تان حدوداً چقدر است؟', 'stocksystem' ); ?></h2>
		<div class="majors-budget" data-majors-budget role="group" aria-label="<?php esc_attr_e( 'بودجه', 'stocksystem' ); ?>">
			<?php foreach ( stocksystem_majors_budgets() as $value => $label ) : ?>
				<button type="button" data-track="majors_budget" data-budget="<?php echo esc_attr( $value ); ?>" aria-pressed="<?php echo $value === $budget ? 'true' : 'false'; ?>">
					<span class="majors-budget__radio" aria-hidden="true"></span>
					<span class="majors-budget__text">
						<span class="majors-budget__label"><?php echo esc_html( $label ); ?></span>
						<span class="majors-budget__sub"><?php echo esc_html( $subs[ $value ] ); ?></span>
					</span>
				</button>
			<?php endforeach; ?>
		</div>
		<p class="majors__updated"><span class="majors__live" aria-hidden="true"></span><?php echo esc_html( sprintf( /* translators: %s: month */ __( 'فقط لپ‌تاپ‌های موجود · %s', 'stocksystem' ), stocksystem_majors_month() ) ); ?></p>

		<div class="majors__picks" id="majors-picks" data-majors-picks aria-live="polite">
			<?php echo stocksystem_majors_picks_html( $res ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside. ?>
		</div>

		<div class="majors__actions">
			<button type="button" class="majors-action" data-track="majors_share" data-majors-share data-title="<?php echo esc_attr( $h1 ); ?>">
				<span class="majors-action__icon"><?php echo stocksystem_majors_icon( 'share' ); // phpcs:ignore WordPress.Security.EscapeOutput -- fixed SVG. ?></span>
				<span data-majors-share-text><?php esc_html_e( 'فرستادن برای هم‌کلاسی‌ها', 'stocksystem' ); ?></span>
			</button>
			<a class="majors-action" href="<?php echo esc_url( home_url( '/guide/' ) ); ?>" data-ss-assist-open="">
				<span class="majors-action__icon"><?php echo stocksystem_majors_icon( 'chat' ); // phpcs:ignore WordPress.Security.EscapeOutput -- fixed SVG. ?></span>
				<span><?php esc_html_e( 'سؤال دارید؟ از مشاور بپرسید', 'stocksystem' ); ?></span>
			</a>
		</div>
	</section>

	<?php echo stocksystem_majors_how_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside. ?>

	<section class="container majors__content" data-reveal>
		<p class="majors__lead"><?php echo esc_html( $major['intro'] ); ?></p>
		<?php if ( $reading ) : ?>
			<p class="majors__see"><?php esc_html_e( 'برای مقایسهٔ کامل‌تر، مقالهٔ', 'stocksystem' ); ?> <a href="<?php echo esc_url( $reading[0]['url'] ); ?>"><?php echo esc_html( $reading[0]['title'] ); ?></a> <?php esc_html_e( 'را هم ببینید.', 'stocksystem' ); ?></p>
		<?php endif; ?>

		<h2><?php echo esc_html( sprintf( /* translators: %s: major */ __( 'لپ‌تاپ رشتهٔ %s چه مشخصاتی لازم دارد؟', 'stocksystem' ), $major['name'] ) ); ?></h2>
		<ul class="majors__need">
			<?php foreach ( $major['need'] as $line ) : ?>
				<li><?php echo $lead_in( $line ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside. ?></li>
			<?php endforeach; ?>
		</ul>

		<h2><?php esc_html_e( 'برای هر کار چه سیستمی لازم است؟', 'stocksystem' ); ?></h2>
		<dl class="majors__apps">
			<?php foreach ( $major['apps'] as $app ) : ?>
				<div><dt><?php echo esc_html( $app[0] ); ?></dt><dd><?php echo esc_html( $app[1] ); ?></dd></div>
			<?php endforeach; ?>
		</dl>
		<?php if ( ! empty( $major['sources'] ) ) : ?>
			<p class="majors__sources">
				<?php esc_html_e( 'حداقل‌های رسمی هر نرم‌افزار در سایت سازنده‌اش:', 'stocksystem' ); ?>
				<?php
				$links = array();
				foreach ( $major['sources'] as $source ) {
					$links[] = '<a href="' . esc_url( $source[1] ) . '" target="_blank" rel="noopener" data-track="majors_source" lang="en" dir="ltr">' . esc_html( $source[0] ) . '</a>';
				}
				echo implode( '، ', $links ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
				?>
			</p>
		<?php endif; ?>

		<h2><?php esc_html_e( 'با هر بودجه چه لپ‌تاپی می‌شود خرید؟', 'stocksystem' ); ?></h2>
		<ol class="majors__tiers">
			<?php foreach ( stocksystem_majors_tiers( $key ) as $tier ) : ?>
				<li>
					<?php if ( $tier['head'] ) : ?>
						<strong><?php echo esc_html( $tier['head'] ); ?></strong>
					<?php endif; ?>
					<span><?php echo esc_html( $tier['text'] ); ?></span>
					<?php if ( null !== $tier['count'] ) : ?>
						<span class="majors__tier-live">
							<?php if ( $tier['count'] ) : ?>
								<span class="majors__live" aria-hidden="true"></span>
								<?php echo esc_html( sprintf( /* translators: 1: number of models, 2: price */ __( 'الان %1$s مدل در این بازه موجود است، از %2$s', 'stocksystem' ), stocksystem_to_persian_digits( $tier['count'] ), stocksystem_guide_money_short( $tier['from'] ) ) ); ?>
								<?php if ( $tier['budget'] ) : ?>
									<a data-track="majors_tier" href="<?php echo esc_url( add_query_arg( 'budget', $tier['budget'], get_permalink() ) . '#majors-picks' ); ?>"><?php esc_html_e( 'دیدن پیشنهادها', 'stocksystem' ); ?></a>
								<?php endif; ?>
							<?php else : ?>
								<?php esc_html_e( 'فعلاً در این بازه لپ‌تاپ مناسبی موجود نداریم.', 'stocksystem' ); ?>
							<?php endif; ?>
						</span>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ol>
	</section>

	<?php $read_more(); ?>

	<div class="container majors__faq" data-reveal>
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

	<nav class="container majors__others" aria-label="<?php esc_attr_e( 'رشته‌های دیگر', 'stocksystem' ); ?>" data-reveal>
		<h2><?php esc_html_e( 'رشته‌های دیگر', 'stocksystem' ); ?></h2>
		<div class="majors__others-list">
			<?php foreach ( $majors as $k => $other ) : ?>
				<?php $url = $k !== $key ? stocksystem_majors_url( $k ) : ''; ?>
				<?php if ( $url ) : ?>
					<a href="<?php echo esc_url( $url ); ?>"><span class="majors__others-icon"><?php echo stocksystem_majors_icon( $other['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- fixed SVG. ?></span><?php echo esc_html( $other['label'] ); ?></a>
				<?php endif; ?>
			<?php endforeach; ?>
		</div>
	</nav>

	<?php if ( $items ) : ?>
		<script type="application/ld+json"><?php echo wp_json_encode( array( '@context' => 'https://schema.org', '@type' => 'ItemList', 'name' => $h1, 'itemListElement' => $items ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); ?></script>
	<?php endif; ?>

<?php endif; ?>

</div>

<?php
get_footer();
