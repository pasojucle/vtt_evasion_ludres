import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static outlets = ["collapse", "dropdown", "nav-dropdown"];

    closeOthers(event) {
        const openedElement = event.target;

        const outlets = event.type === "collapse:opened" 
            ? [...this.collapseOutlets, ...this.dropdownOutlets, ...this.navDropdownOutlets,] 
            : [ ...this.dropdownOutlets, ...this.navDropdownOutlets,] ;

        console.log("outelets", event.type, outlets, this.navDropdownOutlets)

        outlets.forEach(outlet => {
            if (outlet.element !== openedElement) {
                outlet.close();
            }
        });
    }
}