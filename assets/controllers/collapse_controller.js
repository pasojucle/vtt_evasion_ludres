import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ["content", "trigger", "chevron"];

    toggle(event) {
        if (!this.hasContentTarget) return;

        event.preventDefault();
        event.stopPropagation();

        if (this.contentTarget.classList.contains('hidden')) {
            this.open();
        } else {
            this.close();
        }
    }

    open(event = null) {
        this.dispatch("opened", { bubbles: true, detail: { source: this } });

        if (this.hasTriggerTarget && this.triggerTarget.classList.contains("bg-background")) {
            this.triggerTarget.classList.add("bg-primary", "text-white");
            this.triggerTarget.classList.remove("bg-background");
        }
        if (this.hasContentTarget) {
            this.contentTarget.classList.remove("hidden");
        }
        if (this.hasChevronTarget) {
            this.chevronTarget.classList.replace("rotate-0", "rotate-90");
        }
        if (this.element.dataset.group) {
            this.setCookie('admin_nav_actived', this.element.dataset.group, 30);
        }
    }

    close() {
        if (this.hasTriggerTarget && this.triggerTarget.classList.contains("bg-primary")) {
            this.triggerTarget.classList.remove("bg-primary", "text-white");
            this.triggerTarget.classList.add("bg-background");
        }
        if (this.hasContentTarget) {
            this.contentTarget.classList.add("hidden");
        }
        if (this.hasChevronTarget) {
            this.chevronTarget.classList.replace("rotate-90", "rotate-0");
        }
    }

    closeOthers(event) {
        if (event.detail?.source !== this) {
            this.close();
        }
    }

    setCookie(cName, cValue, expDays) {
        const date = new Date();
        date.setTime(date.getTime() + (expDays * 24 * 60 * 60 * 1000));
        const expires = "expires=" + date.toUTCString();
        document.cookie = `${cName}=${encodeURIComponent(cValue)}; ${expires}; path=/; SameSite=Lax`;
    }
}