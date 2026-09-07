import "./bootstrap";
import Alpine from "alpinejs";

// Keep the application's Alpine 3 runtime. Several existing screens rely on
// Alpine 3 behavior for their established layout and interaction state.
window.Alpine = Alpine;
Alpine.start();

/*
 * Global chrome behavior (sidebar toggle, Livewire loading bar).
 * Moved out of an inline <script> in resources/views/layouts/app.blade.php
 * so it is bundled/minified by Vite and cached by the browser like any
 * other static asset, instead of being re-parsed as part of the HTML on
 * every full page load.
 */
document.addEventListener("DOMContentLoaded", function () {
    // ── Livewire global loading bar ─────────────────────────────────────
    const bar = document.getElementById("livewire-loading-bar");
    let timer,
        progress = 0;

    let activeRequests = 0;

    function startBar() {
        if (!bar) return;
        activeRequests += 1;
        if (activeRequests > 1) return;
        clearInterval(timer);
        progress = 0;
        bar.style.width = "0%";
        bar.classList.add("loading");
        timer = setInterval(function () {
            progress = Math.min(progress + Math.random() * 12, 85);
            bar.style.width = progress + "%";
        }, 200);
    }
    function finishBar() {
        if (!bar) return;
        activeRequests = Math.max(0, activeRequests - 1);
        if (activeRequests > 0) return;
        clearInterval(timer);
        bar.style.width = "100%";
        setTimeout(function () {
            bar.classList.remove("loading");
            bar.style.width = "0%";
        }, 350);
    }

    // Ignore STAR AI assistant requests so the page does not look like it
    // is refreshing when the floating chat sends a message or renders a
    // response.
    function isAiAssistantComponent(component) {
        try {
            const name = (
                component.name ||
                component.fingerprint?.name ||
                ""
            ).toString();
            return name === "a-i.ai-assistant" || name.includes("ai-assistant");
        } catch (e) {
            return false;
        }
    }

    // Livewire 2 exposes request lifecycle hooks through Livewire.hook().
    let hooksAttached = false;
    function attachLivewireHooks() {
        if (hooksAttached) return;
        if (!window.Livewire?.hook) return;

        hooksAttached = true;

        window.Livewire.hook("message.sent", function (_message, component) {
            if (isAiAssistantComponent(component)) return;
            startBar();
        });
        window.Livewire.hook("message.processed", function (_message, component) {
            if (isAiAssistantComponent(component)) return;
            finishBar();
        });
        window.Livewire.hook("message.failed", function (_message, component) {
            if (isAiAssistantComponent(component)) return;
            finishBar();
        });
    }

    // The Livewire script is at the end of the document. Depending on browser
    // scheduling it may already be ready by DOMContentLoaded, so support both
    // the ready-now and event-later paths without attaching duplicate hooks.
    attachLivewireHooks();
    window.addEventListener("livewire:load", attachLivewireHooks, { once: true });

    // ── Sidebar toggle (mobile) ──────────────────────────────────────────
    window.openSidebar = function () {
        document.getElementById("sidebar").classList.add("open");
        document.getElementById("sidebarOverlay").classList.add("show");
        document.body.style.overflow = "hidden";
    };
    window.closeSidebar = function () {
        document.getElementById("sidebar").classList.remove("open");
        document.getElementById("sidebarOverlay").classList.remove("show");
        document.body.style.overflow = "";
    };

    document.querySelectorAll(".nav-link").forEach(function (link) {
        link.addEventListener("click", function () {
            if (window.innerWidth <= 768) window.closeSidebar();
        });
    });
    document.addEventListener("keydown", function (e) {
        if (e.key === "Escape") window.closeSidebar();
    });

    window.addEventListener("print-picklist", (e) =>
        window.open("/picklists/" + e.detail.id + "/print", "_blank"),
    );
    window.addEventListener("print-document", (e) =>
        window.open("/documents/" + e.detail.id + "/print", "_blank"),
    );
});
