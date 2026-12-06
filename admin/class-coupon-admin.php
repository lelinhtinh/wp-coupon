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

	public function create_coupon()
	{
		check_ajax_referer($this->plugin_prefix . $this->plugin_name . '_create_nonce');
		if (get_request_parameter('action') !== 'oms_coupon_create' || !current_user_can('manage_options')) {
			header('Status: 403 Forbidden', true, 403);
			wp_die();
		}

		$user_id  = get_current_user_id();
		$code = get_request_parameter('code');
		$limit = get_request_parameter('limit', null);
		// The shared request helper treats the string "0" as empty.
		if (isset($_POST['limit']) && $_POST['limit'] === '0') {
			$limit = '0';
		}
		if (!is_string($code) || !preg_match('/^[a-z0-9_-]{3,16}$/iD', $code)
			|| !is_string($limit) || !ctype_digit($limit) || (float) $limit > 2147483647) {
			wp_send_json([
				'status' => 'error',
				'message' => __('Enter a valid coupon code and usage limit.', 'oms-coupon'),
			], 422);
		}
		$code = sanitize_key($code);

		global $wpdb;
		$findOne = $wpdb->get_row($wpdb->prepare(
			"SELECT * FROM {$wpdb->prefix}oms_coupons WHERE code = '%s'",
			$code,
		), OBJECT);
		if (!is_null($findOne)) {
			wp_send_json([
				'status' => 'error',
				'message' => esc_html__('Coupon Code already exists', 'oms-coupon')
			], 400);
		}

		$type = get_request_parameter('type', 'percentage');
		$type = in_array($type, ['percentage', 'numeric'], true) ? $type : 'percentage';
		$value = get_request_parameter('value');
		$value = !$value ? null : intval($value);
		$limit = (int) $limit;
		$activated_at = get_request_parameter('activated_at');
		$expired_at = get_request_parameter('expired_at');
		try {
			$activated_date = $activated_at ? tz_strtodate($activated_at) : null;
			$expired_date = $expired_at ? tz_strtodate($expired_at) : null;
		} catch (Throwable $error) {
			wp_send_json([
				'status' => 'error',
				'message' => __('Enter valid activation and expiration dates.', 'oms-coupon'),
			], 422);
		}
		if ($activated_date && $expired_date && $activated_date >= $expired_date) {
			wp_send_json([
				'status' => 'error',
				'message' => esc_html__('Expiration Date must be after Activation Date', 'oms-coupon')
			], 422);
		}

		$insert_data = [
			'code' => $code,
			'type' => $type,
			'value' => $value,
			'limit' => $limit,
			'activated_at' => $activated_date,
			'expired_at' => $expired_date,
			'created_by' => $user_id,
		];
		$inserted = $wpdb->insert(
			$wpdb->prefix . 'oms_coupons',
			$insert_data,
			['%s', '%s', '%d', '%d', '%s', '%s', '%d']
		);
		if ($inserted !== 1) {
			wp_send_json(['status' => 'error'], 500);
		}
		$insert_data['ID'] = $wpdb->insert_id;

		wp_send_json([
			'status' => 'ok',
			'data' => $insert_data
		], 201);
	}
}
