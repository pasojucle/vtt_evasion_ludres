import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['form', 'dropArea', 'input', 'progressBar', 'errorMessage', 'uploadBtn'];

    connect() {
        this.uploadProgress = [];
        this.pendingUploads = 0;

        this.boundPreventDefaults = this.preventDefaults.bind(this);
        this.boundHighlight = this.highlight.bind(this);
        this.boundUnhighlight = this.unhighlight.bind(this);
        this.boundHandleDrop = this.handleDrop.bind(this);
        this.boundSubmitForm = this.submitForm.bind(this);
        this.boundOpenFileDialog = this.openFileDialog.bind(this);

        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach((eventName) => {
            this.element.addEventListener(eventName, this.boundPreventDefaults, false);
            document.body.addEventListener(eventName, this.boundPreventDefaults, false);
        });

        ['dragenter', 'dragover'].forEach((eventName) => {
            this.element.addEventListener(eventName, this.boundHighlight, false);
        });

        ['dragleave', 'drop'].forEach((eventName) => {
            this.element.addEventListener(eventName, this.boundUnhighlight, false);
        });

        this.element.addEventListener('drop', this.boundHandleDrop, false);

        if (this.hasInputTarget) {
            this.inputTarget.addEventListener('change', this.boundSubmitForm);
        }

        if (this.hasUploadBtnTarget) {
            this.uploadBtnTarget.addEventListener('click', this.boundOpenFileDialog);
        }

        this.boundPreventFormSubmit = (event) => {
            event.preventDefault();
        };

        if (this.hasFormTarget) {
            this.formTarget.addEventListener('submit', this.boundPreventFormSubmit);
        }
    }

    disconnect() {
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach((eventName) => {
            this.element.removeEventListener(eventName, this.boundPreventDefaults, false);
            document.body.removeEventListener(eventName, this.boundPreventDefaults, false);
        });

        ['dragenter', 'dragover'].forEach((eventName) => {
            this.element.removeEventListener(eventName, this.boundHighlight, false);
        });

        ['dragleave', 'drop'].forEach((eventName) => {
            this.element.removeEventListener(eventName, this.boundUnhighlight, false);
        });

        this.element.removeEventListener('drop', this.boundHandleDrop, false);

        if (this.hasInputTarget) {
            this.inputTarget.removeEventListener('change', this.boundSubmitForm);
        }

        if (this.hasUploadBtnTarget) {
            this.uploadBtnTarget.removeEventListener('click', this.boundOpenFileDialog);
        }

        if (this.hasFormTarget && this.boundPreventFormSubmit) {
            this.formTarget.removeEventListener('submit', this.boundPreventFormSubmit);
        }
    }

    preventDefaults(event) {
        event.preventDefault();
        event.stopPropagation();
    }

    highlight() {
        if (this.hasDropAreaTarget) {
            this.dropAreaTarget.classList.add('border-blue-500', 'bg-blue-50/50');
        }
    }

    unhighlight() {
        if (this.hasDropAreaTarget) {
            this.dropAreaTarget.classList.remove('border-blue-500', 'bg-blue-50/50');
        }
    }

    openFileDialog() {
        if (this.hasInputTarget) {
            this.inputTarget.click();
        }
    }

    handleDrop(event) {
        this.clearError();
        const files = event.dataTransfer?.files;
        this.handleFiles(files);
    }

    submitForm(event) {
        this.clearError();
        const files = event.target.files;
        this.handleFiles(files);
        event.target.value = '';
    }

    handleFiles(files) {
        const list = files ? [...files] : [];

        if (list.length < 1) {
            this.displayError('Aucun fichier à télécharger');
            return;
        }

        this.initializeProgress(list.length);
        list.forEach((file, index) => this.uploadFile(file, index));
    }

    initializeProgress(numFiles) {
        this.uploadProgress = Array.from({ length: numFiles }, () => 0);
        this.pendingUploads = 0;

        if (this.hasProgressBarTarget) {
            this.progressBarTarget.value = 0;
            this.progressBarTarget.classList.remove('hidden');
        }
    }

    updateProgress(fileIndex, percent) {
        this.uploadProgress[fileIndex] = percent;
        const total = this.uploadProgress.reduce((sum, val) => sum + val, 0) / this.uploadProgress.length;

        if (this.hasProgressBarTarget) {
            this.progressBarTarget.value = total;
        }
    }

    isValid(file) {
        const maxSize = this.hasInputTarget && this.inputTarget.dataset.maxSize
            ? Number(this.inputTarget.dataset.maxSize)
            : null;
        const maxSizeLabel = this.hasInputTarget ? (this.inputTarget.dataset.maxSizeValue ?? '64M') : '64M';

        if (maxSize !== null && !Number.isNaN(maxSize) && file.size > maxSize) {
            this.displayError(`Le fichier "${file.name}" doit être inférieur à ${maxSizeLabel}.`);
            return false;
        }

        if (this.hasDropAreaTarget && this.dropAreaTarget.classList.contains('drop-area-disabled')) {
            this.displayError('Le fichier ne peut pas être téléchargé à la racine.');
            return false;
        }

        if (!file.type.startsWith('image/')) {
            this.displayError(`Le fichier "${file.name}" doit être de type image.`);
            return false;
        }

        return true;
    }

    uploadFile(file, index) {
        if (!this.isValid(file)) {
            this.updateProgress(index, 100);
            return;
        }

        if (!this.hasFormTarget) {
            return;
        }

        this.pendingUploads += 1;

        const url = this.formTarget.action;
        const xhr = new XMLHttpRequest();
        const formData = new FormData();

        xhr.open('POST', url, true);

        xhr.upload.addEventListener('progress', (event) => {
            const percent = event.lengthComputable ? (event.loaded * 100) / event.total : 100;
            this.updateProgress(index, percent);
        });

        xhr.addEventListener('load', () => {
            this.updateProgress(index, 100);

            if (xhr.status === 200) {
                console.log("response", xhr.responseText)
                try {
                    const response = JSON.parse(xhr.responseText);
                    if (response.errorCode === 0) {
                        this.completeOneUpload(true);
                        return;
                    }
                    this.displayError(response.message || 'Erreur lors du téléchargement.');
                } catch {
                    this.displayError('Réponse invalide du serveur.');
                }
            } else {
                this.displayError(xhr.statusText || `Erreur HTTP ${xhr.status}`);
            }

            this.completeOneUpload(false);
        });

        xhr.addEventListener('error', () => {
            this.updateProgress(index, 100);
            this.displayError(`Erreur réseau lors de l'envoi de "${file.name}".`);
            this.completeOneUpload(false);
        });

        console.log("input target name",this.inputTarget.name)
        formData.append(this.inputTarget.name, file);
        this.appendCsrfToken(formData);

        xhr.send(formData);
    }

    appendCsrfToken(formData) {
        if (!this.hasFormTarget) {
            return;
        }

        const tokenInput = this.formTarget.querySelector(
            'input[type="hidden"][data-controller*="csrf-protection"], input[type="hidden"][name*="_token"]'
        );

        if (!tokenInput || !tokenInput.name) {
            return;
        }

        // Si le contrôleur csrf-protection attend un événement sur le form ou l'input
        this.formTarget.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));

        const value = tokenInput.value;
        if (value && value !== 'csrf-token') {
            formData.append(tokenInput.name, value);
        }
    }

    completeOneUpload(succeeded) {
        this.pendingUploads = Math.max(0, this.pendingUploads - 1);

        if (this.pendingUploads === 0) {
            const hasError = this.hasErrorMessageTarget && !this.errorMessageTarget.classList.contains('hidden');

            if (succeeded && !hasError) {
                window.location.reload();
            } else if (this.hasProgressBarTarget) {
                this.progressBarTarget.classList.add('hidden');
            }
        }
    }

    displayError(message) {
        if (!this.hasErrorMessageTarget) {
            return;
        }
        this.errorMessageTarget.classList.remove('hidden');
        this.errorMessageTarget.textContent = message;
    }

    clearError() {
        if (!this.hasErrorMessageTarget) {
            return;
        }
        this.errorMessageTarget.classList.add('hidden');
        this.errorMessageTarget.textContent = '';
    }
}