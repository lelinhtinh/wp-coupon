jQuery(function ($) {
  'use strict';

  const strings = oms_coupon_admin_ajax;
  const form = $('#oms_coupon_form');

  $('.oms-coupon-admin').on('click', '.oms-coupon-copy', function () {
    const button = $(this);
    const value = button.attr('data-copy');
    const status = button.closest('.oms-coupon-panel').find('.oms-coupon-copy-feedback');
    status.empty();
    button.next('.oms-coupon-copy-value').remove();

    function selectText() {
      const input = $('<input>', {
        type: 'text',
        readonly: true,
        class: 'oms-coupon-copy-value',
        'aria-label': strings.copy_manually,
      }).val(value).insertAfter(button);
      input.trigger('focus');
      input[0].select();
      status.text(strings.copy_manually);
    }

    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(value).then(function () {
        status.text(strings.copied).removeClass('screen-reader-text');
      }, selectText);
    } else {
      selectText();
    }
  });

  form.on('submit', function (event) {
    event.preventDefault();

    const button = form.find('[type="submit"]');
    const feedback = $('#oms-coupon-form-feedback');
    const label = button.text();
    const data = form.serializeArray();
    data.push({ name: 'action', value: 'oms_coupon_create' });
    data.push({ name: '_ajax_nonce', value: strings.nonce });
    if (button.prop('disabled')) {
      return;
    }

    button.prop('disabled', true).text(strings.creating);
    feedback.empty();

    function showError(message) {
      button.prop('disabled', false).text(label);
      feedback.text(message || strings.error);
    }

    $.post(strings.ajax_url, data, null, 'json')
      .done(function (response) {
        const id = response.data && Number(response.data.ID);
        if (response.status === 'ok' && id > 0) {
          window.location.assign(form.attr('action') + '&oms_coupon_created=' + id);
        } else {
          showError(response.message);
        }
      })
      .fail(function (response) {
        showError(response.responseJSON && response.responseJSON.message);
      });
  });
});
