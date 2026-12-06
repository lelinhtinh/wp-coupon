<?php

/**
 * WP List Table Example class
 *
 * @package   WPListTableExample
 * @author    Matt van Andel
 * @copyright 2016 Matthew van Andel
 * @license   GPL-2.0+
 */

/**
 * Example List Table Child Class
 *
 * Create a new list table package that extends the core WP_List_Table class.
 * WP_List_Table contains most of the framework for generating the table, but we
 * need to define and override some methods so that our data can be displayed
 * exactly the way we need it to be.
 *
 * To display this example on a page, you will first need to instantiate the class,
 * then call $yourInstance->prepare_items() to handle any data manipulation, then
 * finally call $yourInstance->display() to render the table to the page.
 *
 * Our topic for this list table is going to be coupons.
 *
 * @package WPListTableExample
 * @author  Matt van Andel
 */
class Coupon_Public_Table extends WP_List_Table
{
    private $show_expired;

    /**
     * Coupone_List_Table constructor.
     *
     * REQUIRED. Set up a constructor that references the parent constructor. We
     * use the parent reference to set some default configs.
     */
    public function __construct($show_expired = false)
    {
        $this->show_expired = $show_expired;
        // Set parent defaults.
        parent::__construct([
            'singular' => 'coupon',    // Singular name of the listed records.
            'plural'   => 'oms-saved-coupons',   // Plural name of the listed records.
            'ajax'     => false,       // Does this table support ajax?
        ]);
    }

    /**
     * Get a list of columns. The format is:
     * 'internal-name' => 'code'
     *
     * REQUIRED! This method dictates the table's columns and codes. This should
     * return an array where the key is the column slug (and class) and the value
     * is the column's code text. If you need a checkbox for bulk actions, refer
     * to the $columns array below.
     *
     * The 'cb' column is treated differently than the rest. If including a checkbox
     * column in your table you must create a `column_cb()` method. If you don't need
     * bulk actions or checkboxes, simply leave the 'cb' entry out of your array.
     *
     * @see WP_List_Table::::single_row_columns()
     * @return array An associative array containing column information.
     */
    public function get_columns()
    {
        $columns = [
            'cb'         => '<input type="checkbox" />',   // Render a checkbox instead of text.
            'code'       => esc_html__('Coupon Code', 'oms-coupon'),
            'value'      => esc_html__('Discount', 'oms-coupon'),
            'saved_at'   => esc_html__('Saved Date', 'oms-coupon'),
            'expired_at' => esc_html__('Expiration Date', 'oms-coupon'),
        ];
        if (current_user_can('manage_options')) {
            $columns['display_name'] = esc_html__('User Name', 'oms-coupon');
        }

        return $columns;
    }

    /**
     * Get a list of sortable columns. The format is:
     * 'internal-name' => 'orderby'
     * or
     * 'internal-name' => ['orderby', true]
     *
     * The second format will make the initial sorting order be descending
     *
     * Optional. If you want one or more columns to be sortable (ASC/DESC toggle),
     * you will need to register it here. This should return an array where the
     * key is the column that needs to be sortable, and the value is db column to
     * sort by. Often, the key and value will be the same, but this is not always
     * the case (as the value is a column name from the database, not the list table).
     *
     * This method merely defines which columns should be sortable and makes them
     * clickable - it does not handle the actual sorting. You still need to detect
     * the ORDERBY and ORDER querystring variables within `prepare_items()` and sort
     * your data accordingly (usually by modifying your query).
     *
     * @return array An associative array containing all the columns that should be sortable.
     */
    protected function get_sortable_columns()
    {
        $sortable_columns = [
            'code'       => ['code', false],
            'value'      => ['value', false],
            'saved_at'   => ['saved_at', false],
            'expired_at' => ['expired_at', false],
        ];
        if (current_user_can('manage_options')) {
            $sortable_columns['display_name'] = ['display_name', false];
        }

        return $sortable_columns;
    }

    /**
     * Get default column value.
     *
     * Recommended. This method is called when the parent class can't find a method
     * specifically build for a given column. Generally, it's recommended to include
     * one method for each column you want to render, keeping your package class
     * neat and organized. For example, if the class needs to process a column
     * named 'code', it would first see if a method named $this->column_code()
     * exists - if it does, that method will be used. If it doesn't, this one will
     * be used. Generally, you should try to use custom column methods as much as
     * possible.
     *
     * Since we have defined a column_code() method later on, this method doesn't
     * need to concern itself with any column with a name of 'code'. Instead, it
     * needs to handle everything else.
     *
     * For more detailed insight into how columns are handled, take a look at
     * WP_List_Table::single_row_columns()
     *
     * @param object $item        A singular item (one full row's worth of data).
     * @param string $column_name The name/slug of the column to be processed.
     * @return string Text or HTML to be placed inside the column <td>.
     */
    protected function column_default($item, $column_name)
    {
        switch ($column_name) {
            case 'code':
            case 'value':
            case 'saved_at':
            case 'expired_at':
            case 'display_name':
                return esc_html($item[$column_name]);
            default:
                return '';
        }
    }

