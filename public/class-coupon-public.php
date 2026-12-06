<?php

/**
 * The public-facing functionality of the plugin.
 *
 * @link       https://github.com/lelinhtinh
 * @since      1.0.0
 *
 * @package    Coupon
 * @subpackage Coupon/public
 */

/**
 * The public-facing functionality of the plugin.
 *
 * Defines the plugin name, version, and two hooks to
 * enqueue the public-facing stylesheet and JavaScript.
 * As you add hooks and methods, update this description.
 *
 * @package    Coupon
 * @subpackage Coupon/public
 * @author     lelinhtinh <lelinhtinh2013@gmail.com>
 */
class Coupon_Public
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
	 * @param      string $plugin_name      The name of the plugin.
	 * @param      string $plugin_prefix          The unique prefix of this plugin.
	 * @param      string $version          The version of this plugin.
	 */
	public function __construct($plugin_name, $plugin_prefix, $version)
	{
		$this->plugin_name   = $plugin_name;
		$this->plugin_prefix = $plugin_prefix;
		$this->version = $version;
	}

	/**
	 * Register the stylesheets for the public-facing side of the site.
	 *
	 * @since    1.0.0
	 */
	public function enqueue_styles()
	{
		wp_enqueue_style($this->plugin_name, plugin_dir_url(__FILE__) . 'css/coupon-public.css', [], $this->version, 'all');
	}

	/**
	 * Register the JavaScript for the public-facing side of the site.
	 *
	 * @since    1.0.0
	 */
	public function enqueue_scripts()
	{
		wp_enqueue_script($this->plugin_name, plugin_dir_url(__FILE__) . 'js/coupon-public.js', ['jquery'], $this->version, true);

		wp_localize_script(
			$this->plugin_name,
			$this->plugin_prefix . $this->plugin_name . '_user_ajax',
			[
				'ajax_url' => admin_url('admin-ajax.php'),
				'nonce' => wp_create_nonce($this->plugin_prefix . $this->plugin_name . '_save_nonce'),
				'saving' => __('Saving…', 'oms-coupon'),
				'saved' => __('Saved', 'oms-coupon'),
				'saved_message' => __('Coupon saved to your list.', 'oms-coupon'),
				'error' => __('Could not save the coupon. Please try again.', 'oms-coupon'),
				'expired' => __('Expired', 'oms-coupon'),
				'unavailable' => __('Unavailable', 'oms-coupon'),
			]
		);
	}

	/**
	 * Example of Shortcode processing function.
	 *
	 * Shortcode can take attributes like [coupon-shortcode attribute='123']
	 * Shortcodes can be enclosing content [coupon-shortcode attribute='123']custom content[/coupon-shortcode].
	 *
	 * @see https://developer.wordpress.org/plugins/shortcodes/enclosing-shortcodes/
	 *
	 * @since    1.0.0
	 * @param    array  $atts    ShortCode Attributes.
	 * @param    mixed  $content ShortCode enclosed content.
	 * @param    string $tag    The Shortcode tag.
	 */
	public function oms_shortcode_func($atts = [], $content = null, $tag = '')
	{
		/**
		 * Combine user attributes with known attributes.
		 *
		 * @see https://developer.wordpress.org/reference/functions/shortcode_atts/
		 *
		 * Pass third parameter $shortcode to enable ShortCode Attribute Filtering.
		 * @see https://developer.wordpress.org/reference/hooks/shortcode_atts_shortcode/
		 */
		$atts = shortcode_atts(
			[
				"style" => "text",
				"id" => null,
			],
			$atts,
			$this->plugin_prefix . $this->plugin_name
		);

		/**
		 * Build our ShortCode output.
		 * Remember to sanitize all user input.
		 * In this case, we expect a integer value to be passed to the ShortCode attribute.
		 *
		 * @see https://developer.wordpress.org/themes/theme-security/data-sanitization-escaping/
		 */
		$user_id = get_current_user_id();
		$coupon_id = intval($atts['id']);

		global $wpdb;
		$findOne = $wpdb->get_row($wpdb->prepare(
			"SELECT
				c.ID, c.code, c.type, c.value, c.limit, c.activated_at, c.expired_at,
				COUNT(cu.user_id) AS number_of_uses, GROUP_CONCAT(cu.user_id SEPARATOR ',') AS used_by_id
			FROM {$wpdb->prefix}oms_coupons AS c
			LEFT JOIN {$wpdb->prefix}oms_coupons_user AS cu ON cu.oms_coupon_id = c.ID
			WHERE c.ID = %d AND c.active = 1
			GROUP BY c.ID, c.code, c.type, c.value, c.limit, c.activated_at, c.expired_at",
			$coupon_id,
		), OBJECT);

		if (!$findOne) {
			return '';
		}

		$now = time();
		$start = $findOne->activated_at ? (int) tz_strtodate($findOne->activated_at, true) : 0;
		$end = $findOne->expired_at ? (int) tz_strtodate($findOne->expired_at, true) : 0;
		$remaining = max(0, (int) $findOne->limit - (int) $findOne->number_of_uses);
		$saved = in_array((string) $user_id, explode(',', (string) $findOne->used_by_id), true);
		$expired = $end && $end <= $now;
		$upcoming = $start > $now;
		$unavailable = $expired || !$remaining;
		$discount = get_discount_string((array) $findOne);

		$action = __('Save coupon', 'oms-coupon');
		if ($saved) {
			$action = __('Saved', 'oms-coupon');
		} elseif ($expired) {
			$action = __('Expired', 'oms-coupon');
		} elseif (!$remaining) {
			$action = __('Unavailable', 'oms-coupon');
		}

		ob_start();
		?>
		<div class="oms-coupon-wrapper<?php echo $unavailable ? ' oms-coupon-disable' : ''; ?>"
			data-id="<?php echo esc_attr($coupon_id); ?>"
			data-remaining="<?php echo esc_attr($remaining); ?>"
			data-saved="<?php echo $saved ? '1' : '0'; ?>"
			data-activation-time="<?php echo esc_attr($start); ?>"
			data-expiration-time="<?php echo esc_attr($end); ?>">
			<div class="oms-coupon-content">
				<code class="oms-coupon-code"><?php echo esc_html($findOne->code); ?></code>
				<?php if ($discount !== '') : ?>
					<span class="oms-coupon-discount"><?php esc_html_e('Discount', 'oms-coupon'); ?> <strong><?php echo esc_html($discount); ?></strong></span>
				<?php endif; ?>
			</div>
			<div class="oms-coupon-save">
				<div>
					<span class="oms-coupon-remaining"><?php esc_html_e('Remaining uses', 'oms-coupon'); ?>: <strong><?php echo esc_html(number_format_i18n($remaining)); ?></strong></span>
					<?php if ($upcoming && !$unavailable) : ?>
						<span class="oms-coupon-timer"><?php esc_html_e('Available from', 'oms-coupon'); ?> <time datetime="<?php echo esc_attr(gmdate('c', $start)); ?>"><?php echo esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($findOne->activated_at . ' UTC'))); ?></time> <span class="oms-coupon-countdown"></span></span>
					<?php endif; ?>
					<?php if ($end && !$expired) : ?>
						<span class="oms-coupon-expire"><?php esc_html_e('Expires', 'oms-coupon'); ?> <time datetime="<?php echo esc_attr(gmdate('c', $end)); ?>"><?php echo esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($findOne->expired_at . ' UTC'))); ?></time> <span class="oms-coupon-countdown"></span></span>
					<?php endif; ?>
				</div>
				<?php if (!is_user_logged_in() && !$unavailable) : ?>
					<a class="oms-coupon-save-btn oms-coupon-nopriv" href="<?php echo esc_url(wp_login_url(get_permalink())); ?>"<?php echo $upcoming ? ' hidden' : ''; ?>><?php esc_html_e('Log in to save', 'oms-coupon'); ?></a>
				<?php else : ?>
					<button type="button" class="oms-coupon-save-btn oms-coupon-user" <?php disabled($saved || $upcoming || $unavailable); ?>><?php echo esc_html($action); ?></button>
				<?php endif; ?>
				<?php if (!is_user_logged_in() && !$unavailable) : ?>
					<span class="oms-coupon-guest-status" hidden></span>
				<?php endif; ?>
				<span class="oms-coupon-feedback" role="status" aria-atomic="true"></span>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	public function options_user()
	{
		$slug = plugin_dir_path(__FILE__) . 'partials/coupon-public-display.php';
		$title = __('OMS Coupon List', 'oms-coupon');
		$menu = __('Coupon List', 'oms-coupon');

		if (current_user_can('manage_options')) {
			add_submenu_page(
				plugin_dir_path(dirname(__FILE__)) . 'admin/partials/coupon-admin-display.php',
				$title,
				$menu,
				'read',
				$slug
			);
		} else {
			add_menu_page($title, $menu, 'read', $slug, '', 'dashicons-tickets-alt');
		}
	}

	public function save_coupon()
	{
		check_ajax_referer($this->plugin_prefix . $this->plugin_name . '_save_nonce');
		if (get_request_parameter('action') !== 'oms_coupon_save') {
			header('Status: 403 Forbidden', true, 403);
			wp_die();
		}

		$user_id  = get_current_user_id();
		$coupon_id = intval(get_request_parameter('id'));
		if (!$coupon_id) {
			header('Status: 400 Bad Request', true, 400);
			wp_die();
		}
		$now = tz_strtodate('now');

		global $wpdb;

		$findOne = $wpdb->get_row($wpdb->prepare(
			"SELECT c.ID, c.limit,
				COUNT(cu.user_id) AS number_of_uses, GROUP_CONCAT(cu.user_id SEPARATOR ',') AS used_by_id
			FROM {$wpdb->prefix}oms_coupons AS c
			LEFT JOIN {$wpdb->prefix}oms_coupons_user AS cu ON cu.oms_coupon_id = c.ID
			WHERE
				c.ID = %1\$d AND c.active = 1
				AND ( ( c.activated_at IS NOT NULL AND c.activated_at <= '%2\$s' ) OR c.activated_at IS NULL )
				AND ( ( c.expired_at IS NOT NULL AND c.expired_at > '%2\$s' ) OR c.expired_at IS NULL )
			GROUP BY c.ID, c.limit
			HAVING c.limit > number_of_uses",
			$coupon_id,
			$now,
		), OBJECT);

		if (is_null($findOne)) {
			wp_send_json([
				'status' => 'error',
				'message' => __('This coupon is no longer available.', 'oms-coupon'),
			]);
		}

		$used_by_id = explode(',', $findOne->used_by_id ?? '');
		if (in_array($user_id, $used_by_id)) {
			wp_send_json([
				'status' => 'error',
				'message' => __('You have already saved this coupon.', 'oms-coupon'),
			]);
		}

		$inserted = $wpdb->insert(
			$wpdb->prefix . 'oms_coupons_user',
			[
				'user_id' => $user_id,
				'oms_coupon_id' => $coupon_id,
				'saved_at' => $now,
			],
			['%d', '%d', '%s']
		);

		if ($inserted !== 1) {
			wp_send_json(['status' => 'error'], 500);
		}

		wp_send_json([
			'status' => 'ok',
			'data' => [
				'saved_at' => $now,
			],
		], 201);
	}
}
