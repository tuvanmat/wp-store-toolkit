document.addEventListener('DOMContentLoaded', function() {

    function closePopup(popup) {
        if (!popup) return;
        // Removing .visible fades the popup out (opacity) and then
        // hides it (visibility) via the CSS transition — no timer
        // needed here.
        popup.classList.remove('visible');
    }

    // Event delegation: a single listener on the body handles open and close.
    document.body.addEventListener('click', function(event) {

        // --- Open the popup ---
        const openButton = event.target.closest('.wpst-quick-order-open');
        if (openButton) {
            event.preventDefault();
            const popupId = openButton.dataset.popupId;
            const popup = document.getElementById(popupId);
            if (popup) {
                popup.classList.add('visible');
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
