<?php
// $log_data = print_r($_FILES, true);
// file_put_contents(ABSPATH . 'cl_debug.log', $log_data . "\n", FILE_APPEND);

// СБРОС СТИЛЕЙ WOOCOMMERCE
add_filter('woocommerce_enqueue_styles', '__return_false', 10);

// Перенаправить покупателя в раздел заказы сразу после оформления заказа
add_action('template_redirect', 'cytolife_redirect_order_received_to_account');
function cytolife_redirect_order_received_to_account()
{
    // Проверяем, что открыта страница подтверждения заказа и нет оплаты существующего заказа
    if (is_wc_endpoint_url('order-received') && empty($_GET['pay_for_order'])) {
        wp_safe_redirect(wc_get_account_endpoint_url('orders'));
        exit;
    }
}

// Исключаем вывод виртуальных и загружаемых товаров при просмотре заказа в ЛК (они показаны в разделе "Обучение")
add_filter('woocommerce_order_get_items', function ($items, $order, $types) {
    // Срабатываем только на фронтенде, строго на странице просмотра заказа в ЛК
    if (is_admin() || ! is_wc_endpoint_url('view-order')) {
        return $items;
    }

    // Работаем только с товарными позициями (не трогаем доставку, налоги и купоны)
    if (! in_array('line_item', (array) $types, true)) {
        return $items;
    }

    foreach ($items as $item_id => $item) {
        if (! is_a($item, 'WC_Order_Item_Product')) {
            continue;
        }

        $product = $item->get_product();

        // Если товар виртуальный ИЛИ загружаемый — убираем его из вывода
        if ($product && ($product->is_virtual() || $product->is_downloadable())) {
            unset($items[$item_id]);
        }
    }

    return $items;
}, 10, 3);

// Получить ID товаров, которые купил клиент
function get_bought_ids()
{
    $bought_ids = array();

    if (is_user_logged_in()) {
        $user_id = get_current_user_id();

        // Получаем все оплаченные/выполненные заказы пользователя
        $customer_orders = wc_get_orders(array(
            'customer_id' => $user_id,
            'status' => array('wc-completed', 'wc-processing', 'wc-in-progress'),
            'limit' => -1,
        ));

        foreach ($customer_orders as $order) {
            foreach ($order->get_items() as $item) {
                $bought_ids[] = $item->get_product_id();
            }
        }

        // ID загружаемых товаров, которые клиент купил
        $bought_ids = array_unique($bought_ids);
    }

    return $bought_ids;
}

// После успешной оплаты заказам с виртуальными и загружаемыми товарами будет установлен статус «Обработка» вместо «Выполнен»
add_filter('woocommerce_order_item_needs_processing', '__return_true');

// Этот код переводит виртуальные и загружаемые товары в режим продажи поштучно (1 шт. за заказ) и скрывает счетчик количества на странице товара.
add_filter(
    'woocommerce_is_sold_individually',
    function ($sold_individually, $product) {
        if ($product && ($product->is_virtual() || $product->is_downloadable())) {
            return true;
        }
        return $sold_individually;
    },
    10,
    2
);

// Исключаем вывод виртуальных/загружаемых товаров в магазине, категориях, тегах и поиске
add_action('woocommerce_product_query', function ($q) {
    if (!is_admin() && $q->is_main_query() && (is_shop() || is_product_category() || is_product_tag() || is_search())) {

        $meta_query = (array) $q->get('meta_query');

        // Исключаем виртуальные товары
        $meta_query[] = array(
            'relation' => 'OR',
            array(
                'key'     => '_virtual',
                'value'   => 'yes',
                'compare' => '!=',
            ),
            array(
                'key'     => '_virtual',
                'compare' => 'NOT EXISTS',
            ),
        );

        // Исключаем загружаемые товары
        $meta_query[] = array(
            'relation' => 'OR',
            array(
                'key'     => '_downloadable',
                'value'   => 'yes',
                'compare' => '!=',
            ),
            array(
                'key'     => '_downloadable',
                'compare' => 'NOT EXISTS',
            ),
        );

        $q->set('meta_query', $meta_query);
    }
});

// При успешном добавлении в корзину виртуального или загружаемого товара автоматически делаем редирект на страницу корзины
add_filter('woocommerce_add_to_cart_redirect', function ($url) {
    // Получаем ID последнего добавленного в корзину товара
    if (!isset($_REQUEST['add-to-cart'])) {
        return $url;
    }

    $product_id = absint($_REQUEST['add-to-cart']);
    $product = wc_get_product($product_id);

    if ($product) {
        // Проверяем, является ли товар виртуальным ИЛИ загружаемым
        if ($product->is_virtual() || $product->is_downloadable()) {
            return wc_get_cart_url(); // Перенаправляем в корзину
        }
    }

    return $url; // Для обычных товаров оставляем стандартное поведение
}, 10, 1);

