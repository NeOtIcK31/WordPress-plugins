<?php
/*
Plugin Name: New Vek Timeline
Description: Газетный таймлайн выпусков архива «Новое время» с выбором диапазона дат двумя ползунками.
Version: 1.1.0
Author: Максим Самсонов
Text Domain: new-vek-timeline
*/

if (!defined('ABSPATH')) {
    exit;
}

const NVT_VERSION = '1.1.0';

function nvt_enqueue_assets() {
    wp_enqueue_style(
        'new-vek-timeline-style',
        plugin_dir_url(__FILE__) . 'assets/new-vek-timeline.css',
        array(),
        NVT_VERSION
    );

    wp_enqueue_script(
        'new-vek-timeline-script',
        plugin_dir_url(__FILE__) . 'assets/new-vek-timeline.js',
        array(),
        NVT_VERSION,
        true
    );
}

function nvt_lowercase($value) {
    if (function_exists('mb_strtolower')) {
        return mb_strtolower($value, 'UTF-8');
    }

    return strtolower($value);
}

function nvt_normalize_issue_date($value) {
    $value = trim(wp_strip_all_tags((string) $value));

    if ($value === '') {
        return '';
    }

    if (preg_match('/(?:^|[^0-9])(\d{1,2})[\.\-\/](\d{1,2})[\.\-\/](\d{2})(?:[^0-9]|$)/u', $value, $matches)) {
        $day = (int) $matches[1];
        $month = (int) $matches[2];
        $year = 1900 + (int) $matches[3];

        if (checkdate($month, $day, $year)) {
            return sprintf('%04d-%02d-%02d', $year, $month, $day);
        }
    }

    if (preg_match('/(\d{1,2})[\.\-\/](\d{1,2})[\.\-\/](\d{4})/u', $value, $matches)) {
        $day = (int) $matches[1];
        $month = (int) $matches[2];
        $year = (int) $matches[3];

        if (checkdate($month, $day, $year)) {
            return sprintf('%04d-%02d-%02d', $year, $month, $day);
        }
    }

    if (preg_match('/(\d{4})[\.\-\/](\d{1,2})[\.\-\/](\d{1,2})/u', $value, $matches)) {
        $year = (int) $matches[1];
        $month = (int) $matches[2];
        $day = (int) $matches[3];

        if (checkdate($month, $day, $year)) {
            return sprintf('%04d-%02d-%02d', $year, $month, $day);
        }
    }

    $months = array(
        'января' => 1,
        'январь' => 1,
        'февраля' => 2,
        'февраль' => 2,
        'марта' => 3,
        'март' => 3,
        'апреля' => 4,
        'апрель' => 4,
        'мая' => 5,
        'май' => 5,
        'июня' => 6,
        'июнь' => 6,
        'июля' => 7,
        'июль' => 7,
        'августа' => 8,
        'август' => 8,
        'сентября' => 9,
        'сентябрь' => 9,
        'октября' => 10,
        'октябрь' => 10,
        'ноября' => 11,
        'ноябрь' => 11,
        'декабря' => 12,
        'декабрь' => 12,
    );

    if (preg_match('/(?:^|[^0-9])(\d{1,2})\s+(января|январь|февраля|февраль|марта|март|апреля|апрель|мая|май|июня|июнь|июля|июль|августа|август|сентября|сентябрь|октября|октябрь|ноября|ноябрь|декабря|декабрь)\s+(\d{4})(?:\s*г(?:ода|\.)?)?/ui', $value, $matches)) {
        $day = (int) $matches[1];
        $month_key = nvt_lowercase($matches[2]);
        $month = $months[$month_key] ?? 0;
        $year = (int) $matches[3];

        if ($month && checkdate($month, $day, $year)) {
            return sprintf('%04d-%02d-%02d', $year, $month, $day);
        }
    }

    return '';
}

