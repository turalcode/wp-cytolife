<?php

if (! defined('ABSPATH')) {
	exit;
}

$downloads = WC()->customer->get_downloadable_products();
$has_downloads = (bool) $downloads;

do_action('woocommerce_before_account_downloads', $has_downloads);
?>

<?php if ($has_downloads) : ?>
	<?php do_action('woocommerce_before_available_downloads'); ?>
	<?php do_action('woocommerce_available_downloads', $downloads); ?>
	<?php do_action('woocommerce_after_available_downloads'); ?>
<?php else : ?>
	<section class="downloads dl-js">
		<div class="downloads-list dl-products-js">
			<?php
			// Получаем сразу готовые объекты WC_Product
			$downloadable_products = wc_get_products(array(
				'limit'        => -1,
				'status'       => 'publish',
				'downloadable' => true,
			));
			?>

			<?php if (!empty($downloadable_products)) : ?>
				<?php foreach ($downloadable_products as $product) : ?>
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
			<?php endif; ?>
		</div>

		<button class="button button-reset downloads-btn dl-button-more-js d-none">Другие видео
			<svg class="icon">
				<use href="#icon-arrow-down"></use>
			</svg>
		</button>
	</section>
<?php endif; ?>

<?php do_action('woocommerce_after_account_downloads', $has_downloads); ?>