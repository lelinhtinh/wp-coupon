jQuery(function ($) {
  'use strict';

  const strings = oms_coupon_user_ajax;
  const cards = $('.oms-coupon-wrapper[data-expiration-time]');
  const rewardsById = {};
  const pending = {};
  let timer;

  function updateCountdown(element, remaining) {
    const seconds = Math.ceil(remaining);
    const text = seconds > 0 && seconds <= 300
      ? '(' + Math.floor(seconds / 60) + ':' + ('0' + seconds % 60).slice(-2) + ')'
      : '';
    element.text(text);
  }

  function showStatus(card, message) {
    const status = card.find('.oms-coupon-status');
    if (status.text() !== message) {
      status.text(message);
    }
    status.prop('hidden', !message);
  }

  function updateCard(card, now) {
    const start = Number(card.attr('data-activation-time'));
    const end = Number(card.attr('data-expiration-time'));
    const reason = card.data('unavailable-reason');
    const expired = (end > 0 && end <= now) || reason === 'coupon_expired';
    const upcoming = start > now;
    const code = card.find('.oms-coupon-code');

    if (expired && code.text()) {
      code.text('');
      card.find('.oms-coupon-feedback').empty();
    }
    code.prop('hidden', expired || !code.text());
    card.find('.oms-coupon-code-placeholder').prop('hidden', !code.prop('hidden'));
    updateCountdown(card.find('.oms-coupon-timer .oms-coupon-countdown'), start - now);
    updateCountdown(card.find('.oms-coupon-expire .oms-coupon-countdown'), end - now);

    if (card.hasClass('oms-coupon-affiliate')) {
      card.find('.oms-coupon-timer').prop('hidden', expired || !upcoming);
      card.find('.oms-coupon-expire').prop('hidden', expired);
      card.find('.oms-coupon-affiliate-actions, .oms-coupon-affiliate-disclosure').prop('hidden', expired);
      card.find('.oms-coupon-affiliate-refresh').prop('hidden', expired || upcoming);
      card.find('.oms-coupon-details').prop('hidden', !expired && !upcoming && !end);
      card.toggleClass('oms-coupon-disable', expired);
      showStatus(card, expired ? strings.expired : '');
      return;
    }

    const id = card.attr('data-id');
    const button = card.find('.oms-coupon-user');
    const login = card.find('.oms-coupon-nopriv');
    const saved = card.attr('data-saved') === '1';
    const noSlots = !saved && Number(card.attr('data-claim-limit')) === 0;
    const soldOut = !saved && !noSlots && (reason === 'coupon_sold_out' || Number(card.attr('data-remaining')) === 0);
    const unavailable = noSlots || reason === 'coupon_unavailable' || (!button.length && !login.length);
    const closed = expired || soldOut || unavailable;

    if (closed && code.text()) {
      code.text('').prop('hidden', true);
      card.find('.oms-coupon-code-placeholder').prop('hidden', false);
    }
    card.toggleClass('oms-coupon-disable', closed);
    card.toggleClass('oms-coupon-claimed', saved && !closed && !upcoming);
    card.find('.oms-coupon-remaining').prop('hidden', closed || saved);
    card.find('.oms-coupon-timer').prop('hidden', closed || !upcoming);
    card.find('.oms-coupon-expire').prop('hidden', closed);
    showStatus(card,
      expired ? strings.expired :
      soldOut ? strings.sold_out :
      unavailable ? strings.unavailable :
      saved && !upcoming ? strings.claimed : ''
    );

    card.find('.oms-coupon-actions').prop('hidden', closed || upcoming);
    const busy = Boolean(pending[id]);
    button.attr('aria-disabled', busy ? 'true' : 'false');
    button.text(
      busy ? (saved ? strings.loading_code : strings.claiming) :
      !code.prop('hidden') ? strings.copy_code :
      saved ? strings.show_code : strings.claim
    );
  }

  function updateCards() {
    clearTimeout(timer);
    const now = Date.now() / 1000;
    let next = Infinity;
    cards.each(function () {
      const card = $(this);
      updateCard(card, now);

      ['data-activation-time', 'data-expiration-time'].forEach(function (attribute) {
        const seconds = Number(card.attr(attribute)) - now;
        if (seconds > 0) {
          next = Math.min(next, seconds > 300 ? seconds - 300 : ((seconds % 1) || 1));
        }
      });
    });

    if (next !== Infinity) {
      timer = setTimeout(updateCards, Math.min(Math.ceil(next * 1000), 2147483647));
    }
  }

  function copyCode(card) {
    const code = card.find('.oms-coupon-code');
    const feedback = card.find('.oms-coupon-feedback');
    if (!code.text() || code.prop('hidden')) {
      return;
    }

    function selectCode() {
      const range = document.createRange();
      range.selectNodeContents(code[0]);
      const selection = window.getSelection();
      selection.removeAllRanges();
      selection.addRange(range);
      feedback.removeAttr('data-state').text(strings.copy_manually);
    }

    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(code.text()).then(function () {
        feedback.attr('data-state', 'success').text(strings.copied);
      }, selectCode);
    } else {
      selectCode();
    }
  }

  cards.filter('[data-id]').each(function () {
    const id = this.getAttribute('data-id');
    rewardsById[id] = (rewardsById[id] || $()).add(this);
  });
  updateCards();
  $(window).on('pageshow', updateCards);

  $(document).on('click', '.oms-coupon-affiliate-copy', function () {
    const card = $(this).closest('.oms-coupon-affiliate');
    updateCard(card, Date.now() / 1000);
    copyCode(card);
  });

  $(document).on('click', '.oms-coupon-affiliate-refresh button', function () {
    window.location.reload();
  });

  $(document).on('click', '.oms-coupon-user', function () {
    const button = $(this);
    const card = button.closest('.oms-coupon-wrapper');
    const id = card.attr('data-id');
    const feedback = card.find('.oms-coupon-feedback');

    updateCard(card, Date.now() / 1000);
    if (button.closest('.oms-coupon-actions').prop('hidden') || pending[id]) {
      return;
    }
    if (!card.find('.oms-coupon-code').prop('hidden')) {
      copyCode(card);
      return;
    }

    feedback.empty().removeAttr('data-state');
    pending[id] = true;
    updateCards();

    function showError(data) {
      const reason = data && data.reason;
      if (['coupon_sold_out', 'coupon_expired', 'coupon_unavailable'].includes(reason)) {
        rewardsById[id].data('unavailable-reason', reason);
      }
      feedback.attr('data-state', 'error').text((data && data.message) || strings.error);
    }

    $.post(strings.ajax_url, {
      _ajax_nonce: strings.nonce,
      action: 'oms_coupon_save',
      id: id,
    }, null, 'json')
      .done(function (data) {
        if (data.status !== 'ok') {
          showError(data);
          return;
        }

        rewardsById[id].each(function () {
          const instance = $(this);
          const remaining = data.data.remaining;
          instance.attr('data-saved', '1').attr('data-remaining', remaining);
          instance.find('.oms-coupon-remaining strong').text(remaining.toLocaleString());
          instance.find('.oms-coupon-code').text(data.data.code).prop('hidden', false);
        });
        feedback.attr('data-state', 'success').text(strings.revealed);
      })
      .fail(function (response) {
        showError(response.responseJSON);
      })
      .always(function () {
        delete pending[id];
        updateCards();
      });
  });
});
