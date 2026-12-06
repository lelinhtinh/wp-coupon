<?php

$min_datetime = str_replace(' ', 'T', substr(tz_strtodate('now'), 0, 16));
$page = plugin_basename(__FILE__);
$page_url = add_query_arg('page', $page, admin_url('admin.php'));
$show_hidden = 'hidden' === get_request_parameter('coupon_view');
$list_url = $show_hidden ? $page_url : add_query_arg('coupon_view', 'hidden', $page_url);
$modes = Coupon_Admin::coupon_modes();
$last_mode = get_user_option('oms_coupon_last_mode');
$is_affiliate = $last_mode === 'affiliate';
$selected_mode = $is_affiliate ? 'affiliate' : 'team_reward';
$mode_descriptions = [
    'team_reward' => __('Members claim a limited number of rewards.', 'oms-coupon'),
    'affiliate' => __('Visitors can copy a public code and visit the store.', 'oms-coupon'),
];
?>
<div class="wrap oms-coupon-admin">
    <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
    <?php if (absint(get_request_parameter('oms_coupon_created', 0, false))) : ?>
        <div class="notice notice-success is-dismissible"><p><?php esc_html_e('Coupon created. Copy its shortcode from the list below.', 'oms-coupon'); ?></p></div>
    <?php endif; ?>
    <section class="oms-coupon-panel" aria-labelledby="oms-coupon-create-heading">
        <h2 id="oms-coupon-create-heading"><?php esc_html_e('Create Coupon', 'oms-coupon'); ?></h2>
        <form id="oms_coupon_form" class="oms-coupon-create-form" method="post" action="<?php echo esc_url($page_url); ?>">
            <fieldset class="oms-coupon-form-group" aria-describedby="oms-coupon-mode-help">
                <legend><?php esc_html_e('Coupon Mode', 'oms-coupon'); ?></legend>
                <div class="oms-coupon-mode-options">
                    <?php foreach ($modes as $mode => $label) : ?>
                        <label class="oms-coupon-mode-choice">
                            <input type="radio" name="mode" value="<?php echo esc_attr($mode); ?>"
                                aria-labelledby="oms-coupon-label-<?php echo esc_attr($mode); ?>"
                                aria-describedby="oms-coupon-details-<?php echo esc_attr($mode); ?>"
                                <?php checked($selected_mode, $mode); ?> />
                            <span>
                                <strong id="oms-coupon-label-<?php echo esc_attr($mode); ?>"><?php echo esc_html($label); ?></strong>
                                <span id="oms-coupon-details-<?php echo esc_attr($mode); ?>" class="description"><?php echo esc_html($mode_descriptions[$mode]); ?></span>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <p id="oms-coupon-mode-help" class="description"><?php esc_html_e('Your last used mode is selected the next time you create a coupon.', 'oms-coupon'); ?></p>
            </fieldset>

            <fieldset class="oms-coupon-form-group">
                <legend><?php esc_html_e('Coupon Details', 'oms-coupon'); ?></legend>
                <div class="oms-coupon-fields">
                    <div>
                        <label for="oms-coupon-code"><?php esc_html_e('Coupon Code', 'oms-coupon'); ?></label>
                        <input name="code" type="text" id="oms-coupon-code" minlength="3" maxlength="16" pattern="[A-Za-z0-9_\-]{3,16}" aria-describedby="oms-coupon-code-help" autocapitalize="off" spellcheck="false" required />
                        <p class="description" id="oms-coupon-code-help"><?php esc_html_e('3–16 letters, numbers, hyphens or underscores.', 'oms-coupon'); ?></p>
                    </div>
                    <div data-coupon-mode="team_reward"<?php echo $is_affiliate ? ' hidden' : ''; ?>>
                        <label for="limit"><?php esc_html_e('Usage Limit', 'oms-coupon'); ?></label>
                        <input name="limit" type="number" min="0" max="2147483647" step="1" id="limit" value="1" aria-describedby="oms-coupon-limit-help" <?php echo $is_affiliate ? 'disabled' : 'required'; ?> />
                        <p class="description" id="oms-coupon-limit-help"><?php esc_html_e('Maximum number of members who can claim this coupon.', 'oms-coupon'); ?></p>
                    </div>
                    <div data-coupon-mode="affiliate"<?php echo $is_affiliate ? '' : ' hidden'; ?>>
                        <label for="oms-affiliate-url"><?php esc_html_e('Affiliate URL', 'oms-coupon'); ?></label>
                        <input name="affiliate_url" id="oms-affiliate-url" type="url" maxlength="2048" placeholder="https://" inputmode="url" <?php echo $is_affiliate ? 'required' : 'disabled'; ?> />
                    </div>
                    <div>
                        <label for="type"><?php esc_html_e('Discount type', 'oms-coupon'); ?></label>
                        <select name="type" id="type">
                            <option value="percentage"><?php esc_html_e('Percentage', 'oms-coupon'); ?></option>
                            <option value="numeric"><?php esc_html_e('Numeric (₫)', 'oms-coupon'); ?></option>
                        </select>
                    </div>
                    <div>
                        <label for="value"><?php esc_html_e('Discount Value (optional)', 'oms-coupon'); ?></label>
                        <input name="value" type="number" min="0" max="100" step="1" id="value" />
                    </div>
                </div>
            </fieldset>

            <fieldset class="oms-coupon-form-group" aria-describedby="oms-coupon-dates-help">
                <legend><?php esc_html_e('Schedule (optional)', 'oms-coupon'); ?></legend>
                <p id="oms-coupon-dates-help" class="description"><?php esc_html_e('Leave the dates blank to start immediately and keep the coupon open. Dates use the site’s time zone.', 'oms-coupon'); ?></p>
                <div class="oms-coupon-fields">
                    <div>
                        <label for="activated_at"><?php esc_html_e('Activation Date', 'oms-coupon'); ?></label>
                        <input name="activated_at" type="datetime-local" id="activated_at" min="<?php echo esc_attr($min_datetime); ?>" />
                    </div>
                    <div>
                        <label for="expired_at"><?php esc_html_e('Expiration Date', 'oms-coupon'); ?></label>
                        <input name="expired_at" type="datetime-local" id="expired_at" min="<?php echo esc_attr($min_datetime); ?>" />
                    </div>
                </div>
            </fieldset>

            <p class="submit">
                <button type="submit" class="button button-primary"><?php esc_html_e('Create Coupon', 'oms-coupon'); ?></button>
                <span class="status-error" id="oms-coupon-form-feedback" role="status" aria-atomic="true"></span>
            </p>
        </form>
    </section>

    <section class="oms-coupon-panel" aria-labelledby="oms-coupon-list-heading">
        <div class="oms-coupon-list-header">
            <h2 id="oms-coupon-list-heading">
                <?php echo $show_hidden ? esc_html__('Hidden Coupons', 'oms-coupon') : esc_html__('Coupons', 'oms-coupon'); ?>
            </h2>
            <a class="button" href="<?php echo esc_url($list_url . '#oms-coupon-list-heading'); ?>">
                <?php echo $show_hidden ? esc_html__('Active Coupons', 'oms-coupon') : esc_html__('Hidden Coupons', 'oms-coupon'); ?>
            </a>
        </div>
        <span class="screen-reader-text oms-coupon-copy-feedback" role="status" aria-atomic="true"></span>
        <div class="oms-coupon-table-frame">
            <form method="get">
                <input type="hidden" name="page" value="<?php echo esc_attr($page); ?>" />
                <?php if ($show_hidden) : ?>
                    <input type="hidden" name="coupon_view" value="hidden" />
                <?php endif; ?>
                <?php
                require dirname(__FILE__) . '/coupon-admin-table.php';
                $coupon_list_table = new Coupon_Admin_Table($show_hidden);
                $coupon_list_table->prepare_items();
                $coupon_list_table->display();
                ?>
            </form>
        </div>
    </section>
</div>
