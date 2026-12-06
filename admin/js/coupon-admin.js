jQuery(function ($) {
  'use strict';

  const strings = oms_coupon_admin_ajax;
  const form = $('#oms_coupon_form');

  $('.oms-coupon-admin').on('click', '.oms-coupon-copy', function () {
    const button = $(this);
    const value = button.attr('data-copy');
    const status = button.closest('.oms-coupon-panel').find('.oms-coupon-copy-feedback');
    status.empty();

    function selectText() {
      const input = $('<input>', {
        type: 'text',
        readonly: true,
        class: 'oms-coupon-copy-value',
        'aria-label': strings.copy_manually,
      }).val(value);
      button.closest('.column-code').children('.oms-coupon-code').replaceWith(input);
      button.parent().prop('hidden', true);
      input.trigger('focus');
      input[0].select();
      status.text(strings.copy_manually);
    }

    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(value).then(function () {
        const label = button.data('copy-label') || button.text();
        button.data('copy-label', label).text(strings.copy_complete);
        clearTimeout(button.data('copy-timer'));
        button.data('copy-timer', setTimeout(function () {
          button.text(label);
        }, 3000));
        status.text(strings.copied);
      }, selectText);
    } else {
      selectText();
    }
  });

  function syncMode() {
    const mode = form.find('[name="mode"]:checked').val();
    form.find('[data-coupon-mode]').each(function () {
      const field = $(this);
      const visible = field.attr('data-coupon-mode') === mode;
      field.prop('hidden', !visible).find('input').prop('disabled', !visible).prop('required', visible);
    });
  }

  form.on('change', '[name="mode"]', syncMode);
  syncMode();

  form.on('change', '[name="type"]', function () {
    form.find('[name="value"]').attr('max', this.value === 'percentage' ? 100 : 2147483647);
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
