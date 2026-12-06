<?php

require dirname(__FILE__) . '/coupon-public-table.php';
$page = plugin_basename(__FILE__);
$page_url = add_query_arg('page', $page, admin_url('admin.php'));
$show_expired = 'expired' === get_request_parameter('coupon_view');
$list_url = $show_expired ? $page_url : add_query_arg('coupon_view', 'expired', $page_url);
$coupon_list_table = new Coupon_Public_Table($show_expired);
$coupon_list_table->prepare_items();
?>
<div class="wrap oms-coupon-admin">
    <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
    <section class="oms-coupon-panel" aria-labelledby="oms-saved-coupon-heading">
        <div class="oms-coupon-list-header">
            <h2 id="oms-saved-coupon-heading">
                <?php echo $show_expired ? esc_html__('Expired Coupons', 'oms-coupon') : esc_html__('Saved Coupons', 'oms-coupon'); ?>
            </h2>
            <a class="button" href="<?php echo esc_url($list_url . '#oms-saved-coupon-heading'); ?>">
                <?php echo $show_expired ? esc_html__('Saved Coupons', 'oms-coupon') : esc_html__('Expired Coupons', 'oms-coupon'); ?>
            </a>
        </div>
        <span class="screen-reader-text oms-coupon-copy-feedback" role="status" aria-atomic="true"></span>
        <div class="oms-coupon-table-frame">
            <form method="get">
                <input type="hidden" name="page" value="<?php echo esc_attr($page); ?>" />
                <?php if ($show_expired) : ?>
                    <input type="hidden" name="coupon_view" value="expired" />
                <?php endif; ?>
                <?php $coupon_list_table->display(); ?>
            </form>
        </div>
    </section>
</div>
