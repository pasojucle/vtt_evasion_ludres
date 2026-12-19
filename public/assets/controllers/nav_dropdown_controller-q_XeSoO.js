import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['menu', 'button', 'icon'];

    connect() {
        this.close();
    }

    toggle(event) {
        event.stopPropagation();
        const isHidden = this.menuTarget.classList.contains('hidden');

        if (isHidden) {
            this.open();
        } else {
            this.close();
        }
    }

    open() {
        this.dispatch('opened', { detail: { source: this } });
        
        this.menuTarget.classList.remove('hidden');
        this.buttonTarget.setAttribute('aria-expanded', 'true');
        if (this.hasIconTarget) {
            this.iconTarget.classList.add('rotate-180');
        }
    }

    close() {
        if (!this.hasMenuTarget) return;
        this.menuTarget.classList.add('hidden');
        if (this.hasButtonTarget) {
            this.buttonTarget.setAttribute('aria-expanded', 'false');
        }
        if (this.hasIconTarget) {
            this.iconTarget.classList.remove('rotate-180');
        }
    }

    closeOthers(event) {
        console.log("closeOthers", event.detail?.source )
        if (event.detail?.source !== this) {
            this.close();
        }
    }

    closeOnClickOutside(event) {
        if (!this.element.contains(event.target)) {
            this.close();
        }
    }
}