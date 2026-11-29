/**
 * Teguh Furniture - Smooth Page Transitions and UI Micro-interactions
 * Powered by GSAP with robust fallbacks
 */

(function () {
  'use strict';

  // Inject Overlay DOM if not present
  function ensureTransitionOverlay() {
    if (!document.querySelector('.tf-page-transition-overlay')) {
      const overlay = document.createElement('div');
      overlay.className = 'tf-page-transition-overlay';
      overlay.innerHTML = '<div class="tf-transition-spinner"></div>';
      document.body.appendChild(overlay);
    }
  }

  // Handle Entrance Animation
  function playEntranceAnimation() {
    const overlay = document.querySelector('.tf-page-transition-overlay');
    if (window.gsap) {
      if (overlay) {
        gsap.to(overlay, {
          yPercent: -100,
          duration: 0.45,
          ease: 'power2.inOut',
          onComplete: () => {
            gsap.set(overlay, { yPercent: 100 });
          }
        });
      }

      // Stagger elements marked with .gsap-reveal or standard cards
      const reveals = document.querySelectorAll('.collection-item, .featured-grid, .box, .card, .product-top-section, .left-panel, .visual-section, .cart-item-card, .table-container');
      if (reveals.length > 0) {
        gsap.from(reveals, {
          y: 24,
          opacity: 0,
          duration: 0.65,
          stagger: 0.08,
          ease: 'power3.out',
          clearProps: 'all'
        });
      }
    } else {
      if (overlay) {
        overlay.style.transition = 'transform 0.4s ease';
        overlay.style.transform = 'translateY(-100%)';
        setTimeout(() => {
          overlay.style.transform = 'translateY(100%)';
        }, 450);
      }
    }
  }

  // Intercept internal link clicks for smooth page exit animation
  function setupExitTransitions() {
    document.addEventListener('click', function (e) {
      // Find closest link
      const target = e.target.closest('a');
      if (!target) return;

      const href = target.getAttribute('href');
      const targetAttr = target.getAttribute('target');

      // Skip invalid, anchor-only, external, or special links
      if (
        !href ||
        href.startsWith('#') ||
        href.startsWith('javascript:') ||
        href.startsWith('mailto:') ||
        href.startsWith('tel:') ||
        targetAttr === '_blank' ||
        e.ctrlKey ||
        e.metaKey ||
        e.shiftKey
      ) {
        return;
      }

      // Check if internal page
      const currentHost = window.location.host;
      const targetHost = target.host;
      if (targetHost && targetHost !== currentHost) return;

      // Avoid looping to same exact page
      if (target.pathname === window.location.pathname && target.search === window.location.search) {
        return;
      }

      e.preventDefault();

      const overlay = document.querySelector('.tf-page-transition-overlay');
      if (window.gsap && overlay) {
        gsap.to(overlay, {
          yPercent: 0,
          duration: 0.35,
          ease: 'power2.inOut',
          onComplete: () => {
            window.location.href = href;
          }
        });
      } else if (overlay) {
        overlay.style.transition = 'transform 0.3s ease';
        overlay.style.transform = 'translateY(0%)';
        setTimeout(() => {
          window.location.href = href;
        }, 320);
      } else {
        window.location.href = href;
      }
    });
  }

  // Page Load / Restore
  document.addEventListener('DOMContentLoaded', () => {
    ensureTransitionOverlay();
    playEntranceAnimation();
    setupExitTransitions();
  });

  window.addEventListener('pageshow', (event) => {
    if (event.persisted) {
      const overlay = document.querySelector('.tf-page-transition-overlay');
      if (overlay) {
        if (window.gsap) {
          gsap.set(overlay, { yPercent: 100 });
        } else {
          overlay.style.transform = 'translateY(100%)';
        }
      }
    }
  });
})();
