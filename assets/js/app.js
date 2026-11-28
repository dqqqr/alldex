// All JavaScript lives in this file (no inline onclick), so the Content-Security-Policy can block inline scripts.

document.addEventListener("DOMContentLoaded", function () {

    // Show / hide password: <button data-toggle-password="input-id">
    document.querySelectorAll("[data-toggle-password]").forEach(function (button) {
        button.addEventListener("click", function () {
            const input = document.getElementById(button.dataset.togglePassword);
            const icon = button.querySelector("i");
            if (!input) return;

            if (input.type === "password") {
                input.type = "text";
                if (icon) icon.className = "fa-regular fa-eye-slash text-sm";
            } else {
                input.type = "password";
                if (icon) icon.className = "fa-regular fa-eye text-sm";
            }
        });
    });

    // Confirmation before submitting dangerous forms: <form data-confirm="Are you sure?">
    document.querySelectorAll("form[data-confirm]").forEach(function (form) {
        form.addEventListener("submit", function (event) {
            if (!window.confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });

    // Pick a saved beneficiary -> fill the destination account number
    document.querySelectorAll("select[data-fill-target]").forEach(function (select) {
        select.addEventListener("change", function () {
            const target = document.getElementById(select.dataset.fillTarget);
            if (target && select.value !== "") {
                target.value = select.value;
            }
        });
    });

    // Prevent double submit on money forms: <form data-once>
    document.querySelectorAll("form[data-once]").forEach(function (form) {
        form.addEventListener("submit", function (event) {
            if (event.defaultPrevented) return;
            const button = form.querySelector("button[type=submit]");
            if (button) {
                setTimeout(function () { button.disabled = true; }, 0);
            }
        });
    });

    // Mobile sidebar
    const sidebar = document.getElementById("sidebar");
    const toggle = document.getElementById("sidebar-toggle");
    const backdrop = document.getElementById("sidebar-backdrop");

    function closeSidebar() {
        sidebar.classList.add("-translate-x-full");
        backdrop.classList.add("hidden");
    }

    if (sidebar && toggle && backdrop) {
        toggle.addEventListener("click", function () {
            sidebar.classList.remove("-translate-x-full");
            backdrop.classList.remove("hidden");
        });
        backdrop.addEventListener("click", closeSidebar);
    }
});
