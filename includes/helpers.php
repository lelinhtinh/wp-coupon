<?php

function get_discount_string($item)
{
    $currency_symbol = '₫';
    return empty($item['value'])
        ? ''
        : ($item['type'] === 'numeric'
            ? number_format($item['value'], 0, '', ',')
            : $item['value']
        ) . ($item['type'] === 'numeric' ? $currency_symbol : '%');
}

function tz_strtodate($str, $to_timestamp = false)
{
    // This function behaves a bit like PHP's StrToTime() function, but taking into account the Wordpress site's timezone
    // CAUTION: It will throw an exception when it receives invalid input - please catch it accordingly
    // From https://mediarealm.com.au/

    $tz_string = get_option('timezone_string');
    $tz_offset = get_option('gmt_offset', 0);

    if (!empty($tz_string)) {
        // If site timezone option string exists, use it
        $timezone = $tz_string;
    } else {
        $minutes = (int) round((float) $tz_offset * 60);
        $absolute_minutes = abs($minutes);
        $timezone = sprintf('%s%02d:%02d', $minutes < 0 ? '-' : '+', intdiv($absolute_minutes, 60), $absolute_minutes % 60);
    }

    $datetime = new DateTime($str, new DateTimeZone($timezone));
    return $datetime->format($to_timestamp ? 'U' : 'Y-m-d H:i:s');
}

function startsWith($haystack, $needle)
{
    $length = strlen($needle);
    return substr($haystack, 0, $length) === $needle;
}

function endsWith($haystack, $needle)
{
    $length = strlen($needle);
    if (!$length) {
        return true;
    }
    return substr($haystack, -$length) === $needle;
}

function get_request_parameter($key, $default = '')
{
    if (!isset($_REQUEST[$key]) || empty($_REQUEST[$key])) {
        return $default;
    }
    if (is_array($_REQUEST[$key])) {
        return array_map(function ($v) {
            return strip_tags((string) wp_unslash($v));
        }, $_REQUEST[$key]);
    }
    return strip_tags((string) wp_unslash($_REQUEST[$key]));
}

/**
 * Get coupon IDs from a verified list-table action.
 */
function oms_coupon_action_ids($action, $parameter, $table_plural)
{
    if (!in_array($action, ['hide', 'delete'], true)) {
        return [];
    }
    $selection = get_request_parameter($parameter, []);
    $ids = array_values(array_unique(array_filter(array_map('absint', (array) $selection))));
    if (!$ids) {
        return [];
    }

    check_admin_referer(is_array($selection) ? 'bulk-' . $table_plural : $action . 'coupon_' . $ids[0]);
    return $ids;
}
