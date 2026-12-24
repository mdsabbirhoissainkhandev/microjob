(() => {
  const MicroJobUI = {
    init() {
      this.initMobileMenu();
      this.initSidebar();
      this.initPasswordToggle();
      this.initTabs();
      this.initModals();
      this.initActiveLinks();
      window.lucide?.createIcons();
    },

    initMobileMenu() {
      const toggle = document.querySelector('[data-mobile-menu-toggle]');
      const menu = document.querySelector('[data-mobile-menu]');
      toggle?.addEventListener('click', () => {
        const open = menu?.classList.toggle('open');
        toggle.setAttribute('aria-expanded', String(Boolean(open)));
      });
    },

    initSidebar() {
      const toggle = document.querySelector('[data-sidebar-toggle]');
      const sidebar = document.querySelector('[data-dashboard-sidebar]');
      toggle?.addEventListener('click', () => sidebar?.classList.toggle('open'));
      document.addEventListener('click', (event) => {
        if (window.innerWidth > 640 || !sidebar?.classList.contains('open')) return;
        if (!sidebar.contains(event.target) && !toggle?.contains(event.target)) {
          sidebar.classList.remove('open');
        }
      });
    },

    initPasswordToggle() {
      document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
          const input = document.getElementById(button.dataset.passwordToggle);
          if (!input) return;
          input.type = input.type === 'password' ? 'text' : 'password';
          button.setAttribute('aria-label', input.type === 'password' ? 'Show password' : 'Hide password');
        });
      });
    },

    initTabs() {
      document.querySelectorAll('[data-tab-target]').forEach((tab) => {
        tab.addEventListener('click', () => {
          const group = tab.dataset.tabGroup;
          document.querySelectorAll(`[data-tab-group="${group}"]`).forEach((item) => {
            item.classList.toggle('active', item === tab);
            item.setAttribute('aria-selected', String(item === tab));
          });
          document.querySelectorAll(`[data-tab-panel-group="${group}"]`).forEach((panel) => {
            panel.hidden = panel.dataset.tabPanel !== tab.dataset.tabTarget;
          });
        });
      });
    },

    initModals() {
      document.querySelectorAll('[data-modal-open]').forEach((button) => {
        button.addEventListener('click', () => {
          const modal = document.getElementById(button.dataset.modalOpen);
          modal?.classList.remove('modal-hidden');
          modal?.querySelector('[autofocus]')?.focus();
        });
      });
      document.querySelectorAll('[data-modal-close]').forEach((button) => {
        button.addEventListener('click', () => {
          document.getElementById(button.dataset.modalClose)?.classList.add('modal-hidden');
        });
      });
    },

    initActiveLinks() {
      const path = window.location.pathname.replace(/\/+$/, '') || '/';
      document.querySelectorAll('[data-active-link]').forEach((link) => {
        const href = link.getAttribute('href')?.replace(/\/+$/, '');
        if (href && path === href) link.classList.add('active');
      });
    },
  };

  window.MicroJobUI = MicroJobUI;
  document.addEventListener('DOMContentLoaded', () => MicroJobUI.init());
})();
