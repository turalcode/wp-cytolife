<?php

if (!defined('ABSPATH')) {
	exit;
}

/** @var array $downloads */

// 1. Собираем ID всех купленных товаров из $downloads и прогреваем кэш одним запросом
$bought_ids = array();

if (!empty($downloads) && is_array($downloads)) {
	$bought_ids = array_unique(array_filter(wp_list_pluck($downloads, 'product_id')));

	if (!empty($bought_ids)) {
		_prime_post_caches($bought_ids);
	}
}
?>

<section class="downloads dl-js">
	<p>Обучающие материалы, которые Вы приобрели.</p>

	<div class="downloads-list">
		<?php foreach (array_reverse($downloads) as $download) : ?>
			<?php $product = wc_get_product($download['product_id']); ?>

			<?php if (!$product) continue; ?>

			<?php get_template_part('parts/downloads', 'item', array(
				'cls'      => '',
				'image'    => $product->get_image('woocommerce_thumbnail'),
				'icon'     => '<svg class="icon icon-play"><use href="#icon-play"></use></svg>',
				'title'    => $product->get_name(),
				'descr'    => $product->get_description(),
				'url'      => $download['file']['file'] ?? '',
				'cart_url' => $product->add_to_cart_url(),
				'is_bought' => in_array($product->get_id(), $bought_ids)
			)); ?>
		<?php endforeach; ?>
	</div>

	<?php
	// Выводим остальные (некупленные) видео только на вкладке «Загрузки» в личном кабинете
	if (is_wc_endpoint_url('downloads')) :
		$downloads_other = wc_get_products(array(
			'limit'        => -1,
			'status'       => 'publish',
			'downloadable' => true,
			'return'       => 'objects',
			'exclude'      => $bought_ids,
		));
	?>

		<?php if (!empty($downloads_other)) : ?>
			<h2 class="downloads-title">Новые видео</h2>

			<div class="downloads-list dl-products-js">
				<?php foreach ($downloads_other as $product) : ?>
					<?php get_template_part('parts/downloads', 'item', array(
						'cls'      => 'd-none',
						'image'    => $product->get_image('woocommerce_thumbnail'),
						'icon'     => '<svg class="icon"><use href="#icon-lock"></use></svg>',
						'title'    => $product->get_name(),
						'descr'    => $product->get_description(),
						'url'      => '',
						'cart_url' => $product->add_to_cart_url(),
						'is_bought' => false
					)); ?>
				<?php endforeach; ?>
			</div>

			<button class="button button-reset downloads-btn dl-button-more-js d-none">Другие видео
				<svg class="icon">
					<use href="#icon-arrow-down"></use>
				</svg>
			</button>
		<?php endif; ?>
	<?php endif; ?>
</section>