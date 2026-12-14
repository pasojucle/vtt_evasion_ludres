import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['container', 'trigger'];

   toggle(event) {
        console.log("nav toggle", this.containerTarget, this.triggerTarget)
        event.preventDefault();
        const nav = this.containerTarget;
        const isActive = nav.classList.contains('-translate-x-full');
        console.log("nav isActive", isActive, nav)

        if (isActive) {
           nav.classList.replace('-translate-x-full', 'translate-x-0'); 
            this.dispatch("hideNotifications", { 
                prefix: "notifications",
            });
            this.lockScroll();
            return;
        } 
        
        nav.classList.replace('translate-x-0', '-translate-x-full'); 

        this.releaseScroll();
    }

    hideNav() {
        console.log("navbar hide", document.querySelector('nav'));
        document.querySelector('nav').classList.replace('translate-x-0', '-translate-x-full')
        closeDropdown();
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