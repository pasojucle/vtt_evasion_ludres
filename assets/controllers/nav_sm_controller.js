import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['container', 'trigger'];

    toggle(event) {
        event?.preventDefault();

        if (!this.hasContainerTarget) return;

        const nav = this.containerTarget;
        const isClosed = nav.classList.contains('-translate-x-full');

        if (isClosed) {
            nav.classList.replace('-translate-x-full', 'translate-x-0');
            this.dispatch('hideNotifications', { prefix: 'notifications' });
            this.lockScroll();
            return;
        }

        nav.classList.replace('translate-x-0', '-translate-x-full');
        this.releaseScroll();
    }

    hideNav() {
        if (!this.hasContainerTarget) return;

        this.containerTarget.classList.replace('translate-x-0', '-translate-x-full');
        this.releaseScroll();
    }

    lockScroll() {
        document.body.classList.add('overflow-hidden', 'touch-none');
    }

    releaseScroll() {
        document.body.classList.remove('overflow-hidden', 'touch-none');
    }

    disconnect() {
        this.releaseScroll();
    }
}