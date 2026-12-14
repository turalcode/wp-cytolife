<?php if (!empty($args)) : ?>
    <div class="downloads-item dl-pdt-js <?php echo esc_attr($args['cls']); ?>">
        <div class="downloads-item-img">
            <?php echo $args['image']; ?>

            <?php
            $cls = '';
            if ($args['is_bought'] && $args['url']) {
                $cls = 'dl-play-js';
                $separator = str_contains($args['url'], '?') ? '&' : '?';
                $args['url'] .= $separator . 'autoplay=1&dnt=1';
            }
            ?>

            <?php if (CYTOLIFE_IS_MEDIC) : ?>
                <?php if ($args['is_bought'] && $args['url']) : ?>
                    <button class="downloads-item-btn button-reset <?php echo esc_attr($cls); ?>" data-url="<?php echo esc_url($args['url']); ?>">
                        <?php echo $args['icon']; ?>
                    </button>
                <?php else : ?>
                    <a href="<?php echo esc_url($args['cart_url']); ?>" class="downloads-item-btn button-reset" data-url="#">
                        <?php echo $args['icon']; ?>
                    </a>
                <?php endif; ?>
            <?php else : ?>
                <div class="downloads-item-btn downloads-item-btn--line-height">
                    Товар скоро появится
                </div>
                <!-- <div class="downloads-item-btn downloads-item-btn--line-height">
                    К покупке доступно только медицинским
                    специалистам. Пройдите авторизацию.
                </div> -->
            <?php endif; ?>
        </div>

        <h3 class="downloads-item-title"><?php echo esc_html($args['title']); ?></h3>

        <div class="downloads-item-descr">
            <?php echo $args['descr']; ?>
        </div>

        <?php if (!CYTOLIFE_IS_LOGIN) : ?>
            <button class="mt-1 button button-reset login-button-js">Авторизоваться
                <svg class="icon">
                    <use href="#icon-arrow"></use>
                </svg>
            </button>
        <?php endif; ?>
    </div>
<?php endif; ?>