<?php

$min_datetime = str_replace(' ', 'T', substr(tz_strtodate('now'), 0, 16));
$page = plugin_basename(__FILE__);
$page_url = add_query_arg('page', $page, admin_url('admin.php'));
?>
<div class="wrap oms-coupon-admin">
    <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
    <?php if (absint(get_request_parameter('oms_coupon_created', 0))) : ?>
        <div class="notice notice-success is-dismissible"><p><?php esc_html_e('Coupon created. Copy its shortcode from the list below.', 'oms-coupon'); ?></p></div>
    <?php endif; ?>
    <section class="oms-coupon-panel" aria-labelledby="oms-coupon-create-heading">
        <h2 id="oms-coupon-create-heading"><?php esc_html_e('Create Coupon', 'oms-coupon'); ?></h2>
        <form id="oms_coupon_form" method="post" action="<?php echo esc_url($page_url); ?>">
            <div class="oms-coupon-fields">
                <div>
                    <label for="code"><?php esc_html_e('Coupon Code', 'oms-coupon'); ?></label>
                    <input name="code" type="text" id="code" minlength="3" maxlength="16" pattern="[A-Za-z0-9_\-]{3,16}" aria-describedby="oms-coupon-code-help" autocapitalize="off" spellcheck="false" required />
                    <p class="description" id="oms-coupon-code-help"><?php esc_html_e('From 3 to 16 characters. Allow alphanumerics, dashes and underscores.', 'oms-coupon'); ?></p>
                </div>
                <div>
                    <label for="value"><?php esc_html_e('Discount Value', 'oms-coupon'); ?></label>
                    <input name="value" type="number" min="0" max="2147483647" step="1" id="value" />
                </div>
                <div>
                    <label for="type"><?php esc_html_e('Discount type', 'oms-coupon'); ?></label>
                    <select name="type" id="type">
                        <option value="percentage"><?php esc_html_e('Percentage', 'oms-coupon'); ?></option>
                        <option value="numeric"><?php esc_html_e('Numeric (₫)', 'oms-coupon'); ?></option>
                    </select>
                </div>
                <div>
                    <label for="limit"><?php esc_html_e('Usage Limit', 'oms-coupon'); ?></label>
                    <input name="limit" type="number" min="0" max="2147483647" step="1" id="limit" value="1" required />
                </div>
                <div>
                    <label for="activated_at"><?php esc_html_e('Activation Date', 'oms-coupon'); ?></label>
                    <input name="activated_at" type="datetime-local" id="activated_at" min="<?php echo esc_attr($min_datetime); ?>" aria-describedby="oms-coupon-dates-help" />
                </div>
                <div>
                    <label for="expired_at"><?php esc_html_e('Expiration Date', 'oms-coupon'); ?></label>
                    <input name="expired_at" type="datetime-local" id="expired_at" min="<?php echo esc_attr($min_datetime); ?>" aria-describedby="oms-coupon-dates-help" />
                </div>
            </div>
            <p id="oms-coupon-dates-help" class="description"><?php esc_html_e('Dates are optional and use the site’s time zone.', 'oms-coupon'); ?></p>
            <p class="submit">
                <button type="submit" class="button button-primary"><?php esc_html_e('Create Coupon', 'oms-coupon'); ?></button>
                <span class="status-error" id="oms-coupon-form-feedback" role="status" aria-atomic="true"></span>
            </p>
        </form>
    </section>

    <section class="oms-coupon-panel" aria-labelledby="oms-coupon-list-heading">
        <h2 id="oms-coupon-list-heading"><?php esc_html_e('Coupons', 'oms-coupon'); ?></h2>
        <span class="screen-reader-text oms-coupon-copy-feedback" role="status" aria-atomic="true"></span>
        <div class="oms-coupon-table-frame">
            <form method="get">
                <input type="hidden" name="page" value="<?php echo esc_attr($page); ?>" />
                <?php
                require dirname(__FILE__) . '/coupon-admin-table.php';
                $coupon_list_table = new Coupon_Admin_Table();
                $coupon_list_table->prepare_items();
                $coupon_list_table->display();
                ?>
            </form>
        </div>
    </section>
</div>