// Исключаем из вывода в ЛК заказы в которых содержатся виртуальные или загружаемые товары
add_filter('woocommerce_my_account_my_orders_query', function ($args) {
    // Получаем все заказы текущего пользователя
    $customer_orders = wc_get_orders(array(
        'customer' => get_current_user_id(),
        'return'   => 'ids',
        'limit'    => -1,
    ));

    $excluded_order_ids = array();

    foreach ($customer_orders as $order_id) {
        $order = wc_get_order($order_id);
        if (!$order) continue;

        $has_physical = false;

        // Проверяем товары в заказе
        foreach ($order->get_items() as $item) {
            $product = $item->get_product();

            // Если товара уже не существует или он не виртуальный/не скачиваемый
            if ($product && !$product->is_virtual() && !$product->is_downloadable()) {
                $has_physical = true;
                break; // Нам достаточно одного физического товара, чтобы оставить заказ
            }
        }

        // Если в заказе ТОЛЬКО цифровые товары, добавляем его в список исключений
        if (!$has_physical) {
            $excluded_order_ids[] = $order_id;
        }
    }

    // Если нашли заказы для исключения, передаем их в основной запрос страницы
    if (!empty($excluded_order_ids)) {
        $args['exclude'] = $excluded_order_ids;
    }

    return $args;
}, 10, 1);

// Письмо для подтверждения медицинского образования
function cl_info_check_medic_mail(String $name)
{
    $to = get_option('admin_email');
    $subject = 'Подтверждение медицинского образования';
    $users_page_url = admin_url('users.php');
    $body = '<p>Пользователь ' . $name . ' ожидает подтверждения медицинского образования на сайте <a href="' . esc_url($users_page_url) . '">Laboratory Cytolife</a>.</p>';
    $headers = array('Content-Type: text/html; charset=UTF-8');

    wp_mail($to, $subject, $body, $headers);
}

function is_category_has_visible_products(int $cat_id): bool
{
    $args = array(
        'status'             => 'publish', // Только опубликованные
        'limit'              => 1,         // Нам нужен только один, для скорости
        'return'             => 'ids',     // Возвращаем только ID, чтобы не загружать объекты товаров
        'product_category_id' => $cat_id, // ID категории
        'tax_query'            => array(
            array(
                'taxonomy' => 'product_visibility',
                'field'    => 'name',
                'terms'    => 'exclude-from-catalog',
                'operator' => 'NOT IN', // Берем только те, у которых НЕТ метки "скрыт"
            ),
        ),
        // WooCommerce автоматически исключает товары, скрытые в каталоге
    );

    $products = wc_get_products($args);

    // Если массив не пустой, значит есть хотя бы один товар
    return !empty($products);
}

// ОФОРМЛЕНИЕ ЗАКАЗА

// Блокируем переход на страницу оформления заказа если суммма заказа меньше CYTOLIFE_MIN_ORDER_AMOUNT
add_action('template_redirect', function () {
    if (is_checkout() && !is_wc_endpoint_url('order-pay') && !is_wc_endpoint_url('order-received')) {
        if (WC()->cart->get_subtotal() < CYTOLIFE_MIN_ORDER_AMOUNT) {
            wp_safe_redirect(wc_get_cart_url());
            exit;
        }
    }
}, 10);

add_filter('woocommerce_add_error', function ($error) {
    $error = str_replace('Выставление счёта ', '', $error);
    return $error;
}, 10, 1);

add_filter('woocommerce_checkout_fields', function ($fields) {
    // Безопасно удаляем (не влияют на СДЭК)
    // НЕ УДАЛЯЙТЕ: city, state, country, postcode, phone и email!
    // Плагин Woodev СДЭК использует их для передачи данных в личный кабинет.
    unset($fields['billing']['billing_company']);
    unset($fields['billing']['billing_address_2']);
    unset($fields['shipping']['shipping_company']);
    unset($fields['shipping']['shipping_address_2']);

    $fields['billing']['billing_phone']['required'] = true;

    $fields['billing']['billing_phone']['label'] = 'Телефон';
    $fields['order']['order_comments']['label'] = 'Комментарий к заказу';

    $fields['order']['order_comments']['placeholder'] = '';
    $fields['billing']['billing_address_1']['placeholder'] = 'Название улицы и номер дома';

    return $fields;
}, 10);

// Изменение кнопки на странице оформления заказа
add_filter('woocommerce_order_button_html', function ($button_html) {
    $button_text = 'Подтвердить';
    $button_html = '<button type="submit" class="button-reset button alt" name="woocommerce_checkout_place_order" id="place_order" value="' . esc_attr($button_text) . '" data-value="' . esc_attr($button_text) . '">' . esc_html($button_text) . '</button>';

    return $button_html;
}, 10);

// Удаление родительских категорий из хлебных крошек
add_filter('wpseo_breadcrumb_links', function ($links) {
    // Работаем только на странице товара
    if (is_product_category() && count($links) >= 3) {
        $home = $links[0]; // Главная
        $current = array_pop($links); // Крайняя категория

        return array($home, $current);
    }

    return $links;
});

// CONTENT PRODUCT

remove_action('woocommerce_before_shop_loop_item', 'woocommerce_template_loop_product_link_open', 10);
remove_action('woocommerce_after_shop_loop_item', 'woocommerce_template_loop_product_link_close', 5);
remove_action('woocommerce_before_shop_loop_item_title', 'woocommerce_show_product_loop_sale_flash', 10);
add_action('woocommerce_before_shop_loop_item', 'woocommerce_show_product_loop_sale_flash', 10);

remove_action('woocommerce_shop_loop_item_title', 'woocommerce_template_loop_product_title', 10);
add_action('woocommerce_shop_loop_item_title', function () {
    global $product;
    echo '<h3 class="products__item-title">
        <a href="' . $product->get_permalink() . '">' . $product->get_title() . '</a>
    </h3>';
}, 10);

// ARCHIVE PRODUCT

