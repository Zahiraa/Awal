import "./bootstrap.js";
/*
 * Welcome to your app's main JavaScript file!
 *
 * We recommend including the built version of this JavaScript file
 * (and its CSS file) in your base layout (base.html.twig).
 */

// any CSS you import will output into a single css file (app.css in this case)
import "./styles/app.css";

// Function to animate counter
function animateCounter(counter) {
  const target = parseInt(counter.getAttribute("data-target"));
  const suffix = counter.getAttribute("data-suffix") || "";
  const duration = 2000; // 2 seconds
  const increment = target / (duration / 16);
  let current = 0;

  const timer = setInterval(() => {
    current += increment;
    if (current >= target) {
      current = target;
      clearInterval(timer);
    }

    // Format the number
    let displayValue;
    if (suffix === "k" && current >= 1000) {
      displayValue =
        (current / 1000).toFixed(current % 1000 === 0 ? 0 : 1) + "k";
    } else {
      displayValue = Math.floor(current).toLocaleString();
    }

    counter.textContent = displayValue;
  }, 16);
}

// Function to initialize counter animations
function initializeCounterAnimations() {
  const counters = document.querySelectorAll(".counter");
  const statsSection = document.getElementById("stats-section");

  if (!statsSection || counters.length === 0) {
    return; // No stats section or counters found, exit early
  }

  // Check if animations have already been initialized for this section
  if (statsSection.hasAttribute("data-animations-initialized")) {
    return;
  }

  // Mark this section as initialized
  statsSection.setAttribute("data-animations-initialized", "true");

  // Intersection Observer to trigger animation when section is visible
  const observer = new IntersectionObserver(
    (entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          // Start animations for all counters
          counters.forEach((counter) => {
            // Only animate if not already animated
            if (!counter.hasAttribute("data-animated")) {
              counter.setAttribute("data-animated", "true");
              animateCounter(counter);
            }
          });

          // Stop observing after animation starts
          observer.unobserve(entry.target);
        }
      });
    },
    {
      threshold: 0.5,
    }
  );

  observer.observe(statsSection);
}



// Open/close the mobile menu and keep the button state (icon + aria) in sync
function setMobileMenu(open) {
  const button = document.getElementById("mobile-menu-button");
  const menu = document.getElementById("mobile-menu");
  if (!button || !menu) return;

  menu.classList.toggle("hidden", !open);
  button.setAttribute("aria-expanded", open ? "true" : "false");
  button.querySelector("[data-icon='open']")?.classList.toggle("hidden", open);
  button.querySelector("[data-icon='close']")?.classList.toggle("hidden", !open);
}
window.setMobileMenu = setMobileMenu;

// Main initialization function
function initializeApp() {
  // Initialize counter animations
  initializeCounterAnimations();

  // Use event delegation for mobile menu button (works for dynamically added elements)
  document.addEventListener("click", function (event) {
    const mobileMenuButton = document.getElementById("mobile-menu-button");
    const mobileMenu = document.getElementById("mobile-menu");
    if (!mobileMenuButton || !mobileMenu) return;

    if (event.target.closest("#mobile-menu-button")) {
      setMobileMenu(mobileMenu.classList.contains("hidden"));
      return;
    }

    // Close mobile menu when clicking outside
    if (!mobileMenu.contains(event.target)) {
      setMobileMenu(false);
    }
  });

  // Close mobile menu with Escape and give focus back to the button
  document.addEventListener("keydown", function (event) {
    const mobileMenu = document.getElementById("mobile-menu");
    if (event.key === "Escape" && mobileMenu && !mobileMenu.classList.contains("hidden")) {
      setMobileMenu(false);
      document.getElementById("mobile-menu-button")?.focus();
    }
  });

  // Use event delegation for user dropdown menu (works for dynamically added elements)
  document.addEventListener("click", function (event) {
    const userMenuButton = document.getElementById("user-menu-button");
    const userDropdown = document.getElementById("user-dropdown");

    if (event.target.closest("#user-menu-button")) {
      if (userDropdown) {
        userDropdown.classList.contains("hidden")
          ? userDropdown.classList.remove("hidden")
          : userDropdown.classList.add("hidden");
      }
    }

    // Close user dropdown when clicking outside
    if (
      userMenuButton &&
      userDropdown &&
      !userMenuButton.contains(event.target) &&
      !userDropdown.contains(event.target)
    ) {
      userDropdown.classList.add("hidden");
    }
  });

  // Use event delegation for copy link
  document.addEventListener("click", function (event) {
    if (event.target.closest("#copy-link")) {
      copyLink();
    }
  });
}

// Initialize on DOM ready
document.addEventListener("DOMContentLoaded", function () {
  initializeApp();
});

// Reinitialize animations when content might have changed (e.g., after redirects)
document.addEventListener("turbo:load", function () {
  initializeCounterAnimations();
});

// Also reinitialize after a short delay to catch any dynamic content loading
window.addEventListener("load", function () {
  setTimeout(() => {
    initializeCounterAnimations();
  }, 100);
});
