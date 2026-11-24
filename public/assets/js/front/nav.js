(function () {
  'use strict';

  var header = document.getElementById('site-nav-header');
  var logoLight = document.getElementById('nav-logo-light');
  var logoDark = document.getElementById('nav-logo-dark');
  var isOverlay = header && header.getAttribute('data-overlay') === 'true';

  // 1. Translucent-to-frosted-glass scroll transition (homepage overlay mode only)
  var lastHeaderScrolled = false;
  function syncHeaderScroll() {
    if (!header || !isOverlay) return;
    var scrolled = window.scrollY > 40;
    if (scrolled === lastHeaderScrolled) return;
    lastHeaderScrolled = scrolled;
    header.classList.toggle('is-scrolled', scrolled);
    if (logoLight && logoDark) {
      logoLight.classList.toggle('opacity-0', scrolled);
      logoLight.classList.toggle('pointer-events-none', scrolled);
      logoDark.classList.toggle('opacity-0', !scrolled);
      logoDark.classList.toggle('pointer-events-none', !scrolled);
    }
  }

  if (isOverlay) {
    window.addEventListener('scroll', syncHeaderScroll, { passive: true });
    requestAnimationFrame(syncHeaderScroll);
  }

  // Prevent '#' noop parent menu links from jumping to page top
  document.querySelectorAll('[data-nav-noop="true"]').forEach(function (link) {
    link.addEventListener('click', function (e) {
      e.preventDefault();
    });
  });

  // 2. Desktop / Header Search Popover
  var searchToggle = document.getElementById('site-search-toggle');
  var searchPanel = document.getElementById('site-search-panel');
  var searchInput = document.getElementById('site-search-input');

  function setSearchOpen(open) {
    if (!searchPanel || !searchToggle) return;
    searchPanel.setAttribute('data-open', open ? 'true' : 'false');
    searchToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (open && searchInput) {
      setTimeout(function () {
        searchInput.focus();
      }, 40);
    }
  }

  if (searchToggle && searchPanel) {
    searchToggle.addEventListener('click', function (e) {
      e.stopPropagation();
      var currentlyOpen = searchPanel.getAttribute('data-open') === 'true';
      setSearchOpen(!currentlyOpen);
    });

    document.addEventListener('click', function (e) {
      if (
        searchPanel.getAttribute('data-open') === 'true' &&
        !searchPanel.contains(e.target) &&
        !searchToggle.contains(e.target)
      ) {
        setSearchOpen(false);
      }
    });
  }

  // 3. Slide-over Mobile Drawer
  var navMenuBtn = document.getElementById('mobile-menu-open');
  var mobileDrawer = document.getElementById('mobile-drawer');
  var mobilePanel = document.getElementById('mobile-drawer-panel');
  var mobileBackdrop = document.getElementById('mobile-drawer-backdrop');
  var mobileClose = document.getElementById('mobile-menu-close');

  function setDrawerOpen(open) {
    if (!mobileDrawer || !mobilePanel || !mobileBackdrop) return;
    if (open) {
      setSearchOpen(false);
      mobileDrawer.inert = false;
      mobileDrawer.classList.remove('pointer-events-none');
      mobileDrawer.setAttribute('aria-hidden', 'false');
      mobileBackdrop.classList.remove('opacity-0');
      mobilePanel.classList.remove('translate-x-full');
      document.body.style.overflow = 'hidden';
      if (navMenuBtn) navMenuBtn.setAttribute('aria-expanded', 'true');
    } else {
      mobileBackdrop.classList.add('opacity-0');
      mobilePanel.classList.add('translate-x-full');
      mobileDrawer.setAttribute('aria-hidden', 'true');
      mobileDrawer.inert = true;
      document.body.style.overflow = '';
      if (navMenuBtn) navMenuBtn.setAttribute('aria-expanded', 'false');
      setTimeout(function () {
        mobileDrawer.classList.add('pointer-events-none');
      }, 280);
    }
  }

  if (navMenuBtn) navMenuBtn.addEventListener('click', function () { setDrawerOpen(true); });
  if (mobileClose) mobileClose.addEventListener('click', function () { setDrawerOpen(false); });
  if (mobileBackdrop) mobileBackdrop.addEventListener('click', function () { setDrawerOpen(false); });
  document.querySelectorAll('[data-drawer-link]').forEach(function (link) {
    link.addEventListener('click', function () { setDrawerOpen(false); });
  });

  // 4. Mobile Drawer KnpMenu Submenu Accordions
  document.querySelectorAll('[data-mobile-accordion-toggle]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var parentItem = btn.closest('li');
      if (!parentItem) return;
      var panel = parentItem.querySelector('[data-mobile-accordion-panel]');
      var icon = btn.querySelector('[data-accordion-icon]');
      if (!panel) return;
      var nextOpen = panel.getAttribute('data-open') !== 'true';
      panel.setAttribute('data-open', nextOpen ? 'true' : 'false');
      btn.setAttribute('aria-expanded', nextOpen ? 'true' : 'false');
      if (icon) {
        icon.classList.toggle('rotate-180', nextOpen);
      }
    });
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      setSearchOpen(false);
      setDrawerOpen(false);
    }
  });

  // 5. Site-wide Floating Utility Rail (auto-reveals after Hero on overlay Homepage) & Click-to-Top
  var prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var contactRail = document.getElementById('floating-contact-rail');
  var scrollTopButtons = [
    document.getElementById('btn-scroll-top'),
    document.getElementById('btn-scroll-top-mobile'),
  ].filter(Boolean);

  if (contactRail || scrollTopButtons.length > 0) {
    var lastFloatShow = null;
    function syncFloatingControls() {
      var show = window.scrollY > 300;
      if (show === lastFloatShow) return;
      lastFloatShow = show;
      if (contactRail && isOverlay) {
        contactRail.classList.toggle('opacity-0', !show);
        contactRail.classList.toggle('pointer-events-none', !show);
        contactRail.classList.toggle('translate-y-3', !show);
      }
      scrollTopButtons.forEach(function (btn) {
        btn.classList.toggle('opacity-0', !show);
        btn.classList.toggle('pointer-events-none', !show);
        btn.classList.toggle('translate-y-2', !show);
      });
    }

    window.addEventListener('scroll', syncFloatingControls, { passive: true });
    requestAnimationFrame(syncFloatingControls);

    scrollTopButtons.forEach(function (btn) {
      btn.addEventListener('click', function () {
        window.scrollTo({ top: 0, behavior: prefersReduced ? 'auto' : 'smooth' });
      });
    });
  }

  // 6. Native fallback for legacy CMS/widget img.lazyload[data-src] (e.g., DMCA badge or older post HTML)
  document.querySelectorAll('img.lazyload[data-src], img[data-src]').forEach(function (img) {
    var dataSrc = img.getAttribute('data-src');
    if (dataSrc && (!img.getAttribute('src') || img.getAttribute('src').indexOf('data:image/gif') === 0)) {
      img.setAttribute('loading', 'lazy');
      img.setAttribute('decoding', 'async');
      img.setAttribute('src', dataSrc);
      img.classList.remove('lazyload');
    }
  });
})();
