<?php

/**
 * The admin-specific functionality of the plugin.
 *
 * @link       https://github.com/lelinhtinh
 * @since      1.0.0
 *
 * @package    Coupon
 * @subpackage Coupon/admin
 */

/**
 * The admin-specific functionality of the plugin.
 *
 * Defines the plugin name, version, and two hooks to
 * enqueue the admin-facing stylesheet and JavaScript.
 * As you add hooks and methods, update this description.
 *
 * @package    Coupon
 * @subpackage Coupon/admin
 * @author     lelinhtinh <lelinhtinh2013@gmail.com>
 */
class Coupon_Admin
{
	/**
	 * The ID of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $plugin_name    The ID of this plugin.
	 */
	private $plugin_name;

	/**
	 * The unique prefix of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $plugin_prefix    The string used to uniquely prefix technical functions of this plugin.
	 */
	private $plugin_prefix;

	/**
	 * The version of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $version    The current version of this plugin.
	 */
	private $version;

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 * @param      string $plugin_name       The name of this plugin.
	 * @param      string $plugin_prefix    The unique prefix of this plugin.
	 * @param      string $version    The version of this plugin.
	 */
	public function __construct($plugin_name, $plugin_prefix, $version)
	{
		$this->plugin_name   = $plugin_name;
		$this->plugin_prefix = $plugin_prefix;
		$this->version = $version;
	}

	/**
	 * Register the stylesheets for the admin area.
	 *
	 * @since    1.0.0
	 * @param string $hook_suffix The current admin page.
	 */
	public function enqueue_styles($hook_suffix)
	{
		if (!$this->is_coupon_page()) {
			return;
		}

		wp_enqueue_style($this->plugin_name, plugin_dir_url(__FILE__) . 'css/coupon-admin.css', [], $this->version, 'all');
	}

	/**
	 * Register the JavaScript for the admin area.
	 *
	 * @since    1.0.0
	 * @param string $hook_suffix The current admin page.
	 */
	public function enqueue_scripts($hook_suffix)
	{
		if (!$this->is_coupon_page()) {
			return;
		}

		wp_enqueue_script($this->plugin_name, plugin_dir_url(__FILE__) . 'js/coupon-admin.js', ['jquery'], $this->version, true);

		$title_nonce = wp_create_nonce($this->plugin_prefix . $this->plugin_name . '_create_nonce');
		wp_localize_script(
			$this->plugin_name,
			$this->plugin_prefix . $this->plugin_name . '_admin_ajax',
			[
				'ajax_url' => admin_url('admin-ajax.php'),
				'nonce'    => $title_nonce,
				'copied'   => __('Copied to clipboard.', 'oms-coupon'),
				'copy_complete' => __('Coppied', 'oms-coupon'),
				'copy_manually' => __('Select and copy the text below.', 'oms-coupon'),
				'creating' => __('Creating…', 'oms-coupon'),
				'error'    => __('Could not create the coupon. Please try again.', 'oms-coupon'),
			]
		);
	}

	private function is_coupon_page()
	{
		$page = isset($GLOBALS['plugin_page']) ? $GLOBALS['plugin_page'] : '';
		return in_array($page, [
			plugin_basename(dirname(__FILE__) . '/partials/coupon-admin-display.php'),
			plugin_basename(dirname(__DIR__) . '/public/partials/coupon-public-display.php'),
		], true);
	}

	public function options_admin()
	{
		add_menu_page(
			esc_html__('OMS Coupon Manager', 'oms-coupon'),
			esc_html__('Coupon Manager', 'oms-coupon'),
			'manage_options',
			plugin_dir_path(__FILE__) . 'partials/coupon-admin-display.php',
			null,
			'dashicons-tickets-alt',
			99
		);
	}

	public static function coupon_modes()
	{
		return [
			'team_reward' => __('Team Reward', 'oms-coupon'),
			'affiliate' => __('Affiliate Offer', 'oms-coupon'),
		];
	}

	public function create_coupon()
	{
		check_ajax_referer($this->plugin_prefix . $this->plugin_name . '_create_nonce');
		if (!current_user_can('manage_options')) {
			wp_send_json(['status' => 'error'], 403);
		}
		if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
			wp_send_json(['status' => 'error'], 405);
		}

