<?php
/*
Plugin Name: New Vek Archive Navigator
Description: Интерактивный навигатор по выпускам архива «Новый Векъ»: вывод записей выбранной рубрики, фильтрация по месяцам, поиск и сортировка.
Version: 1.1.4
Author: Максим Самсонов
Text Domain: new-vek-navigator
*/

if (!defined('ABSPATH')) {
    exit;
}

const NVN_VERSION = '1.1.4';

function nvn_enqueue_assets() {
    wp_enqueue_style(
        'new-vek-navigator-style',
        plugin_dir_url(__FILE__) . 'assets/new-vek-navigator.css',
        array(),
        NVN_VERSION
    );

    wp_enqueue_script(
        'new-vek-navigator-script',
        plugin_dir_url(__FILE__) . 'assets/new-vek-navigator.js',
        array(),
        NVN_VERSION,
        true
    );
}

function nvn_normalize_issue_date($value) {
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
        $month_key = nvn_lowercase($matches[2]);
        $month = $months[$month_key] ?? 0;
        $year = (int) $matches[3];

        if ($month && checkdate($month, $day, $year)) {
            return sprintf('%04d-%02d-%02d', $year, $month, $day);
        }
    }

    return '';
}

function nvn_get_issue_date($post_id) {
    $custom_date = get_post_meta($post_id, 'nvn_issue_date', true);
    $date = nvn_normalize_issue_date($custom_date);

    if ($date !== '') {
        return $date;
    }

    $post = get_post($post_id);
    if ($post) {
        $date = nvn_normalize_issue_date($post->post_title);
        if ($date !== '') {
            return $date;
        }

        $date = nvn_normalize_issue_date($post->post_excerpt . ' ' . $post->post_content);
        if ($date !== '') {
            return $date;
        }
    }

    $attachments = get_attached_media('', $post_id);
    foreach ($attachments as $attachment) {
        $file = get_attached_file($attachment->ID);
        $filename = $file ? wp_basename($file) : $attachment->post_title;
        $date = nvn_normalize_issue_date($filename . ' ' . $attachment->post_title);

        if ($date !== '') {
            return $date;
        }
    }

    return get_the_date('Y-m-d', $post_id);
}

function nvn_format_issue_date_ru($date) {
    $timestamp = strtotime($date);
    if (!$timestamp) {
        return '';
    }

    return date_i18n('d.m.Y', $timestamp);
}

function nvn_get_month_name($month_number) {
    $months = array(
        1 => 'Январь',
        2 => 'Февраль',
        3 => 'Март',
        4 => 'Апрель',
        5 => 'Май',
        6 => 'Июнь',
        7 => 'Июль',
        8 => 'Август',
        9 => 'Сентябрь',
        10 => 'Октябрь',
        11 => 'Ноябрь',
        12 => 'Декабрь',
    );

    return $months[(int) $month_number] ?? '';
}

function nvn_get_month_short_name($month_number) {
    $months = array(
        1 => 'Янв',
        2 => 'Фев',
        3 => 'Мар',
        4 => 'Апр',
        5 => 'Май',
        6 => 'Июн',
        7 => 'Июл',
        8 => 'Авг',
        9 => 'Сен',
        10 => 'Окт',
        11 => 'Ноя',
        12 => 'Дек',
    );

    return $months[(int) $month_number] ?? '';
}

function nvn_extract_issue_number($title) {
    if (preg_match('/(?:№|N|No\.?)\s*([0-9]+)/ui', $title, $matches)) {
        return $matches[1];
    }

    if (preg_match('/\b([0-9]{4,6})\b/u', $title, $matches)) {
        return $matches[1];
    }

    return '';
}

function nvn_lowercase($value) {
    if (function_exists('mb_strtolower')) {
        return mb_strtolower($value, 'UTF-8');
    }

    return strtolower($value);
}

