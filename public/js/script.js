/**
 * LMS System - JavaScript
 */

// Close alerts after 5 seconds
document.addEventListener("DOMContentLoaded", function () {
  const alerts = document.querySelectorAll(".error-message, .success-message");

  alerts.forEach((alert) => {
    setTimeout(() => {
      alert.style.display = "none";
    }, 5000);
  });
});

// Confirm delete actions
function confirmDelete(message = "Bạn chắc chắn muốn xóa?") {
  return confirm(message);
}

// Format currency
function formatCurrency(value) {
  return new Intl.NumberFormat("vi-VN", {
    style: "currency",
    currency: "VND",
  }).format(value);
}

// Toggle sidebar on mobile
function toggleSidebar() {
  const sidebar = document.querySelector(".sidebar");
  if (sidebar) {
    sidebar.classList.toggle("active");
  }
}

// Form validation
function validateForm(formElement) {
  const requiredFields = formElement.querySelectorAll("[required]");
  let isValid = true;

  requiredFields.forEach((field) => {
    if (!field.value.trim()) {
      field.classList.add("error");
      isValid = false;
    } else {
      field.classList.remove("error");
    }
  });

  return isValid;
}

// Highlight required fields on focus
document.addEventListener("DOMContentLoaded", function () {
  const inputs = document.querySelectorAll(
    "input[required], textarea[required]",
  );

  inputs.forEach((input) => {
    input.addEventListener("focus", function () {
      this.classList.remove("error");
    });
  });
});

// Auto-hide messages
window.addEventListener("load", function () {
  const messages = document.querySelectorAll(
    ".success-message, .error-message",
  );
  messages.forEach((msg) => {
    setTimeout(() => {
      msg.style.opacity = "0";
      msg.style.transition = "opacity 0.5s ease-out";
      setTimeout(() => {
        msg.remove();
      }, 500);
    }, 5000);
  });
});