function nvt_get_issue_date($post_id) {
    $custom_date = get_post_meta($post_id, 'nvn_issue_date', true);
    $date = nvt_normalize_issue_date($custom_date);

    if ($date !== '') {
        return $date;
    }

    $post = get_post($post_id);
    if ($post) {
        $date = nvt_normalize_issue_date($post->post_title);
        if ($date !== '') {
            return $date;
        }

        $date = nvt_normalize_issue_date($post->post_excerpt . ' ' . $post->post_content);
        if ($date !== '') {
            return $date;
        }
    }

    $attachments = get_children(array(
        'post_parent' => $post_id,
        'post_type' => 'attachment',
        'posts_per_page' => -1,
    ));

    foreach ($attachments as $attachment) {
        $file = get_attached_file($attachment->ID);
        $filename = $file ? wp_basename($file) : $attachment->post_title;
        $date = nvt_normalize_issue_date($filename . ' ' . $attachment->post_title);

        if ($date !== '') {
            return $date;
        }
    }

    return get_the_date('Y-m-d', $post_id);
}

function nvt_format_issue_date_ru($date) {
    $timestamp = strtotime($date);
    if (!$timestamp) {
        return '';
    }

    return date_i18n('d.m.Y', $timestamp);
}

function nvt_get_month_name($month_number) {
    $months = array(
        1 => 'января',
        2 => 'февраля',
        3 => 'марта',
        4 => 'апреля',
        5 => 'мая',
        6 => 'июня',
        7 => 'июля',
        8 => 'августа',
        9 => 'сентября',
        10 => 'октября',
        11 => 'ноября',
        12 => 'декабря',
    );

    return $months[(int) $month_number] ?? '';
}

function nvt_format_long_date($date) {
    $timestamp = strtotime($date);
    if (!$timestamp) {
        return '';
    }

    return (int) date_i18n('j', $timestamp) . ' ' . nvt_get_month_name((int) date_i18n('n', $timestamp)) . ' ' . date_i18n('Y', $timestamp);
}

function nvt_extract_issue_number($title) {
    if (preg_match('/(?:№|N|No\.?)\s*([0-9]+)/ui', $title, $matches)) {
        return $matches[1];
    }

    if (preg_match('/\b([0-9]{4,6})\b/u', $title, $matches)) {
        return $matches[1];
    }

    return '';
}