    /**
     * Get value for checkbox column.
     *
     * REQUIRED if displaying checkboxes or using bulk actions! The 'cb' column
     * is given special treatment when columns are processed. It ALWAYS needs to
     * have it's own method.
     *
     * @param object $item A singular item (one full row's worth of data).
     * @return string Text to be placed inside the column <td>.
     */
    protected function column_cb($item)
    {
        return sprintf(
            '<input type="checkbox" name="%1$s[]" value="%2$s" />',
            esc_attr($this->_args['singular']),
            esc_attr($item['ID'] . ':' . $item['user_id'])
        );
    }

    /**
     * Get code column value.
     *
     * Recommended. This is a custom column method and is responsible for what
     * is rendered in any column with a name/slug of 'code'. Every time the class
     * needs to render a column, it first looks for a method named
     * column_{$column_code} - if it exists, that method is run. If it doesn't
     * exist, column_default() is called instead.
     *
     * This example also illustrates how to implement rollover actions. Actions
     * should be an associative array formatted as 'slug'=>'link html' - and you
     * will need to generate the URLs yourself. You could even ensure the links are
     * secured with wp_nonce_url(), as an expected security measure.
     *
     * @param object $item A singular item (one full row's worth of data).
     * @return string Text to be placed inside the column <td>.
     */
    protected function column_code($item)
    {
        $user_id = get_current_user_id();
        $record = $item['ID'] . ':' . $item['user_id'];
        $query = [
            'page' => plugin_basename(__DIR__ . '/coupon-public-display.php'),
            $this->_args['singular'] => $record,
        ];
        if ($this->show_expired) {
            $query['coupon_view'] = 'expired';
        }

        $actions = [
            'copy' => sprintf(
                '<button type="button" class="button-link oms-coupon-copy" data-copy="%1$s" aria-label="%2$s">%3$s</button>',
                esc_attr(strtoupper($item['code'])),
                esc_attr__('Copy code', 'oms-coupon'),
                esc_html__('Copy', 'oms-coupon')
            ),
        ];

        if ((int) $item['user_id'] === $user_id) {
            $hide_url = add_query_arg(['action' => 'hide'] + $query, admin_url('admin.php'));
            $actions['hide'] = sprintf(
                '<a href="%1$s">%2$s</a>',
                esc_url(wp_nonce_url($hide_url, 'oms_saved_hide_' . $record)),
                esc_html_x('Hide', 'List table row action', 'oms-coupon')
            );
        }

        if (current_user_can('manage_options')) {
            $delete_url = add_query_arg(['action' => 'delete'] + $query, admin_url('admin.php'));
            $actions['delete'] = sprintf(
                '<a href="%1$s">%2$s</a>',
                esc_url(wp_nonce_url($delete_url, 'oms_saved_delete_' . $record)),
                esc_html_x('Delete', 'List table row action', 'oms-coupon')
            );
        }

        return sprintf(
            '<span class="oms-coupon-code%1$s">%2$s</span>%3$s',
            $this->show_expired ? ' status-error' : '',
            esc_html($item['code']),
            $this->row_actions($actions)
        );
    }

    protected function column_expired_at($item)
    {
        return sprintf(
            '<span class="oms-coupon-expired_at%1$s">%2$s</span>',
            $this->show_expired ? ' status-error' : '',
            esc_html($item['expired_at']),
        );
    }

    protected function column_value($item)
    {
        return get_discount_string($item);
    }

    /**
     * Get an associative [option_name => option_code] with the list
     * of bulk actions available on this table.
     *
     * Optional. If you need to include bulk actions in your list table, this is
     * the place to define them. Bulk actions are an associative array in the format
     * 'slug'=>'Visible code'
     *
     * If this method returns an empty value, no bulk action will be rendered. If
     * you specify any bulk actions, the bulk actions box will be rendered with
     * the table automatically on display().
     *
     * Also note that list tables are not automatically wrapped in <form> elements,
     * so you will need to create those manually in order for bulk actions to function.
     *
     * @return array An associative array containing all the bulk actions.
     */
    protected function get_bulk_actions()
    {
        $actions = [
            'hide' => esc_html_x('Hide', 'List table bulk action', 'oms-coupon'),
        ];
        if (current_user_can('manage_options')) {
            $actions['delete'] = esc_html_x('Delete', 'List table bulk action', 'oms-coupon');
        }

        return $actions;
    }

