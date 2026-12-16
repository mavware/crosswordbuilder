import { crosswordGrid } from './crossword-grid.js';
import { crosswordSolver } from './crossword-solver.js';
import { metaAnswerEntry } from './meta-answer-entry.js';
import { newPuzzleDimensions } from './new-puzzle-dimensions.js';
import { passkeyConfirm, passkeyLogin, passkeyManager } from './passkeys.js';
import { pdfPreview } from './pdf-preview.js';
import './pwa.js';

document.addEventListener('alpine:init', () => {
    Alpine.data('crosswordGrid', crosswordGrid);
    Alpine.data('crosswordSolver', crosswordSolver);
    Alpine.data('metaAnswerEntry', metaAnswerEntry);
    Alpine.data('newPuzzleDimensions', newPuzzleDimensions);
    Alpine.data('pdfPreview', pdfPreview);
    Alpine.data('passkeyLogin', passkeyLogin);
    Alpine.data('passkeyConfirm', passkeyConfirm);
    Alpine.data('passkeyManager', passkeyManager);
});

// Bridge Alpine `notify` events (dispatched by autofill, AI fill, and clue generation)
// to Flux toasts. Maps our internal `type` to Flux's `variant` vocabulary.
window.addEventListener('notify', (event) => {
    if (typeof window.Flux?.toast !== 'function') return;

    const { message, type } = event.detail ?? {};
    if (!message) return;

    const variant = type === 'error' ? 'danger' : (type ?? 'success');

    window.Flux.toast({ text: message, variant });
});

// Flux's popoverable helper returns focus to document.activeElement when a
// popover closes, which can fire focusin and call showPopover() synchronously
// inside beforetoggle while a popover show/hide operation is still active.
// Newer Chromium throws InvalidStateError on re-entrant showPopover() calls.
if (
    typeof HTMLElement !== 'undefined'
    && typeof HTMLElement.prototype.showPopover === 'function'
    && typeof HTMLElement.prototype.hidePopover === 'function'
) {
    const originalShowPopover = HTMLElement.prototype.showPopover;
    const originalHidePopover = HTMLElement.prototype.hidePopover;
    const pendingShows = new WeakMap();
    let popoverTransitionDepth = 0;

    HTMLElement.prototype.showPopover = function (...args) {
        if (popoverTransitionDepth > 0) {
            pendingShows.set(this, args);
            queueMicrotask(() => {
                const queuedArgs = pendingShows.get(this);
                pendingShows.delete(this);

                if (!queuedArgs || !this.isConnected || this.matches(':popover-open')) {
                    return;
                }

                this.showPopover(...queuedArgs);
            });

            return;
        }

        popoverTransitionDepth++;
        try {
            return originalShowPopover.apply(this, args);
        } finally {
            popoverTransitionDepth--;
        }
    };

    HTMLElement.prototype.hidePopover = function () {
        pendingShows.delete(this);

        const suppressTooltipRefocus =
            this.hasAttribute('data-flux-tooltip-content') && !this.closest('ui-tooltip[interactive]');
        const originalFocus = suppressTooltipRefocus ? HTMLElement.prototype.focus : null;

        if (suppressTooltipRefocus) {
            HTMLElement.prototype.focus = () => {};
        }

        popoverTransitionDepth++;
        try {
            return originalHidePopover.call(this);
        } finally {
            popoverTransitionDepth--;
            if (originalFocus) {
                HTMLElement.prototype.focus = originalFocus;
            }
        }
    };
}