function nvt_timeline_shortcode($atts) {
    $atts = shortcode_atts(array(
        'category' => '',
        'limit' => '-1',
        'year' => '1914',
        'title' => 'Таймлайн выпусков',
        'subtitle' => 'Выберите отрезок времени двумя ползунками и просмотрите выпуски, вышедшие в этот период.',
    ), $atts, 'new_vek_timeline');

    nvt_enqueue_assets();

    $query_args = array(
        'post_type' => 'post',
        'post_status' => 'publish',
        'posts_per_page' => (int) $atts['limit'],
        'orderby' => 'date',
        'order' => 'ASC',
    );

    if (!empty($atts['category'])) {
        $query_args['category_name'] = sanitize_text_field($atts['category']);
    }

    $query = new WP_Query($query_args);

    if (!$query->have_posts()) {
        return '<div class="nvt-timeline"><p>Материалы таймлайна не найдены.</p></div>';
    }

    $items = array();
    while ($query->have_posts()) {
        $query->the_post();

        $post_id = get_the_ID();
        $title = get_the_title();
        $date_raw = nvt_get_issue_date($post_id);
        $timestamp = strtotime($date_raw);

        $items[] = array(
            'id' => $post_id,
            'title' => $title,
            'url' => get_permalink(),
            'excerpt' => get_the_excerpt(),
            'issue_number' => nvt_extract_issue_number($title),
            'date_raw' => $date_raw,
            'date_text' => nvt_format_issue_date_ru($date_raw),
            'date_long' => nvt_format_long_date($date_raw),
            'timestamp' => $timestamp ? $timestamp : 0,
            'thumbnail' => get_the_post_thumbnail($post_id, 'medium_large', array('class' => 'nvt-card-image', 'loading' => 'lazy')),
        );
    }
    wp_reset_postdata();

    usort($items, function($a, $b) {
        return $a['timestamp'] <=> $b['timestamp'];
    });

    $first_item = $items[0];
    $last_item = $items[count($items) - 1];
    $min_timestamp = (int) $first_item['timestamp'];
    $max_timestamp = (int) $last_item['timestamp'];

    ob_start();
    ?>
    <section
        class="nvt-timeline"
        data-nvt-timeline
        data-min="<?php echo esc_attr($min_timestamp); ?>"
        data-max="<?php echo esc_attr($max_timestamp); ?>">

        <div class="nvt-hero">
            <div class="nvt-kicker">Газетная шкала / <?php echo esc_html($atts['year']); ?></div>
            <div class="nvt-header">
                <div>
                    <h2 class="nvt-title"><?php echo esc_html($atts['title']); ?></h2>
                    <p class="nvt-subtitle"><?php echo esc_html($atts['subtitle']); ?></p>
                </div>
                <div class="nvt-counter" aria-live="polite">
                    <span data-nvt-count><?php echo esc_html(count($items)); ?></span>
                    <small>в выбранном отрезке</small>
                </div>
            </div>
        </div>

        <div class="nvt-range-panel">
            <div class="nvt-range-labels">
                <span>С <strong data-nvt-from-label><?php echo esc_html($first_item['date_long']); ?></strong></span>
                <span>По <strong data-nvt-to-label><?php echo esc_html($last_item['date_long']); ?></strong></span>
            </div>

            <div class="nvt-range" data-nvt-range>
                <div class="nvt-track"></div>
                <div class="nvt-progress" data-nvt-progress></div>
                <input type="range" min="<?php echo esc_attr($min_timestamp); ?>" max="<?php echo esc_attr($max_timestamp); ?>" value="<?php echo esc_attr($min_timestamp); ?>" step="86400" data-nvt-from aria-label="Начало периода">
                <input type="range" min="<?php echo esc_attr($min_timestamp); ?>" max="<?php echo esc_attr($max_timestamp); ?>" value="<?php echo esc_attr($max_timestamp); ?>" step="86400" data-nvt-to aria-label="Конец периода">
            </div>

            <div class="nvt-actions">
                <button type="button" class="nvt-reset" data-nvt-reset>Показать весь год</button>
            </div>
        </div>

        <div class="nvt-line" aria-hidden="true"></div>

        <div class="nvt-items" data-nvt-items>
            <?php foreach ($items as $item) : ?>
                <article
                    class="nvt-card"
                    data-nvt-item
                    data-date="<?php echo esc_attr($item['timestamp']); ?>">

                    <div class="nvt-card-date">
                        <span><?php echo esc_html($item['date_text']); ?></span>
                    </div>

                    <?php if (!empty($item['thumbnail'])) : ?>
                        <a class="nvt-image-link" href="<?php echo esc_url($item['url']); ?>">
                            <?php echo $item['thumbnail']; ?>
                        </a>
                    <?php endif; ?>

                    <div class="nvt-card-body">
                        <div class="nvt-meta">
                            <?php if (!empty($item['issue_number'])) : ?>
                                <span>№ <?php echo esc_html($item['issue_number']); ?></span>
                            <?php endif; ?>
                            <span><?php echo esc_html($item['date_long']); ?></span>
                        </div>

                        <h3 class="nvt-card-title">
                            <a href="<?php echo esc_url($item['url']); ?>"><?php echo esc_html($item['title']); ?></a>
                        </h3>

                        <?php if (!empty($item['excerpt'])) : ?>
                            <p class="nvt-excerpt"><?php echo esc_html(wp_trim_words($item['excerpt'], 20)); ?></p>
                        <?php endif; ?>

                        <a class="nvt-button" href="<?php echo esc_url($item['url']); ?>">Перейти</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <p class="nvt-empty" data-nvt-empty hidden>В выбранном отрезке выпусков не найдено.</p>
    </section>
    <?php

    return ob_get_clean();
}
add_shortcode('new_vek_timeline', 'nvt_timeline_shortcode');
