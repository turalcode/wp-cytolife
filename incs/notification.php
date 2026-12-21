<?php

// Чтобы кеш WP-Optimize сбрасывался автоматически при каждом нажатии «Опубликовать» в настройках темы (Customizer)
// add_action('customize_save_after', function () {
//     if (function_exists('wpo_cache_flush')) {
//         wpo_cache_flush();
//     }
// });

add_action('customize_register', function ($wp_customize) {
    // Создаём секцию в настройках темы
    $wp_customize->add_section('cl_ntf_section', [
        'title'    => 'Всплывающее уведомление',
        'priority' => 160,
    ]);

    // Включить / выключить
    $wp_customize->add_setting('cl_ntf_enable', ['default' => false]);
    $wp_customize->add_control('cl_ntf_enable', [
        'label'   => 'Включить уведомление на сайте',
        'section' => 'cl_ntf_section',
        'type'    => 'checkbox',
    ]);

    // Заголовок
    $wp_customize->add_setting('cl_ntf_title', ['default' => '']);
    $wp_customize->add_control('cl_ntf_title', [
        'label'   => 'Заголовок',
        'section' => 'cl_ntf_section',
        'type'    => 'text',
    ]);

    // Текст
    $wp_customize->add_setting('cl_ntf_text', [
        'default' => '',
        'sanitize_callback' => 'wp_kses_post'
    ]);
    $wp_customize->add_control('cl_ntf_text', [
        'label'   => 'Текст сообщения',
        'section' => 'cl_ntf_section',
        'type'    => 'textarea',
    ]);

    // Текст кнопки
    $wp_customize->add_setting('cl_ntf_btn_text', ['default' => '']);
    $wp_customize->add_control('cl_ntf_btn_text', [
        'label'   => 'Текст кнопки',
        'section' => 'cl_ntf_section',
        'type'    => 'text',
    ]);

    // ID уведомления для сброса показов
    $wp_customize->add_setting('cl_ntf_id', [
        'default'           => '1',
        'sanitize_callback' => 'sanitize_text_field',
    ]);
    $wp_customize->add_control('cl_ntf_id', [
        'label'       => 'ID уведомления',
        'description' => 'Измените это значение, чтобы показать новое уведомление всем заново.',
        'section'     => 'cl_ntf_section',
        'type'        => 'text',
    ]);
});
