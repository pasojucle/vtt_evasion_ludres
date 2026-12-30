import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static values = {
        url: String,
        token: String,
    };
    static targets = ["input", "status"];

    connect() {
        console.log("entity_toggle_controller")
    }

    async toggle(event) {
        if (!this.hasUrlValue) {
            throw new Error("Missing url");
        }
        if (!this.hasTokenValue) {
            throw new Error("Missing token");
        }
        if (!this.hasUrlValue || !this.hasTokenValue) {
            throw new Error("Missing parameters");
        }

        const data = new FormData();
        data.append("csrfToken", this.tokenValue);

        try {
            const response = await fetch(this.urlValue, {
                method: 'POST',
                body: data,
                headers: {
                    Accept: 'text/vnd.turbo-stream.html',
                },
            });

            if (!response.ok) {
                throw new Error('Something went wrong.');  
            }
            const streamHtml = await response.text();
            Turbo.renderStreamMessage(streamHtml);
        } catch (error) {
            this.inputTarget.checked = !this.inputTarget.checked;
            this.inputTarget.disabled = false;
            console.error(error);
        }
    }
}