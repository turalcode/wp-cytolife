<?php

// 1. Отключаем стандартную пагинацию WooCommerce
remove_action('woocommerce_after_shop_loop', 'woocommerce_pagination', 10);

// 2. Выводим вашу кастомную кнопку "Загрузить еще"
add_action('woocommerce_after_shop_loop', 'my_load_more_button', 10);
function my_load_more_button()
{
    global $wp_query;

    // Если страниц больше одной, выводим кнопку
    if ($wp_query->max_num_pages > 1) {
        echo '<div class="catalog-product__more">';
        echo '<button class="button button--bg-light" id="woo-load-more" data-max-pages="' . $wp_query->max_num_pages . '" data-current-page="1">';
        echo '<span>Загрузить еще</span>'; // Обернули в span, чтобы удобно менять текст, не удаляя SVG
        echo '<svg class="icon">';
        echo '<use href="#icon-arrow-down"></use>';
        echo '</svg>';
        echo '</button>';
        echo '</div>';
    }
}

// 3. Подключаем JS-скрипт и передаем параметры текущего запроса
add_action('wp_enqueue_scripts', 'my_load_more_scripts');
function my_load_more_scripts()
{
    global $wp_query;

    // Подключаем только на страницах архивов WooCommerce (магазин, категории, теги)
    if (!is_shop() && !is_product_category() && !is_product_tag() && !is_search()) {
        return;
    }

    // wp_enqueue_script('jquery');
    wp_enqueue_script('woo-loadmore', get_stylesheet_directory_uri() . '/assets/js/load-more.js', array('jquery'), '1.0', true);

    // Важно: передаем query_vars, чтобы AJAX знал, где мы находимся (какая категория, сортировка и т.д.)
    wp_localize_script('woo-loadmore', 'woo_ajax_params', array(
        'ajaxurl'    => admin_url('admin-ajax.php'),
        'query_vars' => json_encode($wp_query->query_vars)
    ));
}

// 4. Обработчик AJAX-запроса на сервере
add_action('wp_ajax_loadmore_products', 'loadmore_products_handler');
add_action('wp_ajax_nopriv_loadmore_products', 'loadmore_products_handler');

function loadmore_products_handler()
{
    // Безопасность и проверка данных
    if (! isset($_POST['page']) || ! isset($_POST['query_vars'])) {
        wp_send_json_error('Missing data', 400);
    }

    $page = intval($_POST['page']) + 1;
    $query_vars = json_decode(stripslashes($_POST['query_vars']), true);

    // Перезаписываем параметры страницы и статуса
    $query_vars['paged'] = $page;
    $query_vars['post_status'] = 'publish';

    // Создаем запрос на основе сохраненных параметров страницы каталога
    $loop = new WP_Query($query_vars);

    if ($loop->have_posts()) :
        while ($loop->have_posts()) : $loop->the_post();
            wc_get_template_part('content', 'product');
        endwhile;
    endif;

    wp_reset_postdata();
    die;
}
