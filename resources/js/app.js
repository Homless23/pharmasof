import './bootstrap';
import './pos-terminal';

window.PharmaSoft = {
    version: '1.0.0',
};

document.addEventListener('click', (event) => {
    const button = event.target instanceof Element ? event.target.closest('[data-table-compact-toggle]') : null;
    if (!button) {
        return;
    }

    const target = button.getAttribute('data-table-target');
    if (!target) {
        return;
    }

    const table = document.querySelector(target);
    if (!(table instanceof HTMLElement)) {
        return;
    }

    table.classList.toggle('table-compact');
    button.textContent = table.classList.contains('table-compact') ? 'Normal' : 'Compact';
});

const modalTriggerById = new Map();
let activeModalId = null;

const getModal = (modalId) => {
    if (!modalId) {
        return null;
    }
    const modal = document.getElementById(modalId);
    if (!(modal instanceof HTMLElement) || !modal.classList.contains('modal-overlay')) {
        return null;
    }
    return modal;
};

const getFocusableElements = (container) => {
    if (!(container instanceof HTMLElement)) {
        return [];
    }
    return Array.from(container.querySelectorAll('a[href], button:not([disabled]), textarea:not([disabled]), input:not([disabled]), select:not([disabled]), [tabindex]:not([tabindex="-1"])'))
        .filter((element) => element instanceof HTMLElement && !element.hasAttribute('hidden'));
};

const syncTriggerExpanded = (modalId, expanded) => {
    document.querySelectorAll(`[aria-controls="${modalId}"]`).forEach((trigger) => {
        if (trigger instanceof HTMLElement) {
            trigger.setAttribute('aria-expanded', expanded ? 'true' : 'false');
        }
    });
};

const focusFirstInModal = (modalId) => {
    const modal = getModal(modalId);
    if (!modal) {
        return;
    }

    const modalContainer = modal.querySelector('.modal');
    if (modalContainer instanceof HTMLElement) {
        if (!modalContainer.hasAttribute('tabindex')) {
            modalContainer.setAttribute('tabindex', '-1');
        }
        const focusable = getFocusableElements(modalContainer);
        (focusable[0] || modalContainer).focus();
    } else {
        modal.focus();
    }
};

const setModalVisibility = (modalId, visible, trigger = null) => {
    const modal = getModal(modalId);
    if (!modal) {
        return;
    }

    if (visible) {
        modal.hidden = false;
        activeModalId = modalId;
        if (trigger instanceof HTMLElement) {
            modalTriggerById.set(modalId, trigger);
        }
        syncTriggerExpanded(modalId, true);
        focusFirstInModal(modalId);
        return;
    }

    modal.hidden = true;
    syncTriggerExpanded(modalId, false);
    const origin = modalTriggerById.get(modalId);
    if (origin instanceof HTMLElement) {
        origin.focus();
    } else if (document.body instanceof HTMLElement) {
        document.body.focus();
    }
    modalTriggerById.delete(modalId);
    if (activeModalId === modalId) {
        activeModalId = null;
    }
};

const closeAllModals = () => {
    document.querySelectorAll('.modal-overlay').forEach((element) => {
        if (element instanceof HTMLElement) {
            setModalVisibility(element.id, false);
        }
    });
};

document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) {
        return;
    }

    const openTrigger = event.target.closest('[data-modal-open]');
    if (openTrigger) {
        const targetModalId = openTrigger.getAttribute('data-modal-open');
        if (!targetModalId) {
            return;
        }

        if (activeModalId && activeModalId !== targetModalId) {
            setModalVisibility(activeModalId, false);
        }

        setModalVisibility(targetModalId, true, openTrigger);
        return;
    }

    const closeTrigger = event.target.closest('[data-modal-close]');
    if (closeTrigger) {
        const targetModalId = closeTrigger.getAttribute('data-modal-target');
        if (targetModalId) {
            setModalVisibility(targetModalId, false);
            return;
        }

        const parentModal = closeTrigger.closest('.modal-overlay');
        if (parentModal instanceof HTMLElement) {
            setModalVisibility(parentModal.id, false);
        }
        return;
    }

    const overlay = event.target.closest('.modal-overlay');
    if (overlay && event.target === overlay && overlay instanceof HTMLElement) {
        setModalVisibility(overlay.id, false);
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Tab' && activeModalId) {
        const overlay = getModal(activeModalId);
        const modal = overlay?.querySelector('.modal');

        const noTrap =
            (overlay instanceof HTMLElement && overlay.hasAttribute('data-modal-no-trap')) ||
            (modal instanceof HTMLElement && modal.hasAttribute('data-modal-no-trap'));

        if (noTrap) {
            return;
        }

        if (modal instanceof HTMLElement) {
            const focusable = getFocusableElements(modal);
            if (focusable.length) {
                const first = focusable[0];
                const last = focusable[focusable.length - 1];
                const current = document.activeElement;

                if (event.shiftKey && current === first) {
                    event.preventDefault();
                    last.focus();
                    return;
                }

                if (!event.shiftKey && current === last) {
                    event.preventDefault();
                    first.focus();
                    return;
                }
            } else {
                event.preventDefault();
                modal.focus();
                return;
            }
        }
    }

    if (event.key === 'Escape' && activeModalId) {
        closeAllModals();
    }
});

(function () {
  const LANG_KEY = 'pharmasoft_lang';

  function applyLang(lang) {
    document.body.classList.toggle('lang-np', lang === 'np');
    document.querySelectorAll('[data-en][data-np]')
      .forEach(el => {
        if (!(el instanceof HTMLElement)) {
          return;
        }
        el.textContent = lang === 'np'
          ? el.dataset.np
          : el.dataset.en;
      });
  }

  document.addEventListener('DOMContentLoaded', () => {
    const saved = localStorage.getItem(LANG_KEY) || 'en';
    applyLang(saved);

    document.querySelectorAll('[data-lang-toggle]')
      .forEach(btn => {
        btn.addEventListener('click', () => {
          const current = localStorage.getItem(LANG_KEY)
            || 'en';
          const next = current === 'en' ? 'np' : 'en';
          localStorage.setItem(LANG_KEY, next);
          applyLang(next);
        });
      });
  });
})();
