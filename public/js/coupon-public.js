jQuery(function ($) {
  'use strict';

  const strings = oms_coupon_user_ajax;
  const cardsById = {};
  const pending = {};
  const cards = $('.oms-coupon-wrapper');
  let timer;

  function updateCountdown(element, remaining) {
    const seconds = Math.ceil(remaining);
    if (seconds <= 0 || seconds > 300) {
      element.text('');
      return;
    }
    const minutes = Math.floor(seconds / 60);
    const remainder = ('0' + seconds % 60).slice(-2);
    element.text('(' + minutes + ':' + remainder + ')');
  }

  function updateCard(card, now) {
    const button = card.find('.oms-coupon-save-btn');
    const activation = Number(card.attr('data-activation-time'));
    const upcoming = activation > now;
    const expiry = Number(card.attr('data-expiration-time'));
    const expired = expiry > 0 && expiry <= now;
    const unavailable = expired || Number(card.attr('data-remaining')) === 0;
    const saved = card.attr('data-saved') === '1';
    const busy = Boolean(pending[card.attr('data-id')]);

    card.find('.oms-coupon-timer').prop('hidden', !upcoming || unavailable);
    card.find('.oms-coupon-expire').prop('hidden', expired);
    card.toggleClass('oms-coupon-disable', unavailable);
    updateCountdown(card.find('.oms-coupon-timer .oms-coupon-countdown'), activation - now);
    updateCountdown(card.find('.oms-coupon-expire .oms-coupon-countdown'), expiry - now);

    if (button.is('a')) {
      button.prop('hidden', unavailable || upcoming);
      card.find('.oms-coupon-guest-status').prop('hidden', !unavailable)
        .text(expired ? strings.expired : strings.unavailable);
    } else {
      if (!button.data('default-label')) {
        button.data('default-label', button.text());
      }
      button.prop('disabled', saved || unavailable || upcoming || busy);
      button.text(
        saved ? strings.saved :
        expired ? strings.expired :
        unavailable ? strings.unavailable :
        busy ? strings.saving : button.data('default-label')
      );
    }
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

  cards.each(function () {
    const id = this.getAttribute('data-id');
    cardsById[id] = (cardsById[id] || $()).add(this);
  });
  updateCards();
  $(window).on('pageshow', updateCards);

  $(document).on('click', '.oms-coupon-user', function () {
    const button = $(this);
    const card = button.closest('.oms-coupon-wrapper');
    const id = card.attr('data-id');
    const feedback = card.find('.oms-coupon-feedback');

    updateCard(card, Date.now() / 1000);
    if (button.prop('disabled')) {
      return;
    }

    feedback.empty().removeAttr('data-state');
    pending[id] = true;
    updateCards();

    $.post(strings.ajax_url, {
      _ajax_nonce: strings.nonce,
      action: 'oms_coupon_save',
      id: id,
    }, null, 'json')
      .done(function (data) {
        if (data.status !== 'ok') {
          feedback.attr('data-state', 'error').text(data.message || strings.error);
          return;
        }

        cardsById[id].each(function () {
          const instance = $(this);
          const remaining = Math.max(0, Number(instance.attr('data-remaining')) - 1);
          instance.attr('data-saved', '1').attr('data-remaining', remaining);
          instance.find('.oms-coupon-remaining strong').text(remaining.toLocaleString());
        });
        feedback.attr('data-state', 'success').text(strings.saved_message);
      })
      .fail(function () {
        feedback.attr('data-state', 'error').text(strings.error);
      })
      .always(function () {
        delete pending[id];
        updateCards();
      });
  });
});
