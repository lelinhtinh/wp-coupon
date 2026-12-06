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
				'claiming' => __('Claiming…', 'oms-coupon'),
				'loading_code' => __('Loading code…', 'oms-coupon'),
				'copied' => __('Copied to clipboard.', 'oms-coupon'),
				'copy_manually' => __('Select and copy the text above.', 'oms-coupon'),
				'claim' => __('Claim reward', 'oms-coupon'),
				'show_code' => __('Show my code', 'oms-coupon'),
				'copy_code' => __('Copy code', 'oms-coupon'),
				'claimed' => __('You claimed this reward', 'oms-coupon'),
				'revealed' => __('Your code is ready to copy.', 'oms-coupon'),
				'sold_out' => __('All rewards claimed', 'oms-coupon'),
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
			"SELECT c.*,
				(SELECT COUNT(*) FROM {$wpdb->prefix}oms_coupons_user WHERE oms_coupon_id = c.ID) AS number_of_uses,
				EXISTS(SELECT 1 FROM {$wpdb->prefix}oms_coupons_user WHERE oms_coupon_id = c.ID AND user_id = %d) AS saved
			FROM {$wpdb->prefix}oms_coupons AS c
			WHERE c.ID = %d AND c.active = 1",
			$user_id,
			$coupon_id
		), OBJECT);

		if (!$findOne) {
			return '';
		}

		if (($findOne->mode ?? 'team_reward') === 'affiliate') {
			return $this->render_affiliate_offer($findOne);
		}

		$now = time();
		$start = $findOne->activated_at ? (int) tz_strtodate($findOne->activated_at, true) : 0;
		$end = $findOne->expired_at ? (int) tz_strtodate($findOne->expired_at, true) : 0;
		$remaining = max(0, (int) $findOne->limit - (int) $findOne->number_of_uses);
		$saved = (bool) $findOne->saved;
		$expired = $end && $end <= $now;
		$upcoming = $start > $now;
		$discount = get_discount_string((array) $findOne);

		$is_guest = !is_user_logged_in();
		$can_claim = !$is_guest && current_user_can('read');
		$no_slots = !$saved && (int) $findOne->limit === 0;
		$sold_out = !$saved && !$no_slots && !$remaining;
		$unavailable = $expired || $sold_out || $no_slots || (!$is_guest && !$can_claim);
		$status = '';
		if ($expired) {
			$status = __('Expired', 'oms-coupon');
		} elseif ($sold_out) {
			$status = __('All rewards claimed', 'oms-coupon');
		} elseif ($no_slots || (!$is_guest && !$can_claim)) {
			$status = __('Unavailable', 'oms-coupon');
		} elseif ($saved && !$upcoming) {
			$status = __('You claimed this reward', 'oms-coupon');
		}

		ob_start();
		?>
		<div class="oms-coupon-wrapper<?php echo $unavailable ? ' oms-coupon-disable' : ''; ?>"
			data-id="<?php echo esc_attr($coupon_id); ?>"
			data-remaining="<?php echo esc_attr($remaining); ?>"
			data-claim-limit="<?php echo esc_attr($findOne->limit); ?>"
			data-saved="<?php echo $saved ? '1' : '0'; ?>"
			data-activation-time="<?php echo esc_attr($start); ?>"
			data-expiration-time="<?php echo esc_attr($end); ?>">
			<div class="oms-coupon-content">
				<code class="oms-coupon-code" hidden></code>
				<span class="oms-coupon-code-placeholder"><?php esc_html_e('Team Reward', 'oms-coupon'); ?></span>
				<?php if ($discount !== '') : ?>
					<span class="oms-coupon-discount"><?php esc_html_e('Discount', 'oms-coupon'); ?> <strong><?php echo esc_html($discount); ?></strong></span>
				<?php endif; ?>
			</div>
			<div class="oms-coupon-save">
				<?php if ($is_guest || $can_claim) : ?>
					<div class="oms-coupon-actions"<?php echo $upcoming || $unavailable ? ' hidden' : ''; ?>>
						<?php if ($is_guest) : ?>
							<a class="oms-coupon-save-btn oms-coupon-nopriv" href="<?php echo esc_url(wp_login_url(get_permalink())); ?>"><?php esc_html_e('Log in to claim', 'oms-coupon'); ?></a>
						<?php else : ?>
							<button type="button" class="oms-coupon-save-btn oms-coupon-user"><?php echo $saved ? esc_html__('Show my code', 'oms-coupon') : esc_html__('Claim reward', 'oms-coupon'); ?></button>
						<?php endif; ?>
					</div>
				<?php endif; ?>
				<div class="oms-coupon-details">
					<span class="oms-coupon-status"<?php echo $status !== '' ? '' : ' hidden'; ?>><?php echo esc_html($status); ?></span>
					<span class="oms-coupon-remaining"<?php echo $unavailable || $saved ? ' hidden' : ''; ?>><?php esc_html_e('Remaining slots', 'oms-coupon'); ?>: <strong><?php echo esc_html(number_format_i18n($remaining)); ?></strong></span>
					<?php
					$this->render_coupon_time($findOne->activated_at, $start, __('Available from', 'oms-coupon'), 'oms-coupon-timer', !$upcoming || $unavailable);
					$this->render_coupon_time($findOne->expired_at, $end, __('Expires', 'oms-coupon'), 'oms-coupon-expire', $unavailable);
					?>
				</div>
				<span class="oms-coupon-feedback" role="status" aria-atomic="true"></span>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	private function render_coupon_time($date, $timestamp, $label, $class, $hidden)
	{
		if (!$timestamp) {
			return;
		}

		$local_time = date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($date . ' UTC'));
		?>
		<span class="<?php echo esc_attr($class); ?>"<?php echo $hidden ? ' hidden' : ''; ?>>
			<?php echo esc_html($label); ?> <time datetime="<?php echo esc_attr(gmdate('c', $timestamp)); ?>"><?php echo esc_html($local_time); ?></time>
			<span class="oms-coupon-countdown"></span>
		</span>
		<?php
	}

	private function render_affiliate_offer($offer)
	{
		$now = time();
		$start = $offer->activated_at ? (int) tz_strtodate($offer->activated_at, true) : 0;
		$end = $offer->expired_at ? (int) tz_strtodate($offer->expired_at, true) : 0;
		$upcoming = $start > $now;
		$expired = $end && $end <= $now;
		$available = !$upcoming && !$expired;
		$discount = get_discount_string((array) $offer);

		ob_start();
		?>
		<div class="oms-coupon-wrapper oms-coupon-affiliate<?php echo $expired ? ' oms-coupon-disable' : ''; ?>"
			data-activation-time="<?php echo esc_attr($start); ?>"
			data-expiration-time="<?php echo esc_attr($end); ?>">
			<div class="oms-coupon-content">
				<code class="oms-coupon-code"<?php echo $available ? '' : ' hidden'; ?>><?php echo $available ? esc_html(strtoupper($offer->code)) : ''; ?></code>
				<span class="oms-coupon-code-placeholder"<?php echo $available ? ' hidden' : ''; ?>><?php esc_html_e('Affiliate Offer', 'oms-coupon'); ?></span>
				<?php if ($discount !== '') : ?>
					<span class="oms-coupon-discount"><?php esc_html_e('Discount', 'oms-coupon'); ?> <strong><?php echo esc_html($discount); ?></strong></span>
				<?php endif; ?>
			</div>
			<div class="oms-coupon-save">
				<?php if ($available) : ?>
					<div class="oms-coupon-actions oms-coupon-affiliate-actions">
						<button type="button" class="oms-coupon-save-btn oms-coupon-affiliate-copy"><?php esc_html_e('Copy code', 'oms-coupon'); ?></button>
						<a class="oms-coupon-save-btn" href="<?php echo esc_url($offer->affiliate_url, ['http', 'https']); ?>" rel="sponsored nofollow"><?php esc_html_e('Visit store', 'oms-coupon'); ?></a>
					</div>
				<?php elseif ($upcoming) : ?>
					<div class="oms-coupon-actions oms-coupon-affiliate-refresh" hidden>
						<button type="button" class="oms-coupon-save-btn"><?php esc_html_e('Refresh to see the offer', 'oms-coupon'); ?></button>
					</div>
				<?php endif; ?>
				<?php if ($start || $end) : ?>
					<div class="oms-coupon-details"<?php echo !$upcoming && !$expired && !$end ? ' hidden' : ''; ?>>
						<span class="oms-coupon-status"<?php echo $expired ? '' : ' hidden'; ?>><?php echo $expired ? esc_html__('Expired', 'oms-coupon') : ''; ?></span>
						<?php
						$this->render_coupon_time($offer->activated_at, $start, __('Available from', 'oms-coupon'), 'oms-coupon-timer', !$upcoming || $expired);
						$this->render_coupon_time($offer->expired_at, $end, __('Expires', 'oms-coupon'), 'oms-coupon-expire', $expired);
						?>
					</div>
				<?php endif; ?>
				<?php if ($available) : ?>
					<small class="oms-coupon-affiliate-disclosure"><?php esc_html_e('We may earn a commission from this link.', 'oms-coupon'); ?></small>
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
		$user_id = get_current_user_id();
		if (!$user_id || !current_user_can('read')) {
			wp_send_json(['status' => 'error'], 403);
		}
		if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
			wp_send_json(['status' => 'error'], 405);
		}
		$coupon_id = $_POST['id'] ?? '';
		if (!is_string($coupon_id) || !ctype_digit($coupon_id) || (int) $coupon_id < 1
			|| (string) (int) $coupon_id !== $coupon_id) {
			wp_send_json(['status' => 'error'], 400);
		}

		nocache_headers();
		$result = $this->claim_coupon((int) $coupon_id, $user_id);
		if (is_wp_error($result)) {
			wp_send_json([
				'status' => 'error',
				'message' => $result->get_error_message(),
				'reason' => $result->get_error_code(),
			], $result->get_error_data());
		}

		wp_send_json(['status' => 'ok', 'data' => $result], $result['created'] ? 201 : 200);
	}

	private function claim_coupon($coupon_id, $user_id)
	{
		global $wpdb;
		$coupons = $wpdb->prefix . 'oms_coupons';
		$saved = $wpdb->prefix . 'oms_coupons_user';
		$lock = 'oms_coupon_' . substr(hash('sha256', DB_NAME . ':' . $coupons . ':' . $coupon_id), 0, 48);
		$retry = new WP_Error('claim_retry', __('Could not save the coupon. Please try again.', 'oms-coupon'), 503);
		$unavailable = new WP_Error('coupon_unavailable', __('This coupon is no longer available.', 'oms-coupon'), 409);

		$previous_suppression = $wpdb->suppress_errors();
		// Serialize claims for this coupon across database connections and storage engines.
		if ((string) $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 3)', $lock)) !== '1') {
			$wpdb->suppress_errors($previous_suppression);
			return $retry;
		}

		try {
			$now = tz_strtodate('now');
			$eligible = 'c.ID = %d AND c.active = 1
				AND (c.activated_at IS NULL OR c.activated_at <= %s)
				AND (c.expired_at IS NULL OR c.expired_at > %s)
				AND IS_USED_LOCK(%s) = CONNECTION_ID()';
			$coupon = $wpdb->get_row($wpdb->prepare(
				"SELECT c.*,
					(SELECT COUNT(*) FROM {$saved} WHERE oms_coupon_id = c.ID) AS claimed,
					(SELECT COALESCE(s.saved_at, '')
					 FROM {$saved} AS s WHERE s.oms_coupon_id = c.ID AND s.user_id = %d) AS member_claim
				FROM {$coupons} AS c
				WHERE c.ID = %d AND c.active = 1 AND IS_USED_LOCK(%s) = CONNECTION_ID()",
				$user_id, $coupon_id, $lock
			));
			if (!$coupon) {
				return $wpdb->last_error ? $retry : $unavailable;
			}
			if (($coupon->mode ?? 'team_reward') !== 'team_reward') {
				return $unavailable;
			}

			if ($coupon->expired_at && $coupon->expired_at <= $now) {
				return new WP_Error('coupon_expired', __('This coupon has expired.', 'oms-coupon'), 409);
			}
			if ($coupon->activated_at && $coupon->activated_at > $now) {
				return new WP_Error('coupon_upcoming', __('This coupon is not open yet.', 'oms-coupon'), 409);
			}

			$remaining = max(0, (int) $coupon->limit - (int) $coupon->claimed);
			if ($coupon->member_claim !== null) {
				return [
					'code' => strtoupper($coupon->code), 'remaining' => $remaining,
					'saved_at' => $coupon->member_claim, 'created' => false,
				];
			}
			if (!$remaining) {
				return (int) $coupon->limit ? new WP_Error('coupon_sold_out', __('All rewards claimed', 'oms-coupon'), 409) : $unavailable;
			}

			// Recheck visibility, time, quota and lock ownership in the write itself. A database
			// reconnect must never retry the write without holding the original connection's lock.
			$now = tz_strtodate('now');
			$inserted = $wpdb->query($wpdb->prepare(
				"INSERT INTO {$saved} (oms_coupon_id, user_id, saved_at)
				SELECT c.ID, %d, %s FROM {$coupons} AS c
				WHERE {$eligible}
					AND (SELECT COUNT(*) FROM {$saved} WHERE oms_coupon_id = c.ID) < c.limit",
				$user_id, $now, $coupon_id, $now, $now, $lock
			));
			if ($inserted !== 1) {
				return $inserted === false ? $retry : $unavailable;
			}

			return [
				'code' => strtoupper($coupon->code), 'remaining' => $remaining - 1,
				'saved_at' => $now, 'created' => true,
			];
		} finally {
			$wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $lock));
			$wpdb->suppress_errors($previous_suppression);
		}
	}
}
