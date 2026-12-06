<?php

require dirname(__FILE__) . '/coupon-public-table.php';
$coupon_list_table = new Coupon_Public_Table();
$coupon_list_table->prepare_items();
?>
<div class="wrap oms-coupon-admin">
    <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
    <section class="oms-coupon-panel" aria-labelledby="oms-saved-coupon-heading">
        <h2 id="oms-saved-coupon-heading"><?php esc_html_e('Saved coupons', 'oms-coupon'); ?></h2>
        <span class="screen-reader-text oms-coupon-copy-feedback" role="status" aria-atomic="true"></span>
        <div class="oms-coupon-table-frame">
            <form method="get">
                <input type="hidden" name="page" value="<?php echo esc_attr(plugin_basename(__FILE__)); ?>" />
                <?php $coupon_list_table->display(); ?>
            </form>
        </div>
    </section>
</div>