    /**
     * Handle bulk actions.
     *
     * Optional. You can handle your bulk actions anywhere or anyhow you prefer.
     * For this example package, we will handle it in the class to keep things
     * clean and organized.
     *
     * @see $this->prepare_items()
     */
    protected function process_bulk_action()
    {
        global $wpdb;
        $action = $this->current_action();
        if (!is_string($action) || !isset($this->get_bulk_actions()[$action])) {
            return;
        }

        $selection = get_request_parameter($this->_args['singular'], []);
        if (!$selection) {
            return;
        }
        check_admin_referer(is_array($selection) ? 'bulk-' . $this->_args['plural'] : 'oms_saved_' . $action . '_' . $selection);

        $params = [];
        $user_id = get_current_user_id();
        foreach (array_unique((array) $selection) as $record) {
            if (!preg_match('/^([1-9][0-9]*):([1-9][0-9]*)$/D', $record, $matches)) {
                continue;
            }
            if ($action === 'hide' && (int) $matches[2] !== $user_id) {
                continue;
            }
            $params[] = (int) $matches[1];
            $params[] = (int) $matches[2];
        }
        if (!$params) {
            return;
        }

        // Removing a saved entry from the list must not free a previously granted claim.
        $rows = implode(',', array_fill(0, intdiv(count($params), 2), '(%d, %d)'));
        $wpdb->query($wpdb->prepare(
            "UPDATE {$wpdb->prefix}oms_coupons_user SET active = 0
            WHERE (oms_coupon_id, user_id) IN ({$rows})",
            $params
        ));
    }

    /**
     * Prepares the list of items for displaying.
     *
     * REQUIRED! This is where you prepare your data for display. This method will
     * usually be used to query the database, sort and filter the data, and generally
     * get it ready to be displayed. At a minimum, we should set $this->items and
     * $this->set_pagination_args(), although the following properties and methods
     * are frequently interacted with here.
     *
     * @global wpdb $wpdb
     * @uses $this->_column_headers
     * @uses $this->items
     * @uses $this->get_columns()
     * @uses $this->get_sortable_columns()
     * @uses $this->get_pagenum()
     * @uses $this->set_pagination_args()
     */
    public function prepare_items()
    {
        global $wpdb;
        $this->process_bulk_action();

        $from = "FROM {$wpdb->prefix}oms_coupons_user AS cu
            INNER JOIN {$wpdb->prefix}oms_coupons AS c ON c.ID = cu.oms_coupon_id";
        $expiry = $this->show_expired ? 'c.expired_at <= %s' : '(c.expired_at IS NULL OR c.expired_at > %s)';
        $where = "WHERE cu.active = 1 AND c.active = 1 AND {$expiry}";
        $params = [tz_strtodate('now')];
        $is_admin = current_user_can('manage_options');
        if (!$is_admin) {
            $where .= ' AND cu.user_id = %d';
            $params[] = get_current_user_id();
        }

        $total_items = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) {$from} {$where}", $params));
        $per_page = 20;
        $total_pages = (int) ceil($total_items / $per_page);
        $current_page = min($this->get_pagenum(), max(1, $total_pages));
        $offset_page = ($current_page - 1) * $per_page;

        $sortable = $this->get_sortable_columns();
        $this->_column_headers = [$this->get_columns(), [], $sortable];

        // If no sort, default to user_id.
        $orderby = get_request_parameter('orderby', 'user_id');
        if (!in_array($orderby, array_keys($sortable), true)) {
            $orderby = 'user_id';
        }
        $alias = ($orderby === 'saved_at' || $orderby === 'user_id'
            ? 'cu.'
            : ($orderby === 'display_name' ? 'u.' : 'c.')
        );
        $order = 'DESC' === strtoupper(get_request_parameter('order', '', false)) ? 'DESC' : 'ASC';
        $orderby_sql = $alias . sanitize_sql_orderby("{$orderby} {$order}");

        $user_column = $is_admin ? ', u.display_name' : '';
        $join_users = $is_admin ? "LEFT JOIN {$wpdb->prefix}users AS u ON u.ID = cu.user_id" : '';
        $this->items = $wpdb->get_results($wpdb->prepare(
            "SELECT c.ID, c.code, c.type, c.value, c.expired_at, cu.saved_at, cu.user_id{$user_column}
            {$from}
            {$join_users}
            {$where}
            ORDER BY {$orderby_sql}, c.ID, cu.user_id
            LIMIT %d OFFSET %d",
            array_merge($params, [$per_page, $offset_page])
        ), ARRAY_A);

        $this->set_pagination_args([
            'total_items' => $total_items,
            'per_page' => $per_page,
            'total_pages' => $total_pages,
        ]);
    }
}
