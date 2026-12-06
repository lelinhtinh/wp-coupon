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
    $datetime = new DateTime($str, oms_coupon_timezone());
    return $datetime->format($to_timestamp ? 'U' : 'Y-m-d H:i:s');
}

function oms_coupon_timezone()
{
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

    return new DateTimeZone($timezone);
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

function get_request_parameter($key, $default = '', $allow_array = true)
{
    if (!isset($_REQUEST[$key]) || empty($_REQUEST[$key])) {
        return $default;
    }
    if (is_array($_REQUEST[$key])) {
        if (!$allow_array) {
            return $default;
        }
        return array_map(function ($v) {
            return is_string($v) ? strip_tags(wp_unslash($v)) : '';
        }, $_REQUEST[$key]);
    }
    return strip_tags((string) wp_unslash($_REQUEST[$key]));
}

/**
 * Get coupon IDs from a verified list-table action.
 */
function oms_coupon_action_ids($action, $parameter, $table_plural, $allowed_actions = ['hide', 'delete'])
{
    if (!in_array($action, $allowed_actions, true)) {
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

/**
 * Parse the local date used by the coupon form without accepting normalized or relative dates.
 */
function oms_coupon_form_datetime($value)
{
    if (!is_string($value)) {
        throw new InvalidArgumentException('Invalid coupon date.');
    }
    $value = str_replace('T', ' ', $value);
    $format = strlen($value) === 16 ? 'Y-m-d H:i' : 'Y-m-d H:i:s';
    $date = DateTimeImmutable::createFromFormat('!' . $format, $value, oms_coupon_timezone());
    if (!$date || $date->format($format) !== $value) {
        throw new InvalidArgumentException('Invalid coupon date.');
    }
    $normalized = $date->format('Y-m-d H:i:s');
    // Keep form values within the portable MySQL/MariaDB TIMESTAMP range.
    if ($normalized < '1970-01-01 00:00:01' || $normalized > '2038-01-19 03:14:07') {
        throw new InvalidArgumentException('Coupon date is outside the supported range.');
    }
    return $normalized;
}
