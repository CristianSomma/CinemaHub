/* Small progressive enhancement for the existing password visibility controls. */

document.querySelectorAll("[data-pw-toggle]").forEach((toggleButton) => {
  const passwordInputId = toggleButton.getAttribute("aria-controls");
  const passwordInput = passwordInputId
    ? document.getElementById(passwordInputId)
    : null;

  if (!(passwordInput instanceof HTMLInputElement)) {
    return;
  }

  toggleButton.addEventListener("click", () => {
    const shouldShowPassword = passwordInput.type === "password";
    passwordInput.type = shouldShowPassword ? "text" : "password";
    toggleButton.setAttribute("aria-pressed", String(shouldShowPassword));
    toggleButton.setAttribute(
      "aria-label",
      shouldShowPassword ? "Hide password" : "Show password",
    );

    const toggleLabel = toggleButton.querySelector("[data-pw-toggle-label]");
    if (toggleLabel) {
      toggleLabel.textContent = shouldShowPassword ? "Hide" : "Show";
    }
  });
});
