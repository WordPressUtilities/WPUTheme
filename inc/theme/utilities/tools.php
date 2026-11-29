<?php

/* ----------------------------------------------------------
  Get current URL
---------------------------------------------------------- */

/* Thanks to http://kovshenin.com/2012/current-url-in-wordpress/ */
function wputh_get_current_url() {
    global $wp;
    $current_url = add_query_arg($wp->query_string, '', home_url($wp->request));
    if (is_singular() || is_single() || is_page()) {
        $current_url = get_permalink();
    }
    return $current_url;
}

/* ----------------------------------------------------------
  Check if internal link
---------------------------------------------------------- */

function wpu_is_internal_link($external_url) {
    $url_host = parse_url($external_url, PHP_URL_HOST);
    $base_url_host = parse_url(get_site_url(), PHP_URL_HOST);
    return ($url_host == $base_url_host || empty($url_host));
}

/* ----------------------------------------------------------
  Remove query arg from URL
---------------------------------------------------------- */

function wputh_remove_query_arg($url, $arg) {
    $parsed_url = parse_url($url);
    if (!isset($parsed_url['query'])) {
        return $url;
    }
    parse_str($parsed_url['query'], $query_array);
    $new_query_array = array();
    foreach ($query_array as $key => $value) {
        $new_key = str_replace(array('&amp;', 'amp;', ';'), '', $key);
        if ($new_key == $arg) {
            continue;
        }
        $new_query_array[$new_key] = $value;
    }

    $parsed_url['query'] = http_build_query($new_query_array);

    return wputh_rebuild_parsed_url($parsed_url);

}

/* ----------------------------------------------------------
  Rebuild a parsed URL
---------------------------------------------------------- */

function wputh_rebuild_parsed_url($url_parts) {
    return (isset($url_parts['scheme']) ? $url_parts['scheme'] . '://' : '') .
        (isset($url_parts['user']) ? $url_parts['user'] . (isset($url_parts['pass']) ? ':' . $url_parts['pass'] : '') . '@' : '') .
        (isset($url_parts['host']) ? $url_parts['host'] : '') .
        (isset($url_parts['port']) ? ':' . $url_parts['port'] : '') .
        (isset($url_parts['path']) ? $url_parts['path'] : '') .
        (isset($url_parts['query']) ? '?' . $url_parts['query'] : '') .
        (isset($url_parts['fragment']) ? '#' . $url_parts['fragment'] : '');
}

/* ----------------------------------------------------------
  Reading time
---------------------------------------------------------- */

function wputh_get_reading_time($post_id = null) {
    if (!$post_id) {
        $post_id = get_the_ID();
    }
    $_post = get_post($post_id);
    if (!$_post) {
        return 1;
    }
    $content = wp_strip_all_tags($_post->post_content);
    $word_count = str_word_count(strip_tags($content));
    $reading_time = ceil($word_count / apply_filters('wputh_get_reading_time__words_per_minute', 180));

    if (!$reading_time) {
        $reading_time = 1;
    }
    return $reading_time;
}

/* ----------------------------------------------------------
  Remote fetch failures : retry once after an hour, then keep the failure for a week
---------------------------------------------------------- */

function wputh_cache_failure_get_next($cached) {
    $attempts = isset($cached['failed_attempts']) ? $cached['failed_attempts'] : 0;
    return array(
        'failed' => time(),
        'failed_attempts' => $attempts + 1
    );
}

function wputh_cache_failure_can_retry($cached) {
    if (!isset($cached['failed'])) {
        return false;
    }
    $attempts = isset($cached['failed_attempts']) ? $cached['failed_attempts'] : 1;
    $delay = $attempts < 2 ? HOUR_IN_SECONDS : WEEK_IN_SECONDS;
    return $cached['failed'] < time() - $delay;
}
