<?php

// Роли покупателей

define('CYTOLIFE_ROLE_CUSTOMER', 'customer');
define('CYTOLIFE_ROLE_MEDIC', 'medic'); // Медик
define('CYTOLIFE_ROLE_CST', 'cosmetologist'); // Косметолог
define('CYTOLIFE_ROLE_RETAIL', 'retail'); // Розничный

$isLogin = is_user_logged_in();
define('CYTOLIFE_IS_LOGIN', $isLogin);

$user = wp_get_current_user();
$isMedic = wc_user_has_role($user, CYTOLIFE_ROLE_MEDIC) || current_user_can('manage_options');
$isCst = wc_user_has_role($user, CYTOLIFE_ROLE_CST);
define('CYTOLIFE_IS_MEDIC', $isMedic);
define('CYTOLIFE_IS_CST', $isCst);

// Minimum order amount

if (is_admin()) {
    define('CYTOLIFE_MIN_ORDER_AMOUNT', 5);
} else {
    define('CYTOLIFE_MIN_ORDER_AMOUNT', 3000);
}

// Категории товара

// Для получения ссылки
define('CYTOLIFE_CATEGORY_INEKCZII', 'inekczii');
define('CYTOLIFE_CATEGORY_PILINGI', 'pilingi');
define('CYTOLIFE_CATEGORY_KOSMECZEVTIKA', 'kosmeczevtika');
// Для фильтра
define('CYTOLIFE_SLUG_NEW_PRODUCTS', 'novinki');
define('CYTOLIFE_SLUG_POPULAR_PRODUCTS', 'populyarnoe');

// Endpoint links

define('CYTOLIFE_ENDPOINT_LINKS', [
    'edit-account' => 'icon-profile',
    'orders' => 'icon-cart',
    'downloads' => 'icon-education',
    'support' => 'icon-support',
    'change-password' => 'icon-refresh'
]);

// Order status

define('CYTOLIFE_COMPLETED', 'completed');
define('CYTOLIFE_PROCESSING', 'processing');
define('CYTOLIFE_ON_HOLD', 'on-hold');
define('CYTOLIFE_CANCELLED', 'cancelled');
define('CYTOLIFE_PENDING', 'pending');
define('CYTOLIFE_REFUNDED', 'refunded');
define('CYTOLIFE_FAILED', 'failed');
define('CYTOLIFE_CHECKOUT_DRAFT', 'checkout-draft');
define('CYTOLIFE_IN_PROGRESS', 'in-progress');

// Upload

$upload_dir = wp_get_upload_dir()['basedir'];

$folder_abs_path_photos = site_url() . '/wp-content/uploads/user-photos';
define('CYTOLIFE_ABS_PATH_PHOTOS', $folder_abs_path_photos);

$folder_path_photos = $upload_dir . '/user-photos';
define('CYTOLIFE_PATH_PHOTOS', $folder_path_photos);

$folder_abs_path_documents = site_url() . '/wp-content/uploads/user-documents';
define('CYTOLIFE_ABS_PATH_DOCUMENTS', $folder_abs_path_documents);

$folder_path_documents = $upload_dir . '/user-documents';
define('CYTOLIFE_PATH_DOCUMENTS', $folder_path_documents);

// Months

define('CYTOLIFE_MONTHS', array(
    'january' => 'Январь',
    'february' => 'Февраль',
    'march' => 'Март',
    'april' => 'Апрель',
    'may' => 'Май',
    'june' => 'Июнь',
    'july' => 'Июль',
    'august' => 'Август',
    'september' => 'Сентябрь',
    'october' => 'Октябрь',
    'november' => 'Ноябрь',
    'december' => 'Декабрь'
));
