<?php defined('ABSPATH') || exit; ?>

<div class="container">
	<?php do_action('woocommerce_before_cart'); ?>
</div>

<section class="cart section wishlist-js">
	<div class="container">
		<div class="cl-msg cl-error-msg cl-msg-min-order-amount">Минимальная сумма заказа <?php echo CYTOLIFE_MIN_ORDER_AMOUNT; ?> &#8381;</div>

		<div class="row">
			<div class="col-lg-8 col-md-7">
				<form class="woocommerce-cart-form" action="<?php echo esc_url(wc_get_cart_url()); ?>" method="post">
					<?php do_action('woocommerce_before_cart_table'); ?>
					<h1 class="cart__title">Ваш заказ</h1>

					<div class="cart-product__list shop_table shop_table_responsive cart woocommerce-cart-form__contents">
						<?php do_action('woocommerce_before_cart_contents'); ?>

						<?php
						foreach (WC()->cart->get_cart() as $cart_item_key => $cart_item) {
							// Если товар разрешено покупать медикам и пользователь при этом НЕ является медиком
							$is_product_not_fit_role = get_field('product_ismedic', $cart_item['product_id']) && !CYTOLIFE_IS_MEDIC;

							// Если товар разрешено покупать косметологам и пользователь является косметологом
							if (get_field('product_iscst', $cart_item['product_id']) && CYTOLIFE_IS_CST) {
								$is_product_not_fit_role = false;
							}

							// Если товар не соотвествует роли (подмена id) он удаляется из корзины
							if ($is_product_not_fit_role) {
								WC()->cart->remove_cart_item($cart_item_key);
								break;
							}

							$_product   = apply_filters('woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key);
							$product_id = apply_filters('woocommerce_cart_item_product_id', $cart_item['product_id'], $cart_item, $cart_item_key);
							$product_name = apply_filters('woocommerce_cart_item_name', $_product->get_name(), $cart_item, $cart_item_key);


							if ($_product && $_product->exists() && $cart_item['quantity'] > 0 && apply_filters('woocommerce_cart_item_visible', true, $cart_item, $cart_item_key)) {
								$product_permalink = apply_filters('woocommerce_cart_item_permalink', $_product->is_visible() ? $_product->get_permalink($cart_item) : '', $cart_item, $cart_item_key);
						?>
								<div class="cart-product ajax-loader-parent-js woocommerce-cart-form__cart-item <?php echo esc_attr(apply_filters('woocommerce_cart_item_class', 'cart_item', $cart_item, $cart_item_key)); ?>">
									<div class="cart-product__info">
										<?php
										$thumbnail = apply_filters('woocommerce_cart_item_thumbnail', $_product->get_image(), $cart_item, $cart_item_key);

										if (! $product_permalink) {
											echo $thumbnail;
										} else {
											printf('<a href="%s">%s</a>', esc_url($product_permalink), $thumbnail);
										}
										?>

										<div class="cart-product__info-text">
											<div class="cart-product__article">Артикул: <?php echo $_product->get_sku(); ?></div>

											<?php
											if (! $product_permalink) {
												echo wp_kses_post($product_name . '&nbsp;');
											} else {
												echo wp_kses_post(apply_filters('woocommerce_cart_item_name', sprintf('<a href="%s">%s</a>', esc_url($product_permalink), $_product->get_name()), $cart_item, $cart_item_key));
											}

											do_action('woocommerce_after_cart_item_name', $cart_item, $cart_item_key);

											echo wc_get_formatted_cart_item_data($cart_item);

											if ($_product->backorders_require_notification() && $_product->is_on_backorder($cart_item['quantity'])) {
												echo wp_kses_post(apply_filters('woocommerce_cart_item_backorder_notification', '<p class="backorder_notification">' . esc_html__('Available on backorder', 'woocommerce') . '</p>', $product_id));
											}
											?>
										</div>
									</div>

									<div class="cart-product__quantity product-quantity-js product-quantity" data-title="<?php esc_attr_e('Quantity', 'woocommerce'); ?>">
										<?php
										if ($_product->is_sold_individually()) {
											$min_quantity = 1;
											$max_quantity = 1;
										} else {
											$min_quantity = 1;
											$max_quantity = $_product->get_max_purchase_quantity();
										}

										$product_quantity = woocommerce_quantity_input(
											array(
												'input_name'   => "cart[{$cart_item_key}][qty]",
												'input_value'  => $cart_item['quantity'],
												'max_value'    => $max_quantity,
												'min_value'    => $min_quantity,
												'product_name' => $product_name,
											),
											$_product,
											false
										);

										if ($_product->is_virtual() || $_product->is_downloadable()) {
											$product_quantity = '1';
										}

										echo apply_filters('woocommerce_cart_item_quantity', $product_quantity, $cart_item_key, $cart_item);
										?>
									</div>

									<div class="product-price" data-title="<?php esc_attr_e('Price', 'woocommerce'); ?>">
										<?php
										echo apply_filters('woocommerce_cart_item_price', WC()->cart->get_product_price($_product), $cart_item, $cart_item_key);
										?>
									</div>

									<div class="product-remove">
										<?php
										echo apply_filters(
											'woocommerce_cart_item_remove_link',
											sprintf(
												'<a role="button" href="%s" class="product-cart__trash button-reset remove" aria-label="%s" data-product_id="%s" data-product_sku="%s">
													<svg class="icon">
														<use href="#icon-trash"></use>
													</svg>
												</a>',
												esc_url(wc_get_cart_remove_url($cart_item_key)),
												esc_attr(sprintf(__('Remove %s from cart', 'woocommerce'), wp_strip_all_tags($product_name))),
												esc_attr($product_id),
												esc_attr($_product->get_sku())
											),
											$cart_item_key
										);
										?>
									</div>

									<button class="products__item-like button-reset wishlist-icon-js <?php echo cytolife_is_wishlist($product_id) ? 'active' : '' ?>" data-id="<?php echo $product_id; ?>">
										<svg class="icon">
											<use href="#icon-heart"></use>
										</svg>
									</button>

									<div class="ajax-loader">
										<img src="<?php echo get_template_directory_uri(); ?>/assets/images/spinner.svg" alt="Анимация загрузки">
									</div>
								</div>
						<?php
							}
						}
						?>

						<?php do_action('woocommerce_cart_contents'); ?>

						<button type="submit" class="d-none button<?php echo esc_attr(wc_wp_theme_get_element_class_name('button') ? ' ' . wc_wp_theme_get_element_class_name('button') : ''); ?>" name="update_cart" value="<?php esc_attr_e('Update cart', 'woocommerce'); ?>"><?php esc_html_e('Update cart', 'woocommerce'); ?></button>

						<?php do_action('woocommerce_cart_actions'); ?>
						<?php wp_nonce_field('woocommerce-cart', 'woocommerce-cart-nonce'); ?>
						<?php do_action('woocommerce_after_cart_contents'); ?>
					</div>

					<?php do_action('woocommerce_after_cart_table'); ?>
				</form>
			</div>

			<div class="col-lg-4 col-md-5">
				<?php woocommerce_cart_totals(); ?>
			</div>
		</div>
	</div>
</section>

<section class="products section">
	<div class="container">
		<?php do_action('woocommerce_before_cart_collaterals'); ?>

		<div class="cart-collaterals">
			<?php do_action('woocommerce_cart_collaterals'); ?>
		</div>
	</div>
</section>

<?php do_action('woocommerce_after_cart'); ?>