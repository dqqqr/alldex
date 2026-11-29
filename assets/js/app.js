document.addEventListener("DOMContentLoaded", function () {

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

    document.querySelectorAll("form[data-confirm]").forEach(function (form) {
        form.addEventListener("submit", function (event) {
            if (!window.confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });

    document.querySelectorAll("select[data-fill-target]").forEach(function (select) {
        select.addEventListener("change", function () {
            const target = document.getElementById(select.dataset.fillTarget);
            if (target && select.value !== "") {
                target.value = select.value;
            }
        });
    });

    document.querySelectorAll("form[data-once]").forEach(function (form) {
        form.addEventListener("submit", function (event) {
            if (event.defaultPrevented) return;
            const button = form.querySelector("button[type=submit]");
            if (button) {
                setTimeout(function () { button.disabled = true; }, 0);
            }
        });
    });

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
