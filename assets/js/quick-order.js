/**
 * Quick Order popup behaviour.
 *
 * The popup is a dialog: opening it moves focus inside (to the close
 * button) and locks the page behind it, closing it returns focus to
 * the button that opened it. It closes from the close button, from a
 * click on the overlay, or from the Escape key.
 */
document.addEventListener('DOMContentLoaded', function() {

    // The button that opened the currently open popup, so focus can
    // go back to it when the popup closes.
    let lastTrigger = null;

    function openPopup(popup, trigger) {
        popup.classList.add('visible');
        lastTrigger = trigger || null;

        if (trigger) {
            trigger.setAttribute('aria-expanded', 'true');
        }

        // Lock the page behind the popup while it is open.
        document.body.classList.add('wpst-quick-order-open');

        // Move focus inside the dialog: the close button is first.
        const closeButton = popup.querySelector('.wpst-quick-order-popup-close');
        if (closeButton) {
            closeButton.focus();
        }
    }

    function closePopup(popup) {
        if (!popup) return;
        // Removing .visible fades the popup out (opacity) and then
        // hides it (visibility) via the CSS transition — no timer
        // needed here.
        popup.classList.remove('visible');

        // Reset every button that opens this popup.
        const triggers = document.querySelectorAll('[data-popup-id="' + popup.id + '"]');
        triggers.forEach(function(trigger) {
            trigger.setAttribute('aria-expanded', 'false');
        });

        // Unlock the page only when no popup is left open.
        if (!document.querySelector('.wpst-quick-order-popup.visible')) {
            document.body.classList.remove('wpst-quick-order-open');
        }

        // Return focus to the button that opened the popup.
        if (lastTrigger && document.contains(lastTrigger)) {
            lastTrigger.focus();
            lastTrigger = null;
        }
    }

    // Escape closes whichever popup is open.
    document.addEventListener('keydown', function(event) {
        if ('Escape' !== event.key) {
            return;
        }
        const openPopupElement = document.querySelector('.wpst-quick-order-popup.visible');
        if (openPopupElement) {
            closePopup(openPopupElement);
        }
    });

    // Event delegation: a single listener on the body handles open and close.
    document.body.addEventListener('click', function(event) {

        // --- Open the popup ---
        const openButton = event.target.closest('.wpst-quick-order-open');
        if (openButton) {
            event.preventDefault();
            const popupId = openButton.dataset.popupId;
            const popup = document.getElementById(popupId);
            if (popup) {
                openPopup(popup, openButton);
            }
            return;
        }

        // --- Close the popup ---
        // 1. The 'x' button.
        const closeButton = event.target.closest('.wpst-quick-order-popup-close');
        if (closeButton) {
            closePopup(closeButton.closest('.wpst-quick-order-popup'));
            return;
        }

        // 2. A click outside the content area.
        // event.target is the popup overlay itself (the dimmed area).
        if (event.target.matches('.wpst-quick-order-popup.visible')) {
            closePopup(event.target);
            return;
        }
    });
});
