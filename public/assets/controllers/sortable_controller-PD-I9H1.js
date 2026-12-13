import { Controller } from '@hotwired/stimulus';
import Sortable from 'sortablejs';

export default class extends Controller {
    static values = {
        url: String,
        csrfToken: String,
        target: String,
        handle: { type: String, default: '.drag-handle' }
    }

    connect() {
        this.sortable = new Sortable(this.element, {
            group: {
                name: 'local-only',
                pull: false,
                put: false,
            },
            animation: 150,
            ghostClass: 'sortable-over',
            draggable: '> li[data-sortable="true"]',
            handle: this.handleValue,
            
            touchStartThreshold: 3,
            onEnd: (event) => this.updateOrder(event)
        });
    }

    disconnect() {
        this.sortable.destroy();
    }

    async updateOrder(event) {
        if (event.from !== event.to || event.oldIndex === event.newIndex) {
            return;
        }

        const orderedIds = Array.from(
            this.element.querySelectorAll(':scope > li[data-sortable="true"]')
        ).map((el) => el.dataset.id);

        console.log("data", this.csrfTokenValue, orderedIds)

        const data = new FormData();
        data.append('csrfToken', this.csrfTokenValue);
        orderedIds.forEach((id) => data.append('orderedIds[]', id));

        try {
            const response = await fetch(this.urlValue, {
                method: 'POST',
                body: data,
            });

            const json = await response.json();
            if (!response.ok)  throw new Error(json.data.message ?? 'Erreur de sauvegarde');

        } catch (error) {
            console.error(error);
            if (event.oldIndex !== undefined) {
                const parent = item.parentNode;
                const refNode = parent.children[event.oldIndex > newOrder ? event.oldIndex + 1 : event.oldIndex];
                parent.insertBefore(item, refNode);
            }
        }
    }
}