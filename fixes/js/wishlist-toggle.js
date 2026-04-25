/**
 * Wishlist Heart Icon Toggle
 *
 * Provides reliable fill/unfill toggle for wishlist heart icons.
 * Works with YITH WooCommerce Wishlist and custom implementations.
 */

(function () {
  'use strict';

  const SELECTORS = {
    heartIcon: '.wishlist-toggle, .yith-wcwl-add-to-wishlist a',
    productCard: '.product, .product-card',
    filledClass: 'wishlist-filled',
    activeClass: 'wishlist-active',
  };

  function initWishlistToggle() {
    document.addEventListener('click', function (e) {
      const heartBtn = e.target.closest(SELECTORS.heartIcon);
      if (!heartBtn) return;

      e.preventDefault();
      e.stopPropagation();

      const isFilled = heartBtn.classList.contains(SELECTORS.filledClass);

      if (isFilled) {
        removeFromWishlist(heartBtn);
      } else {
        addToWishlist(heartBtn);
      }
    });
  }

  function addToWishlist(btn) {
    btn.classList.add(SELECTORS.filledClass);
    btn.classList.add(SELECTORS.activeClass);
    btn.setAttribute('aria-label', 'Remove from wishlist');

    // Animate
    btn.style.transform = 'scale(1.3)';
    setTimeout(function () {
      btn.style.transform = 'scale(1)';
    }, 200);
  }

  function removeFromWishlist(btn) {
    btn.classList.remove(SELECTORS.filledClass);
    btn.classList.remove(SELECTORS.activeClass);
    btn.setAttribute('aria-label', 'Add to wishlist');
  }

  /**
   * Add heart icons to product cards in listing/category views.
   */
  function addHeartsToProductCards() {
    var cards = document.querySelectorAll(SELECTORS.productCard);

    cards.forEach(function (card) {
      if (card.querySelector(SELECTORS.heartIcon)) return;

      var heart = document.createElement('button');
      heart.className = 'wishlist-toggle';
      heart.setAttribute('aria-label', 'Add to wishlist');
      heart.innerHTML = '<svg viewBox="0 0 24 24" width="20" height="20">' +
        '<path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 ' +
        '2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 ' +
        '14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 ' +
        '11.54L12 21.35z" fill="none" stroke="currentColor" ' +
        'stroke-width="2"/></svg>';

      var imgContainer = card.querySelector('.attachment-woocommerce_thumbnail, .wp-post-image');
      if (imgContainer) {
        imgContainer.parentElement.style.position = 'relative';
        heart.style.cssText = 'position:absolute;top:10px;right:10px;' +
          'z-index:10;background:white;border:none;border-radius:50%;' +
          'width:36px;height:36px;cursor:pointer;display:flex;' +
          'align-items:center;justify-content:center;box-shadow:0 2px 4px rgba(0,0,0,0.1);';
        imgContainer.parentElement.appendChild(heart);
      }
    });
  }

  // CSS for filled state
  function injectStyles() {
    var style = document.createElement('style');
    style.textContent =
      '.wishlist-toggle { transition: transform 0.2s ease; }' +
      '.wishlist-filled svg path { fill: #e74c3c; stroke: #e74c3c; }' +
      '.wishlist-toggle:hover { transform: scale(1.1); }';
    document.head.appendChild(style);
  }

  // Init
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () {
      injectStyles();
      initWishlistToggle();
      addHeartsToProductCards();
    });
  } else {
    injectStyles();
    initWishlistToggle();
    addHeartsToProductCards();
  }
})();
