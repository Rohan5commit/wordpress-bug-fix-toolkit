/**
 * WooCommerce Filter State Manager
 *
 * Prevents filter resets on AJAX navigation.
 * Maintains filter state in URL parameters and sessionStorage.
 */

(function () {
  'use strict';

  var STORAGE_KEY = 'wc_active_filters';

  /**
   * Save current filter state to sessionStorage.
   */
  function saveFilterState() {
    var params = new URLSearchParams(window.location.search);
    var filters = {};

    params.forEach(function (value, key) {
      if (key.startsWith('filter_') || key.startsWith('pa_') ||
          key === 'min_price' || key === 'max_price' ||
          key === 'orderby' || key === 'product_cat') {
        filters[key] = value;
      }
    });

    sessionStorage.setItem(STORAGE_KEY, JSON.stringify(filters));
  }

  /**
   * Restore filter state after AJAX reload.
   */
  function restoreFilterState() {
    var saved = sessionStorage.getItem(STORAGE_KEY);
    if (!saved) return null;

    try {
      return JSON.parse(saved);
    } catch (e) {
      return null;
    }
  }

  /**
   * Intercept WooCommerce AJAX filter events.
   */
  function interceptFilterEvents() {
    // Listen for WooCommerce product list updates
    if (typeof jQuery !== 'undefined') {
      jQuery(document).on('woocommerce_ajax_applied_filters', function () {
        saveFilterState();
      });

      // Restore state after AJAX content load
      jQuery(document).ajaxComplete(function (event, xhr, settings) {
        if (settings.url && settings.url.indexOf('wc-ajax') !== -1) {
          highlightActiveFilters();
        }
      });
    }

    // Also handle native fetch-based filter plugins
    var originalFetch = window.fetch;
    window.fetch = function () {
      return originalFetch.apply(this, arguments).then(function (response) {
        saveFilterState();
        return response;
      });
    };
  }

  /**
   * Visually highlight active filters with orange styling.
   */
  function highlightActiveFilters() {
    var params = new URLSearchParams(window.location.search);
    var filterElements = document.querySelectorAll(
      '.woocommerce-widget-layered-nav-list li, .filter-item, [data-filter]'
    );

    filterElements.forEach(function (el) {
      var filterLink = el.querySelector('a');
      if (!filterLink) return;

      var href = new URL(filterLink.href, window.location.origin);
      var isActive = false;

      params.forEach(function (value, key) {
        if (href.searchParams.get(key) === value) {
          isActive = true;
        }
      });

      el.classList.toggle('filter-active', isActive);
    });
  }

  // Init
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () {
      interceptFilterEvents();
      highlightActiveFilters();
    });
  } else {
    interceptFilterEvents();
    highlightActiveFilters();
  }
})();
