document.addEventListener('DOMContentLoaded', function () {
    const guideModals = document.querySelectorAll('.import-guide-modal');

    if (!guideModals.length) {
        return;
    }

    let activeModal = null;
    let activeTrigger = null;
    let previousOverflow = '';

    // PINDAHKAN MODAL KE BODY
    guideModals.forEach(function (modal) {
        document.body.appendChild(modal);
    });

    // BUKA MODAL
    function openGuideModal(modalId, trigger) {
        const modal = document.getElementById(modalId);

        if (!modal || activeModal === modal) {
            return;
        }

        if (activeModal) {
            closeGuideModal(activeModal);
        }

        activeModal = modal;
        activeTrigger = trigger;
        previousOverflow = document.body.style.overflow;

        modal.removeAttribute('inert');
        modal.setAttribute('aria-hidden', 'false');
        modal.classList.add('show');

        trigger.setAttribute('aria-expanded', 'true');

        document.body.style.overflow = 'hidden';

        const dialog = modal.querySelector('.import-guide-dialog');

        if (dialog) {
            dialog.focus();
        }
    }

    // TUTUP MODAL
    function closeGuideModal(modal) {
        if (!modal || modal !== activeModal) {
            return;
        }

        if (activeTrigger && document.contains(activeTrigger)) {
            activeTrigger.setAttribute('aria-expanded', 'false');
            activeTrigger.focus();
        }

        modal.classList.remove('show');
        modal.setAttribute('aria-hidden', 'true');
        modal.setAttribute('inert', '');

        document.body.style.overflow = previousOverflow;

        activeModal = null;
        activeTrigger = null;
        previousOverflow = '';
    }

    // EVENT TOMBOL MODAL
    document.addEventListener('click', function (event) {
        const openButton = event.target.closest('[data-import-guide-open]');
        const closeButton = event.target.closest('[data-import-guide-close]');

        if (openButton) {
            const modalId = openButton.dataset.importGuideOpen;

            openGuideModal(modalId, openButton);
            return;
        }

        if (closeButton) {
            const modal = closeButton.closest('.import-guide-modal');

            closeGuideModal(modal);
        }
    });

    // EVENT KEYBOARD
    document.addEventListener('keydown', function (event) {
        if (!activeModal) {
            return;
        }

        if (event.key === 'Escape') {
            event.preventDefault();
            closeGuideModal(activeModal);
            return;
        }

        if (event.key !== 'Tab') {
            return;
        }

        const focusableElements = Array.from(
            activeModal.querySelectorAll('button:not([disabled]), a[href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])')
        ).filter(function (element) {
            return element.getClientRects().length > 0;
        });

        if (!focusableElements.length) {
            event.preventDefault();
            activeModal.querySelector('.import-guide-dialog')?.focus();
            return;
        }

        const firstElement = focusableElements[0];
        const lastElement = focusableElements[focusableElements.length - 1];
        const focusedElement = document.activeElement;

        if (!activeModal.contains(focusedElement) || !focusableElements.includes(focusedElement)) {
            event.preventDefault();

            if (event.shiftKey) {
                lastElement.focus();
            } else {
                firstElement.focus();
            }

            return;
        }

        if (event.shiftKey && focusedElement === firstElement) {
            event.preventDefault();
            lastElement.focus();
        } else if (!event.shiftKey && focusedElement === lastElement) {
            event.preventDefault();
            firstElement.focus();
        }
    });
});