remove_action('woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10);
remove_action('woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10);
remove_action('woocommerce_before_main_content', 'woocommerce_breadcrumb', 20);
remove_action('woocommerce_shop_loop_header', 'woocommerce_product_taxonomy_archive_header', 10);
remove_action('woocommerce_before_shop_loop', 'woocommerce_output_all_notices', 10);
remove_action('woocommerce_before_shop_loop', 'woocommerce_result_count', 20);
remove_action('woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30);
remove_action('woocommerce_after_shop_loop', 'woocommerce_pagination', 10);
remove_action('woocommerce_sidebar', 'woocommerce_get_sidebar', 10);

// CONTENT SINGLE PRODUCT

remove_action('woocommerce_before_single_product', 'woocommerce_output_all_notices', 10);
remove_action('woocommerce_before_single_product_summary', 'woocommerce_show_product_sale_flash', 10);
remove_action('woocommerce_before_single_product_summary', 'woocommerce_show_product_images', 20);
add_filter('wc_add_to_cart_message_html', '__return_null', 10);

// CONTENT PRODUCT - ВЫВОД ЦЕНЫ В КАРТОЧКЕ ТОВАРА ПО УСЛОВИЮ

remove_action('woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_price', 10);

add_action('woocommerce_after_shop_loop_item_title', function () {
    global $product;
    $product_ismedic = get_field('product_ismedic');
    $product_iscst = get_field('product_iscst', $product->get_id());
    $is_discount = get_field('product_isdiscount', $product->get_id());

    if ($product->get_price()) {
        if (CYTOLIFE_IS_MEDIC) {
            // Медики видят цены + скидки на все товары
            echo '<div class="price">';

            if ($is_discount && $percent = get_field('product_discount', $product->get_id())) {
                if ($percent > 0 && $percent < 100) {
                    $base_price = $product->get_sale_price();
                    // Вычисляем коэффициент (например, для 20% это будет 0.80)
                    $discount_multiplier = 1 - ($percent / 100);
                    // $regular_price = $product->get_regular_price();
                    $price = floatval($base_price) * $discount_multiplier;
                    echo $price . '&nbsp;&#8381;';
                }
            } else {
                echo $product->get_price() . '&nbsp;&#8381;';
            }

            if ($product->get_sale_price() || $is_discount) {
                echo '<span class="product__price-old">' . $product->get_regular_price() . '&nbsp;&#8381;</span>';
            }

            echo '</div>';
        } else if (!$product_ismedic && CYTOLIFE_IS_CST) {
            // Косметологи видят цены + скидки на все товары кроме товаров предназначенных для медиков
            echo '<div class="price">';

            if ($is_discount && $percent = get_field('product_discount', $product->get_id())) {
                if ($percent > 0 && $percent < 100) {
                    $base_price = $product->get_sale_price();
                    // Вычисляем коэффициент (например, для 20% это будет 0.80)
                    $discount_multiplier = 1 - ($percent / 100);
                    // $regular_price = $product->get_regular_price();
                    $price = floatval($base_price) * $discount_multiplier;
                    echo $price . '&nbsp;&#8381;';
                }
            } else {
                echo $product->get_price() . '&nbsp;&#8381;';
            }

            if ($product->get_sale_price() || $is_discount) {
                echo '<span class="product__price-old">' . $product->get_regular_price() . '&nbsp;&#8381;</span>';
            }

            echo '</div>';
        } else if (($product_ismedic && $product_iscst && !CYTOLIFE_IS_CST) || ($product_ismedic && !$product_iscst)) {
            // Если товар предназначен для медиков или косметологам - остальным выводится сообщение вместо цены
            echo '<div class="price">Цена доступна после авторизации как медицинский специалист</div>';
        } else {
            // Розничный пользователь видит цену (без скидки, кроме общей) на товар который не предназначен для медиков
            // Косметолог видит скидку
            echo '<div class="price">';

            if ($is_discount && $percent = get_field('product_discount', $product->get_id())) {
                if ($percent > 0 && $percent < 100) {
                    $base_price = $product->get_regular_price();
                    // Вычисляем коэффициент (например, для 20% это будет 0.80)
                    $discount_multiplier = 1 - ($percent / 100);
                    // $regular_price = $product->get_regular_price();
                    $price = floatval($base_price) * $discount_multiplier;
                    echo $price . '&nbsp;&#8381;';
                }
            } else {
                echo $product->get_regular_price() . '&nbsp;&#8381;';
            }

            if ($is_discount || (!$is_discount && $product->get_sale_price() && CYTOLIFE_IS_CST)) {
                echo '<span class="product__price-old">' . $product->get_regular_price() . '&nbsp;&#8381;</span>';
            }

            echo '</div>';
        }
    }
}, 10);

// ПОДМЕНА ЦЕНЫ (роль медик и косметолог получают sale_price, остальные - regular_price)
// Если у товара указана скидка в %, то применяется она
add_filter('woocommerce_product_get_price', function ($price, $product) {
    // Исключаем админку, чтобы не испортить данные в базе
    if (is_admin()) {
        return $price;
    }

    if (get_field('product_isdiscount', $product->get_id())) {
        $percent = get_field('product_discount', $product->get_id());
        $base_price  = $product->get_sale_price();

        if ($percent > 0 && $percent < 100) {
            // Вычисляем коэффициент (например, для 20% это будет 0.80)
            $discount_multiplier = 1 - ($percent / 100);

            if (CYTOLIFE_IS_MEDIC || CYTOLIFE_IS_CST) {
                // Для медиков и косметологов: берем Sale Price, если ее нет - Regular
                if (empty($base_price)) {
                    $base_price = $product->get_regular_price();
                }

                return floatval($base_price) * $discount_multiplier;
            } else {
                // Для розничных покупателей: строго от Regular Price
                $regular_price = $product->get_regular_price();
                return floatval($regular_price) * $discount_multiplier;
            }
        }
    }

    // Если пользователь медик или косметолог, то отдаем цену распродажи (если она установлена)
    if (CYTOLIFE_IS_MEDIC || CYTOLIFE_IS_CST) {
        $sale_price = $product->get_sale_price();
        return !empty($sale_price) ? $sale_price : $product->get_regular_price();
    }

    // Для всех остальных принудительно отдаем регулярную цену
    return $product->get_regular_price();
}, 99, 2);

// МАСКА ДЛЯ ТЕЛЕФОНА (для страницы оформления заказа и личного кабинета)
add_action('wp_footer', function () {
    $is_page = is_checkout() || is_account_page();
    if (!$is_page) return;
?>
    <script type="text/javascript">
        (function($) {
            function initMask() {
                function mask(target) {
                    var input = target.value.replace(/\D/g, ''); // Оставляем только цифры

                    // Если первая цифра 7 или 8, убираем её для корректной подстановки +7
                    if (input.indexOf('7') === 0 || input.indexOf('8') === 0) {
                        input = input.substring(1);
                    }

                    var selectionStart = target.selectionStart;
                    var formatted = '+7 ';

                    if (input.length > 0) {
                        formatted += '(' + input.substring(0, 3);
                    }
                    if (input.length >= 4) {
                        formatted += ') ' + input.substring(3, 6);
                    }
                    if (input.length >= 7) {
                        formatted += '-' + input.substring(6, 8);
                    }
                    if (input.length >= 9) {
                        formatted += '-' + input.substring(8, 10);
                    }

                    target.value = formatted;
                }

                // Телефон в форме регистрации
                $('#reg_user_tel').on('input', function(e) {
                    mask(e.target);
                });
                // Автоподстановка +7 при клике в пустое поле
                $('#reg_user_tel').on('focus', function() {
                    if (!$(this).val()) $(this).val('+7 ');
                });

                // Телефон в форме оформлении заказа
                $('#billing_phone').on('input', function(e) {
                    mask(e.target);
                });
                // Автоподстановка +7 при клике в пустое поле
                $('#billing_phone').on('focus', function() {
                    if (!$(this).val()) $(this).val('+7 ');
                });
            }

            $(document).ready(initMask);
            $(document).on('updated_checkout', initMask); // Фикс для AJAX (СДЭК)
        })(jQuery);
    </script>
<?php
}, 25);

// CART

remove_action('woocommerce_cart_is_empty', 'wc_empty_cart_message', 10);
remove_action('woocommerce_cart_collaterals', 'woocommerce_cart_totals', 10);
remove_action('woocommerce_before_cart', 'woocommerce_output_all_notices', 10);
remove_action('woocommerce_cart_is_empty', 'woocommerce_output_all_notices', 5);

add_filter('woocommerce_add_to_cart_fragments', function ($fragments) {
    $fragments["a.cart-link"] = '
        <a class="cart-link" href="' . wc_get_cart_url() . '">
            <svg class="icon">
                <use href="#icon-cart"></use>
            </svg>
            <span>' . count(WC()->cart->get_cart()) . '</span>
        </a>
    ';

    return $fragments;
}, 10);

add_action('wp_footer', function () {
    if (!(is_cart() || is_product())) return;
?>
    <script type="text/javascript">
        jQuery(function($) {
            $(document).on('click', 'button.cart-increment-js, button.cart-decrement-js', function(e) {
                e.preventDefault();

                var qty = $(this).parent('.quantity').find('.qty');
                var val = parseFloat(qty.val());
                var max = parseFloat(qty.attr('max'));
                var min = parseFloat(qty.attr('min'));
                var step = parseFloat(qty.attr('step'));

                if ($(this).is('.cart-increment-js')) {
                    if (max && (max <= val)) {
                        qty.val(max).change();
                    } else {
                        qty.val(val + step).change();
                    }
                } else {
                    if (min && (min >= val)) {
                        qty.val(min).change();
                    } else if (val > 1) {
                        qty.val(val - step).change();
                    }
                }

                $('[name="update_cart"]').trigger('click');
            });
        });
    </script>
<?php
}, 25);

add_filter('woocommerce_cart_subtotal', function ($cart_subtotal) {
    $discount_total = 0;

    foreach (WC()->cart->get_cart() as $cart_item_key => $values) {
        $_product = $values['data'];

        if ($_product->is_on_sale()) {
            $regular_price = $_product->get_regular_price();
            $sale_price = $_product->get_sale_price();
            $discount = ($regular_price - $sale_price) * $values['quantity'];
            $discount_total += $discount;
        }
    }

    $cart_subtotal = sprintf('<div>Сумма: %s</div><div>Скидка: %s ₽</div>', $cart_subtotal, $discount_total);
    return $cart_subtotal;
}, 25);

// REGISTER

function validate_unique_phone($errors, $phone, $user_ids)
{
    if (isset($phone) && !empty(trim($phone))) {
        $args = array(
            'meta_key'   => 'billing_phone',
            'meta_value' => $phone,
            'number'     => 1,
            'count_total' => false,
        );

        if (!empty($user_ids)) {
            $args['exclude'] = $user_ids;
        }

        $users = get_users($args);

        if (count($users) > 0) {
            $errors->add('reg_tel_unique', 'Пользователь с таким номером телефона уже зарегистрирован.');
        }
    }
}

add_filter('woocommerce_registration_errors', function ($errors) {
    // Education*
    if (isset($_POST['user_education']) && empty(trim($_POST['user_education']))) {
        $errors->add('user_education_error', 'Образование является обязательным полем.');
    }

    // Education match*
    if (isset($_POST['user_education']) && !empty(trim($_POST['user_education']))) {
        if ($_POST['user_education'] != CYTOLIFE_ROLE_RETAIL && $_POST['user_education'] != CYTOLIFE_ROLE_MEDIC) {
            $errors->add('user_education_error', 'Образование не соотвествует выпадающему списку');
        }
    }

    // If medic education*
    if (isset($_POST['user_education']) && $_POST['user_education'] == CYTOLIFE_ROLE_MEDIC) {
        $errors = file_validation($_FILES['user_documents'], $errors);
    }



    // First name*
    if (isset($_POST['user_firstname'])) {
        // 1. Очищаем от пробелов и опасных символов
        $firstname = sanitize_text_field(trim($_POST['user_firstname']));

        // 2. Проверяем длину строки
        $length = mb_strlen($firstname, 'UTF-8');

        if ($length < 3 || $length > 30) {
            $errors->add('reg_name_error', 'Имя должно быть длиной от 3 до 30 символов.');
        }
    }



    // Last name*
    if (isset($_POST['user_lastname'])) {
        // 1. Очищаем от пробелов и опасных символов
        $lastname = sanitize_text_field(trim($_POST['user_lastname']));

        // 2. Проверяем длину строки
        $length = mb_strlen($lastname, 'UTF-8');

        if ($length < 3 || $length > 30) {
            $errors->add('reg_lastname_error', 'Фамилия должна быть длиной от 3 до 30 символов.');
        }
    }



    // City*
    if (isset($_POST['user_city']) && empty(trim($_POST['user_city']))) {
        $errors->add('reg_city_error', 'Город является обязательным полем.');
    }

    // Phone*
    if (isset($_POST['user_tel']) && empty(trim($_POST['user_tel']))) {
        $errors->add('reg_tel_error', 'Телефон является обязательным полем.');
    }

    // Phone* minmax length
    if (isset($_POST['user_tel'])) {
        $digits = preg_replace('/\D/', '', trim($_POST['user_tel']));

        if (strlen($digits) < 11 || strlen($digits) > 11) {
            $errors->add('reg_tel_minmax', 'Не корректный номер телефона.');
        }
    }

    // Unique phone*
    $user_id = get_current_user_id();
    validate_unique_phone($errors, $_POST['user_tel'], array($user_id));

    // Policy*
    if (isset($_POST['policy']) && empty(trim($_POST['policy']))) {
        $errors->add('reg_policy_error', 'Необходимо принять условия Политики конфиденциальности и дать согласие на обработку персональных данных в соответствии с Федеральным законом №152-ФЗ «О персональных данных»');
    }

    // Email*
    if (isset($_POST['email']) && empty(trim($_POST['email']))) {
        $errors->add('reg_email_error', 'Email является обязательным полем.');
    }

    if (isset($_POST['email']) && !is_email($_POST['email'])) {
        $errors->add('reg_email_error2', 'Email введен не корректно.');
    }

    // Password*
    $pass = isset($_POST['password']) && !empty($_POST['password']) ? str_replace(' ', '', $_POST['password']) : '';

    if (!$pass) {
        $errors->add('reg_pass_error', 'Пароль является обязательным полем.');
    }

    if (strlen($pass) < 6 || strlen($pass) > 20) {
        $errors->add('reg_pass_length_error', 'Пароль должен содержать не менее 6 и не более 20 символов');
    }

    // Password2*
    $pass2 = isset($_POST['password2']) && !empty($_POST['password2']) ? str_replace(' ', '', $_POST['password2']) : '';

    if (!$pass2) {
        $errors->add('reg_pass2_error', 'Повторный пароль является обязательным полем.');
    }

    // Password match*
    if ($pass != $pass2) {
        $errors->add('reg_pass_dont_match_error', 'Пароли не совпадают');
    }

    return $errors;
}, 25);

add_action('woocommerce_created_customer', function ($user_id) {
    // First name*
    update_user_meta($user_id, 'first_name', sanitize_text_field($_POST['user_firstname']));
    update_user_meta($user_id, 'billing_first_name', sanitize_text_field($_POST['user_firstname']));

    // Last name*
    update_user_meta($user_id, 'last_name', sanitize_text_field($_POST['user_lastname']));
    update_user_meta($user_id, 'billing_last_name', sanitize_text_field($_POST['user_lastname']));

    // City*
    update_user_meta($user_id, 'billing_city', sanitize_text_field($_POST['user_city']));

    // Phone*
    update_user_meta($user_id, 'billing_phone', sanitize_text_field($_POST['user_tel']));

    // Email*
    update_user_meta($user_id, 'billing_email', $_POST['email']);

    // Policy*
    update_user_meta($user_id, 'policy', sanitize_text_field($_POST['policy']));

    // Education*
    update_user_meta($user_id, 'user_education', sanitize_text_field($_POST['user_education']));

    // If medic education*
    if (isset($_POST['user_education']) && $_POST['user_education'] == CYTOLIFE_ROLE_MEDIC) {
        $files = $_FILES['user_documents'];
        $user_docs = array();

        foreach ($files['name'] as $key => $value) {
            // Пропускаем пустые или ошибочные загрузки
            if ($files['error'][$key] !== UPLOAD_ERR_OK) {
                continue;
            }

            $file = array(
                'name'     => sanitize_file_name($files['name'][$key]),
                'type'     => $files['type'][$key],
                'tmp_name' => $files['tmp_name'][$key],
                'error'    => $files['error'][$key],
                'size'     => $files['size'][$key],
            );

            $file_name = basename($file["name"]);
            $extension = pathinfo($file_name, PATHINFO_EXTENSION);
            $file_name = uniqid('cl_', true) . '.' . strtolower($extension);
            $file_tmp_name = $file["tmp_name"];

            if (!file_exists(CYTOLIFE_PATH_DOCUMENTS)) {
                wp_mkdir_p(CYTOLIFE_PATH_DOCUMENTS); // Создаст папку и все родительские, если их нет
            }

            $new_file_path =  CYTOLIFE_PATH_DOCUMENTS . '/' . $file_name;

            if (move_uploaded_file($file_tmp_name, $new_file_path)) {
                $user_docs[] = $file_name;
            }
        }

        if (!empty($user_docs)) {
            update_user_meta($user_id, 'user_documents', $user_docs);
            $name = $_POST['user_firstname'] . ' ' . $_POST['user_lastname'];
            cl_info_check_medic_mail($name);
        }
    }
}, 25);

// МЕНЮ В ЛИЧНОМ КАБИНЕТЕ

add_filter('woocommerce_account_menu_items', function ($items) {
    if (isset($items['payment-methods'])) {
        unset($items['payment-methods']);
    }

    if (isset($items['dashboard'])) {
        unset($items['dashboard']);
    }

    if (isset($items['edit-account'])) {
        unset($items['edit-account']);
        $temp = ['edit-account' => 'Мой профиль'];
        $items = array_merge($temp, $items);
    }

    if (isset($items['downloads'])) {
        $items['downloads'] = 'Обучение';
    }

    if (isset($items['edit-address'])) {
        unset($items['edit-address']);
    }

    $items['support'] = 'Поддержка';
    $items['change-password'] = 'Смена пароля';

    if (isset($items['customer-logout'])) {
        unset($items['customer-logout']);
    }

    return $items;
}, 10);

add_action('init', function () {
    add_rewrite_endpoint('support', EP_PAGES);
    add_rewrite_endpoint('change-password', EP_PAGES);
}, 10);

add_action('woocommerce_account_support_endpoint', function () {
    get_template_part('woocommerce/myaccount/support');
}, 10);

add_action('woocommerce_account_change-password_endpoint', function () {
    get_template_part('woocommerce/myaccount/change-password');
}, 10);

// Login redirect

add_filter('woocommerce_login_redirect', function () {
    return site_url('/my-account/');
}, 10, 2);

// Подтверждение email по ссылке (изменение email)

add_action('template_redirect', function () {
    // Проверяем наличие всех необходимых параметров в URL
    if (isset($_GET['verify_email']) && isset($_GET['token']) && isset($_GET['user'])) {
        $user_id = intval($_GET['user']);
        $received_token = sanitize_text_field($_GET['token']);

        // 1. Получаем сохраненные данные из мета-полей пользователя
        $saved_token = get_user_meta($user_id, '_email_verification_token', true);
        $pending_email = get_user_meta($user_id, '_pending_email', true);

        // 2. Проверяем: совпадает ли token и есть ли ожидающий email
        if (!empty($saved_token) && hash_equals($saved_token, $received_token) && $pending_email) {
            // Проверяем, не занят ли этот email кем-то другим за это время
            if (email_exists($pending_email)) {
                wc_add_notice('Этот email уже занят другим пользователем.', 'error');
            } else {
                // Все хорошо - обновляем email
                wp_update_user(array(
                    'ID'         => $user_id,
                    'user_email' => $pending_email
                ));

                // Удаляем временные данные, чтобы код не сработал дважды
                delete_user_meta($user_id, '_pending_email');
                delete_user_meta($user_id, '_email_verification_token');

                wc_add_notice('Ваш email успешно подтвержден и обновлен.', 'success');
            }
        } else {
            // Если код не совпал или его нет
            wc_add_notice('Ссылка подтверждения недействительна или уже была использована.', 'error');
        }

        // Редирект в личный кабинет, чтобы в URL не висели технические параметры
        wp_safe_redirect(wc_get_page_permalink('myaccount'));
        exit;
    }
});

// Edit account validate

add_action('woocommerce_save_account_details_errors', function ($errors, $user) {
    // Email* verification

    if (isset($_POST['account_email']) && is_email($_POST['account_email'])) {
        $new_email = sanitize_email($_POST['account_email']);
        $user_database_data = get_userdata($user->ID);
        $old_email = $user_database_data->user_email;

        if ($new_email !== $old_email) {
            $_POST['account_email'] = $old_email;
            $user->user_email = $old_email;

            // 1. Сохраняем новый email во временное поле (meta)
            update_user_meta($user->ID, '_pending_email', $new_email);

            // 2. Генерация токена
            $token = wp_generate_uuid4();
            update_user_meta($user->ID, '_email_verification_token', $token);

            // 3. Отправляем письмо (через wp_mail или WC_Email)
            $verify_link = add_query_arg(array(
                'verify_email' => '1',
                'token' => $token,
                'user' => $user->ID
            ), wc_get_page_permalink('myaccount'));

            $to = $old_email;
            $subject = 'Подтвердите ваш новый Email';

            // Создаем HTML-тело письма
            $message = '<html><body>';
            $message .= '<h2 style="color: #6ccc61; font-weight: 500;">Подтверждение смены Email</h2>';
            $message .= '<p>Вы запросили смену Email в личном кабинете.</p>';
            $message .= '<p>Чтобы подтвердить новый Email, необходимо перейти по ссылке ниже:</p>';
            $message .= '<p><a href="' . esc_url($verify_link) . '" style="color: #6ccc61;">' . esc_url($verify_link) . '</a></p>';
            $message .= '<p>Если вы не запрашивали это изменение, просто проигнорируйте письмо.</p>';
            $message .= '</body></html>';

            // Указываем, что это HTML письмо
            $headers = array('Content-Type: text/html; charset=UTF-8');
            wp_mail($to, $subject, $message, $headers);

            // 4. Уведомляем
            wc_add_notice('На вашу почту отправлено письмо для подтверждения нового Email.', 'notice');
        }
    }

    // Email*
    if (isset($_POST['account_email']) && !is_email($_POST['account_email'])) {
        $errors->add('email_error', 'Email введен не корректно.');
    }

    // User photo
    if (isset($_FILES['user_photo']) && !empty($_FILES['user_photo']['name'])) {
        if (is_array($_FILES['user_photo']['name'])) {
            $errors->add('user_photo_count_error', 'Допускается загрузка только 1 фотографии.');
        } else {
            $file = $_FILES['user_photo'];
            $allowed_types = array('image/jpeg', 'image/png');
            $max_file_size = 2 * 1024 * 1024; // 2 MB

            if ($file['error'] !== UPLOAD_ERR_OK) {
                $errors->add('user_photo_upload_error', 'Возникла ошибка при загрузке фотографии.');
            }

            $file_tmp_name = $file['tmp_name'];
            $file_name = sanitize_file_name($file['name']);

            // WordPress функция для безопасной проверки типа файла
            $wp_file_type = wp_check_filetype($file_name);
            $checked_type = $wp_file_type['type'];

            // Валидация типа файла
            if (!in_array($checked_type, $allowed_types)) {
                unlink($file_tmp_name);
                $errors->add('user_photo_type_error', 'Неверный тип фотографии. Допускаются файлы формата JPG, JPEG, PNG.');
            }

            if ($file['size'] > $max_file_size) {
                $errors->add('user_photo_size_error', 'Размер фотографии превышает 2MB.');
            }
        }
    }

    // Education*
    if (isset($_POST['user_education']) && empty(trim($_POST['user_education']))) {
        $errors->add('user_education_error', 'Образование является обязательным полем.');
    }

    if (isset($_POST['user_education']) && !empty(trim($_POST['user_education']))) {
        if ($_POST['user_education'] != CYTOLIFE_ROLE_RETAIL && $_POST['user_education'] != CYTOLIFE_ROLE_MEDIC) {
            $errors->add('user_education_error', 'Образование не соотвествует выпадающему списку.');
        }
    }

    // If medic education*
    if (isset($_POST['user_education']) && $_POST['user_education'] == CYTOLIFE_ROLE_MEDIC) {
        $errors = file_validation($_FILES['user_documents'], $errors);
    }



    // Account first name*
    if (isset($_POST['account_first_name'])) {
        // 1. Очищаем от пробелов и опасных символов
        $firstname = sanitize_text_field(trim($_POST['account_first_name']));

        // 2. Проверяем длину строки
        $length = mb_strlen($firstname, 'UTF-8');

        if ($length < 3 || $length > 30) {
            $errors->add('account_name_error', 'Имя должно быть длиной от 3 до 30 символов.');
        }
    }



    // Account last name*
    if (isset($_POST['account_last_name'])) {
        // 1. Очищаем от пробелов и опасных символов
        $lastname = sanitize_text_field(trim($_POST['account_last_name']));

        // 2. Проверяем длину строки
        $length = mb_strlen($lastname, 'UTF-8');

        if ($length < 3 || $length > 30) {
            $errors->add('account_lastname_error', 'Фамилия должна быть длиной от 3 до 30 символов.');
        }
    }



    // Phone*
    if (isset($_POST['user_tel']) && empty(trim($_POST['user_tel']))) {
        $errors->add('user_tel_error', 'Телефон является обязательным полем.');
    }

    // Phone* minmax length
    if (isset($_POST['user_tel'])) {
        $digits = preg_replace('/\D/', '', trim($_POST['user_tel']));

        if (strlen($digits) < 11 || strlen($digits) > 11) {
            $errors->add('reg_tel_minmax', 'Не корректный номер телефона.');
        }
    }

    // Unique phone*
    $user_id = get_current_user_id();
    validate_unique_phone($errors, $_POST['user_tel'], array($user_id));

    // City*
    if (isset($_POST['user_city']) && empty(trim($_POST['user_city']))) {
        $errors->add('user_city_error', 'Город является обязательным полем.');
    }

    return $errors;
}, 10, 25);


add_action('woocommerce_save_account_details', function ($user_id) {
    // First name*
    update_user_meta($user_id, 'billing_first_name', sanitize_text_field($_POST['account_first_name']));

    // Last name*
    update_user_meta($user_id, 'billing_last_name', sanitize_text_field($_POST['account_last_name']));

    // Middle name
    if (isset($_POST['user_middle_name']) && !empty(trim($_POST['user_middle_name']))) {
        update_user_meta($user_id, 'middle_name', sanitize_text_field($_POST['user_middle_name']));
    }

    // Phone*
    update_user_meta($user_id, 'billing_phone', sanitize_text_field($_POST['user_tel']));

    // City*
    update_user_meta($user_id, 'billing_city', sanitize_text_field($_POST['user_city']));

    // User photo
    if (isset($_FILES['user_photo']) && !empty($_FILES['user_photo']['name'])) {
        $user_photo = $_FILES['user_photo'];

        $file = array(
            'name'     => sanitize_file_name($user_photo['name']),
            'type'     => $user_photo['type'],
            'tmp_name' => $user_photo['tmp_name'],
            'error'    => $user_photo['error'],
            'size'     => $user_photo['size'],
        );

        $file_name = basename($file["name"]);
        $extension = pathinfo($file_name, PATHINFO_EXTENSION);
        $file_name = uniqid('cl_', true) . '.' . strtolower($extension);
        $file_tmp_name = $file["tmp_name"];

        if (!file_exists(CYTOLIFE_PATH_PHOTOS)) {
            wp_mkdir_p(CYTOLIFE_PATH_PHOTOS); // Создаст папку и все родительские, если их нет
        }

        $file_name_delete = get_user_meta($user_id, 'user_photo', true);
        $file_path_delete =  CYTOLIFE_PATH_PHOTOS . '/' . $file_name_delete;

        if (file_exists($file_path_delete)) {
            wp_delete_file($file_path_delete);
        }

        $new_file_path =  CYTOLIFE_PATH_PHOTOS . '/' . $file_name;

        if (move_uploaded_file($file_tmp_name, $new_file_path)) {
            update_user_meta($user_id, 'user_photo', $file_name);
        }
    }

    if (isset($_POST['is_remove_user_photo']) && !empty($_POST['is_remove_user_photo'])) {
        $file_name_delete = get_user_meta($user_id, 'user_photo', true);
        $file_path_delete =  CYTOLIFE_PATH_PHOTOS . '/' . $file_name_delete;

        if (file_exists($file_path_delete) && wp_delete_file($file_path_delete)) {
            update_user_meta($user_id, 'user_photo', '');
        }
    }

    // Education* (если статус мед. работника на рассмотрении, то user_education не отображается в форме)
    if (isset($_POST['user_education'])) {
        update_user_meta($user_id, 'user_education', sanitize_text_field($_POST['user_education']));
    }

    // If medic education*
    if (isset($_POST['user_education']) && $_POST['user_education'] == CYTOLIFE_ROLE_MEDIC) {
        $files = $_FILES['user_documents'];
        $user_docs = array();

        foreach ($files['name'] as $key => $value) {
            // Пропускаем пустые или ошибочные загрузки
            if ($files['error'][$key] !== UPLOAD_ERR_OK) {
                continue;
            }

            $file = array(
                'name'     => sanitize_file_name($files['name'][$key]),
                'type'     => $files['type'][$key],
                'tmp_name' => $files['tmp_name'][$key],
                'error'    => $files['error'][$key],
                'size'     => $files['size'][$key],
            );

            $file_name = basename($file["name"]);
            $extension = pathinfo($file_name, PATHINFO_EXTENSION);
            $file_name = uniqid('cl_', true) . '.' . strtolower($extension);
            $file_tmp_name = $file["tmp_name"];

            if (!file_exists(CYTOLIFE_PATH_DOCUMENTS)) {
                wp_mkdir_p(CYTOLIFE_PATH_DOCUMENTS); // Создаст папку и все родительские, если их нет
            }

            $new_file_path =  CYTOLIFE_PATH_DOCUMENTS . '/' . $file_name;

            if (move_uploaded_file($file_tmp_name, $new_file_path)) {
                $user_docs[] = $file_name;
            }
        }

        if (!empty($user_docs)) {
            update_user_meta($user_id, 'user_documents', $user_docs);
            $name = $_POST['account_first_name'] . ' ' . $_POST['account_last_name'];
            cl_info_check_medic_mail($name);
        }
    }
}, 25);

function file_validation($files, $errors)
{
    if (isset($files) && !empty($files['name'])) {
        if (is_array($files['name']) && count($files['name']) < 4) {
            $allowed_types = array('image/jpeg', 'image/png', 'application/pdf');
            $max_file_size = 2 * 1024 * 1024; // 2 MB

            foreach ($files['name'] as $key => $value) {
                // Пропускаем пустые или ошибочные загрузки
                if ($files['error'][$key] !== UPLOAD_ERR_OK) {
                    $errors->add('user_documents_upload_error', 'Не удалось загрузить документ');
                    continue;
                }

                $file_tmp_name = $files['tmp_name'][$key];
                $file_name = sanitize_file_name($files['name'][$key]);

                // WordPress функция для безопасной проверки типа файла
                $wp_file_type = wp_check_filetype($file_name);
                $checked_type = $wp_file_type['type'];

                // Валидация типа файла
                if (!in_array($checked_type, $allowed_types)) {
                    unlink($file_tmp_name);
                    $errors->add('user_documents_type_error', 'Неверный тип файла. Допускаются файлы формата JPG, JPEG, PNG и PDF.');
                }

                // Валидация размера файла
                if ($files['size'][$key] > $max_file_size) {
                    unlink($file_tmp_name);
                    $errors->add('user_documents_size_error', 'Размер фотографии превышает 2MB.');
                }
            }
        } else {
            $errors->add('user_documents_count_error', 'Допускается загрузка не более 3 файлов.');
        }
    } else {
        $errors->add('user_documents_error', 'Если выбрано мед. образование, то необходимо прикрепить диплом.');
    }

    return $errors;
}
