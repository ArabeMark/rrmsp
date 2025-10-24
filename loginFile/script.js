// script.js (robust with Password Toggle + Navigation)
document.addEventListener("DOMContentLoaded", function () {
  const registerButton = document.getElementById("register");
  const loginButton = document.getElementById("login");
  const container = document.getElementById("container");

  // --- Login/Register Panel Toggle Logic ---
  if (registerButton && container) {
    registerButton.addEventListener("click", () => {
      container.classList.add("right-panel-active");
    });
  }
  if (loginButton && container) {
    loginButton.addEventListener("click", () => {
      container.classList.remove("right-panel-active");
    });
  }

  // --- Password Show/Hide Toggle Logic ---
  const togglePasswords = document.querySelectorAll(".toggle-password");

  togglePasswords.forEach(toggle => {
    toggle.addEventListener("click", function () {
      // Get the ID of the target password input
      const targetId = this.getAttribute("data-target");
      const passwordInput = document.getElementById(targetId);

      if (passwordInput) {
        // Toggle the type attribute
        const type =
          passwordInput.getAttribute("type") === "password"
            ? "text"
            : "password";
        passwordInput.setAttribute("type", type);

        // Toggle the icon (lni-eye vs lni-eye-alt)
        this.classList.toggle("lni-eye");
        this.classList.toggle("lni-eye-alt");
      }
    });
  });

  // --- How to Help Dropdown Navigation ---
  const helpSelector = document.querySelector(".How_to_help_selector");
  if (helpSelector) {
    helpSelector.addEventListener("change", function () {
      const value = this.value;
      if (value) {
        window.location.href = value;
      }
    });
  }
});