		$fields = wp_unslash(array_intersect_key($_POST, array_flip([
			'code', 'limit', 'type', 'value', 'activated_at', 'expired_at', 'mode', 'affiliate_url',
		])));
		$mode = $fields['mode'] ?? 'team_reward';
		if (!is_string($mode) || !array_key_exists($mode, self::coupon_modes())) {
			wp_send_json(['status' => 'error'], 422);
		}
		$is_affiliate = $mode === 'affiliate';
		$affiliate_url = null;
		if ($is_affiliate) {
			$url = $fields['affiliate_url'] ?? '';
			$parts = is_string($url) ? wp_parse_url($url) : false;
			if (empty($parts['host']) || !in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
				|| isset($parts['user']) || isset($parts['pass']) || !filter_var($url, FILTER_VALIDATE_URL) || strlen($url) > 2048) {
				wp_send_json([
					'status' => 'error',
					'message' => __('Enter a valid affiliate URL starting with http:// or https://.', 'oms-coupon'),
				], 422);
			}
			$affiliate_url = esc_url_raw($url, ['http', 'https']);
		}

		$code = $fields['code'] ?? '';
		$limit = $is_affiliate ? '0' : ($fields['limit'] ?? '');
		if (!is_string($code) || !preg_match('/^[a-z0-9_-]{3,16}$/iD', $code)
			|| !is_string($limit) || !ctype_digit($limit) || (float) $limit > 2147483647) {
			wp_send_json([
				'status' => 'error',
				'message' => __('Enter a valid coupon code and usage limit.', 'oms-coupon'),
			], 422);
		}
		$code = strtolower($code);

		$type = $fields['type'] ?? 'percentage';
		$value = $fields['value'] ?? '';
		if (!in_array($type, ['percentage', 'numeric'], true) || !is_string($value)
			|| ($value !== '' && (!ctype_digit($value) || (float) $value > ($type === 'percentage' ? 100 : 2147483647)))) {
			wp_send_json([
				'status' => 'error',
				'message' => __('Enter a valid discount. Percentage discounts must be between 0 and 100.', 'oms-coupon'),
			], 422);
		}

		$activated_at = $fields['activated_at'] ?? '';
		$expired_at = $fields['expired_at'] ?? '';
		try {
			$activated_date = $activated_at !== '' ? oms_coupon_form_datetime($activated_at) : null;
			$expired_date = $expired_at !== '' ? oms_coupon_form_datetime($expired_at) : null;
		} catch (Throwable $error) {
			wp_send_json([
				'status' => 'error',
				'message' => __('Enter valid activation and expiration dates.', 'oms-coupon'),
			], 422);
		}
		if ($expired_date && ($expired_date <= tz_strtodate('now') || ($activated_date && $activated_date >= $expired_date))) {
			wp_send_json([
				'status' => 'error',
				'message' => __('Expiration must be in the future and after activation.', 'oms-coupon'),
			], 422);
		}

		require_once dirname(__DIR__) . '/includes/class-coupon-activator.php';
		if (!Coupon_Activator::maybe_upgrade_modes()) {
			wp_send_json(['status' => 'error'], 503);
		}

		global $wpdb;
		$table = $wpdb->prefix . 'oms_coupons';

		$insert_data = [
			'code' => $code,
			'type' => $type,
			'value' => $value === '' ? null : (int) $value,
			'limit' => (int) $limit,
			'activated_at' => $activated_date,
			'expired_at' => $expired_date,
			'created_by' => get_current_user_id(),
			'mode' => $mode,
			'affiliate_url' => $affiliate_url,
		];
		$previous_suppression = $wpdb->suppress_errors();
		$inserted = $wpdb->insert(
			$table,
			$insert_data,
			['%s', '%s', '%d', '%d', '%s', '%s', '%d', '%s', '%s']
		);
		$wpdb->suppress_errors($previous_suppression);
		if ($inserted !== 1) {
			// The unique index is authoritative when submissions arrive together.
			if ($wpdb->get_var($wpdb->prepare("SELECT ID FROM {$table} WHERE code = %s", $code))) {
				wp_send_json([
					'status' => 'error',
					'message' => __('Coupon Code already exists', 'oms-coupon'),
				], 400);
			}
			wp_send_json(['status' => 'error'], 500);
		}
		$insert_data['ID'] = $wpdb->insert_id;
		update_user_option(get_current_user_id(), 'oms_coupon_last_mode', $mode);

		wp_send_json([
			'status' => 'ok',
			'data' => $insert_data
		], 201);
	}
}
