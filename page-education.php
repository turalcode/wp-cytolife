<?php
defined('ABSPATH') || exit;

$bought_ids = get_bought_ids();

// Все загружаемые товары
$downloadable_products = wc_get_products(array(
    'status' => 'publish',
    'limit' => -1,
    'downloadable' => true
));
?>

<?php get_header(); ?>

<section class="p-education section">
    <div class="container">
        <h1 class="events-title">Обучение</h1>

        <?php if (!empty($downloadable_products)) : ?>
            <div class='downloads <?php echo CYTOLIFE_IS_MEDIC ? "dl-js" : "" ?>'>
                <div class="downloads-list">
                    <?php foreach ($downloadable_products as $product) : ?>
                        <?php
                        $downloads = $product->get_downloads();
                        $file_url = '';
                        $icon = '<svg class="icon"><use href="#icon-lock"></use></svg>';

                        if (!empty($downloads)) {
                            // Берем первый прикрепленный файл
                            $first_download = reset($downloads);
                            $file_url = $first_download->get_file(); // Прямой URL из поля «URL файла» (например, Kinescope)

                            if (in_array($product->get_id(), $bought_ids) && $file_url) {
                                $icon = '<svg class="icon icon-play"><use href="#icon-play"></use></svg>';
                            }
                        }
                        ?>

                        <?php get_template_part('parts/downloads', 'item', array(
                            'cls' => '',
                            'image' => $product->get_image('woocommerce_thumbnail'),
                            'icon' => $icon,
                            'title' => $product->get_title(),
                            'descr' => $product->get_description(),
                            'url' => $file_url,
                            'cart_url' => $product->add_to_cart_url(),
                            'is_bought' => in_array($product->get_id(), $bought_ids)
                        )); ?>
                    <?php endforeach ?>
                </div>
            </div>
        <?php else : ?>
            <p>Видеоматериалы для обучения не найдены.</p>
        <?php endif; ?>
    </div>
    <!-- /container -->
</section>
<!-- /p-education -->

<?php get_footer(); ?>