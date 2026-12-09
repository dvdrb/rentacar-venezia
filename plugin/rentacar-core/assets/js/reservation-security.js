
(() => {
  'use strict';

  const config = window.rentacarReservationSecurity;
  if (!config?.endpoint) return;

  const preparing = new WeakSet();
  const ready = new WeakSet();

  const findForm = (target) =>
    target instanceof Element
      ? target.closest('form[data-reservation-form]')
      : null;

  const now = () => Math.floor(Date.now() / 1000);

  // Replace timestamps embedded in cached page HTML.
  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('form[data-reservation-form]').forEach((form) => {
      const field = form.querySelector('[name="started_at"]');
      if (field) field.value = String(now());
    });
  });

  // Record when the visitor actually begins interacting with the form.
  const markStarted = (event) => {
    const form = findForm(event.target);
    if (!form) return;

    if (event.target.closest('button[type="submit"]')) return;

    const field = form.querySelector('[name="started_at"]');
    if (!field) return;

    const age = now() - Number(field.value);

    if (form.dataset.reservationStarted !== '1' || age > 82800) {
      field.value = String(now());
      form.dataset.reservationStarted = '1';
    }
  };

  ['pointerdown', 'focusin', 'keydown'].forEach((name) => {
    window.addEventListener(name, markStarted, true);
  });

  // Intercept the first submission to refresh the nonce.
  // The second submission is passed to the existing booking handler.
  window.addEventListener('submit', async (event) => {
    const form = event.target;

    if (!(form instanceof HTMLFormElement) ||
        !form.matches('[data-reservation-form]')) {
      return;
    }

    if (ready.has(form)) {
      ready.delete(form);
      return;
    }

    event.preventDefault();
    event.stopImmediatePropagation();

    if (preparing.has(form)) return;
    preparing.add(form);

    const submitter = event.submitter;

    try {
      const response = await fetch(config.endpoint, {
        method: 'POST',
        credentials: 'same-origin',
        cache: 'no-store',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: new URLSearchParams({
          action: 'rentacar_fresh_reservation_nonce'
        })
      });

      if (!response.ok) throw new Error('Nonce request failed');

      const result = await response.json();
      const nonce = result?.data?.nonce;

      if (!result.success || typeof nonce !== 'string' || !nonce) {
        throw new Error('Invalid nonce response');
      }

      const nonceField = form.querySelector(
        '[name="rentacar_reservation_nonce"]'
      );

      if (!nonceField) throw new Error('Nonce field missing');

      nonceField.value = nonce;

      // Let the existing reservation JavaScript handle the real submission.
      ready.add(form);

      if (submitter?.form === form) {
        form.requestSubmit(submitter);
      } else {
        form.requestSubmit();
      }
    } catch (error) {
      ready.delete(form);

      const errorBox = form.querySelector('[data-reservation-errors]');
      if (errorBox) {
        errorBox.textContent =
          'Unable to prepare the reservation. Please try again.';
        errorBox.hidden = false;
        errorBox.focus();
      }

      console.error('Reservation security request failed:', error);
    } finally {
      preparing.delete(form);
    }
  }, true);
})();