function nvn_archive_shortcode($atts) {
    $atts = shortcode_atts(array(
        'category' => '',
        'limit' => '-1',
        'year' => '1914',
        'title' => 'Архив выпусков',
        'subtitle' => 'Интерактивный указатель по выпускам газеты «Новое время»: даты, номера, месяцы и быстрый поиск по материалам архива.',
    ), $atts, 'new_vek_navigator');

    nvn_enqueue_assets();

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
        return '<div class="nvn-archive"><p>Материалы архива не найдены.</p></div>';
    }

    $cards = array();
    $month_counts = array_fill(1, 12, 0);
    while ($query->have_posts()) {
        $query->the_post();
        $post_id = get_the_ID();
        $issue_date = nvn_get_issue_date($post_id);
        $timestamp = strtotime($issue_date);
        $month = $timestamp ? (int) date('n', $timestamp) : 0;
        $year = $timestamp ? (int) date('Y', $timestamp) : 0;
        $title = get_the_title();
        $excerpt = get_the_excerpt();
        $issue_number = nvn_extract_issue_number($title);

        if ($month >= 1 && $month <= 12) {
            $month_counts[$month]++;
        }

        $cards[] = array(
            'id' => $post_id,
            'title' => $title,
            'url' => get_permalink(),
            'excerpt' => $excerpt,
            'issue_number' => $issue_number,
            'date_raw' => $issue_date,
            'date_text' => nvn_format_issue_date_ru($issue_date),
            'month' => $month,
            'month_name' => nvn_get_month_name($month),
            'year' => $year,
            'thumbnail' => get_the_post_thumbnail($post_id, 'medium_large', array('class' => 'nvn-card-image', 'loading' => 'lazy')),
        );
    }
    wp_reset_postdata();

    usort($cards, function($a, $b) {
        return strcmp($a['date_raw'], $b['date_raw']);
    });

    $first_date = $cards[0]['date_text'] ?? '';
    $last_date = $cards[count($cards) - 1]['date_text'] ?? '';
    $date_range = ($first_date && $last_date) ? $first_date . ' - ' . $last_date : esc_html($atts['year']);
    $active_months = array_filter($month_counts);

    ob_start();
    ?>
    <section class="nvn-archive" data-nvn-archive>
        <div class="nvn-hero">
            <div class="nvn-kicker">Архивный навигатор / <?php echo esc_html($atts['year']); ?></div>
            <div class="nvn-header">
                <div>
                    <h2 class="nvn-title"><?php echo esc_html($atts['title']); ?></h2>
                    <p class="nvn-subtitle"><?php echo esc_html($atts['subtitle']); ?></p>
                </div>
                <div class="nvn-counter" aria-live="polite">
                    <span data-nvn-count><?php echo esc_html(count($cards)); ?></span>
                    <small>выпусков найдено</small>
                </div>
            </div>

            <div class="nvn-stats" aria-label="Сводка архива">
                <span>Период: <strong><?php echo esc_html($date_range); ?></strong></span>
                <span>Месяцев в архиве: <strong><?php echo esc_html(count($active_months)); ?></strong></span>
                <span>Материалов: <strong><?php echo esc_html(count($cards)); ?></strong></span>
            </div>
        </div>

        <div class="nvn-months" aria-label="Быстрый выбор месяца">
            <button type="button" class="nvn-month is-active" data-nvn-month-button value="all">
                <span>Все</span>
                <strong><?php echo esc_html(count($cards)); ?></strong>
            </button>
            <?php for ($i = 1; $i <= 12; $i++) : ?>
                <button type="button" class="nvn-month" data-nvn-month-button value="<?php echo esc_attr($i); ?>" <?php disabled($month_counts[$i], 0); ?>>
                    <span><?php echo esc_html(nvn_get_month_short_name($i)); ?></span>
                    <strong><?php echo esc_html($month_counts[$i]); ?></strong>
                </button>
            <?php endfor; ?>
        </div>

        <div class="nvn-controls" aria-label="Фильтры архива">
            <label class="nvn-control">
                <span>Поиск по архиву</span>
                <input type="search" data-nvn-search placeholder="Дата, номер, название или ключевое слово">
            </label>

            <label class="nvn-control">
                <span>Сортировка</span>
                <select data-nvn-sort>
                    <option value="asc">Сначала старые</option>
                    <option value="desc">Сначала новые</option>
                </select>
            </label>

            <button type="button" class="nvn-reset" data-nvn-reset>Сбросить</button>
        </div>

        <div class="nvn-grid" data-nvn-grid>
            <?php foreach ($cards as $card) : ?>
                <article class="nvn-card"
                    data-nvn-card
                    data-month="<?php echo esc_attr($card['month']); ?>"
                    data-year="<?php echo esc_attr($card['year']); ?>"
                    data-date="<?php echo esc_attr($card['date_raw']); ?>"
                    data-search="<?php echo esc_attr(nvn_lowercase($card['title'] . ' ' . $card['date_text'] . ' ' . $card['month_name'] . ' ' . $card['issue_number'] . ' ' . wp_strip_all_tags($card['excerpt']))); ?>">

                    <?php if (!empty($card['thumbnail'])) : ?>
                        <a class="nvn-image-link" href="<?php echo esc_url($card['url']); ?>">
                            <?php echo $card['thumbnail']; ?>
                        </a>
                    <?php endif; ?>

                    <div class="nvn-card-body">
                        <div class="nvn-meta">
                            <?php if (!empty($card['date_text'])) : ?>
                                <span class="nvn-date"><?php echo esc_html($card['date_text']); ?></span>
                            <?php endif; ?>
                            <?php if (!empty($card['issue_number'])) : ?>
                                <span class="nvn-issue">№ <?php echo esc_html($card['issue_number']); ?></span>
                            <?php endif; ?>
                        </div>

                        <h3 class="nvn-card-title">
                            <a href="<?php echo esc_url($card['url']); ?>"><?php echo esc_html($card['title']); ?></a>
                        </h3>

                        <?php if (!empty($card['excerpt'])) : ?>
                            <p class="nvn-excerpt"><?php echo esc_html(wp_trim_words($card['excerpt'], 24)); ?></p>
                        <?php endif; ?>

                        <a class="nvn-button" href="<?php echo esc_url($card['url']); ?>">Перейти</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <p class="nvn-empty" data-nvn-empty hidden>По выбранным параметрам выпуски не найдены.</p>
    </section>
    <?php

    return ob_get_clean();
}
add_shortcode('new_vek_navigator', 'nvn_archive_shortcode');
