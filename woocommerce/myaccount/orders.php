<?php

defined('ABSPATH') || exit;

do_action('woocommerce_before_account_orders', $has_orders); ?>

<?php if ($has_orders) : ?>
	<section class="account-orders">
		<div class="account-orders-list">
			<?php foreach ($customer_orders->orders as $customer_order) : ?>
				<?php
				// Не выводим заказы со статусом отличным от "processing, in-progress, completed, cancelled"
				if ($customer_order->has_status(array(CYTOLIFE_PENDING, CYTOLIFE_REFUNDED, CYTOLIFE_FAILED, CYTOLIFE_CHECKOUT_DRAFT, CYTOLIFE_ON_HOLD))) {
					continue;
				}

				$is_has_not_actual_products = false;

				foreach ($customer_order->get_items() as $item) {
					// Пытаемся получить живой объект продукта
					$product = $item->get_product();
					// Если хоть один товар НЕ существует в базе
					if (!$product || !is_a($product, 'WC_Product')) {
						$is_has_not_actual_products = true;
						break; // Достаточно найти хотя бы один актуальный товар
					}
				}

				// Если хоть один товар НЕ существует в базе
				if ($is_has_not_actual_products) {
					continue;
				}

				$order_status = '';
				$order_status_cls = '';

				if ($customer_order->has_status(array(CYTOLIFE_PROCESSING, CYTOLIFE_IN_PROGRESS))) {
					$order_status = 'В&nbsp;обработке';
					$order_status_cls = CYTOLIFE_PROCESSING;
				} else if ($customer_order->has_status(array(CYTOLIFE_COMPLETED))) {
					$order_status = 'Выполнен';
					$order_status_cls = CYTOLIFE_COMPLETED;
				} else if ($customer_order->has_status(array(CYTOLIFE_CANCELLED))) {
					$order_status = 'Отменен';
					$order_status_cls = CYTOLIFE_CANCELLED;
				}
				?>

				<?php $order = wc_get_order($customer_order); ?>
				<?php $item_count = $order->get_item_count() - $order->get_item_count_refunded(); ?>
				<?php $actions = wc_get_account_orders_actions($order); ?>

				<div class="account-orders-list-item">
					<div class="account-orders-list-item-col">
						<div>
							<div>Заказ №:&nbsp;<?php echo $order->get_order_number(); ?></div>
						</div>
						<div><time datetime="<?php echo esc_attr($order->get_date_created()->date('c')); ?>"><?php echo esc_html(wc_format_datetime($order->get_date_created())); ?></time></div>
						<div class="account-orders-list-item-desktop">
							<div class="account-orders-status <?php echo $order_status_cls; ?>">
								<span></span>
								<?php echo $order_status; ?>
							</div>
						</div>
						<div class="account-orders-list-item-mob">
							<div><?php echo $order->get_formatted_order_total(); ?></div>
						</div>
					</div>
					<!-- /account-orders-list-item-col -->

					<div class="account-orders-list-item-col">
						<div class="account-orders-list-item-mob">
							<div class="account-orders-status <?php echo $order->get_status(); ?>">
								<span></span>
								<?php echo esc_html(wc_get_order_status_name($order->get_status())); ?>
							</div>
						</div>
						<div class="account-orders-list-item-desktop">
							<div><?php echo $order->get_formatted_order_total(); ?></div>
						</div>
						<div>
							<a class="button-light button-light--account-orders" href="<?php echo esc_url($actions['view']['url']); ?>">Перейти
								<svg class="icon">
									<use href="#icon-arrow"></use>
								</svg>
							</a>
						</div>
					</div>
					<!-- /account-orders-list-item-col -->
				</div>
				<!-- /account-orders-list-item -->
			<?php endforeach; ?>
		</div>
		<!-- /account-orders-list -->
	</section>

	<?php do_action('woocommerce_before_account_orders_pagination'); ?>

	<?php if (1 < $customer_orders->max_num_pages) : ?>
		<div class="account-orders-pagination">
			<?php if (1 !== $current_page) : ?>
				<a class="prev <?php echo esc_attr($wp_button_class); ?>" href="<?php echo esc_url(wc_get_endpoint_url('orders', $current_page - 1)); ?>">
					<svg class="icon">
						<use href="#icon-arrow-right"></use>
					</svg>
					Назад
				</a>
			<?php endif; ?>

			<?php if (intval($customer_orders->max_num_pages) !== $current_page) : ?>
				<a class="next <?php echo esc_attr($wp_button_class); ?>" href="<?php echo esc_url(wc_get_endpoint_url('orders', $current_page + 1)); ?>">Далее
					<svg class="icon">
						<use href="#icon-arrow-right"></use>
					</svg>
				</a>
			<?php endif; ?>
		</div>
	<?php endif; ?>
<?php else : ?>
	<p>У вас нет заказов</p>
<?php endif; ?>

<?php do_action('woocommerce_after_account_orders', $has_orders); ?>