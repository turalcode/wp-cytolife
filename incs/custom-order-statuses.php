<?php

// 1. Регистрируем новый статус заказа (слаг: wc-in-progress)
add_action('init', function () {
    register_post_status('wc-in-progress', array(
        'label'                     => 'В работе',
        'public'                    => true,
        'exclude_from_search'       => false,
        'show_in_admin_all_list'    => true,
        'show_in_admin_status_list' => true,
        'label_count'               => _n_noop('В работе <span class="count">(%s)</span>', 'В работе <span class="count">(%s)</span>')
    ));
});

// 2. Добавляем статус в список статусов WooCommerce и плагина ITGALAXY
add_filter('wc_order_statuses', function ($order_statuses) {
    $new_statuses = array();
    foreach ($order_statuses as $key => $status) {
        $new_statuses[$key] = $status;
        if ('wc-processing' === $key) {
            $new_statuses['wc-in-progress'] = 'В работе';
        }
    }
    return $new_statuses;
});

// 3. Считаем этот статус оплаченным (WooCommerce сам выдаст права при переходе в него)
add_filter('woocommerce_order_is_paid_statuses', function ($statuses) {
    if (!in_array('in-progress', $statuses, true)) {
        $statuses[] = 'in-progress';
    }
    return $statuses;
}, 99);

// 4. Разрешаем доступ к скачиванию файлов в личном кабинете
add_filter('woocommerce_order_is_download_permitted', function ($permitted, $order) {
    if ($order instanceof WC_Order && $order->has_status('in-progress')) {
        return true;
    }
    return $permitted;
}, 10, 2);

// 5. Страховка: выдаём права при обновлении позиций заказа, ТОЛЬКО если они ещё не выданы ($force = false)
add_action('woocommerce_saved_order_items', function ($order_id) {
    $order = wc_get_order($order_id);
    if ($order && $order->has_status(array('processing', 'in-progress', 'completed'))) {
        wc_downloadable_product_permissions($order_id, false);
    }
}, 20);
