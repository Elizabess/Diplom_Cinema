"use strict";

(() => {
    const printButton = document.getElementById("ticket-print");

    if (!printButton) {
        return;
    }

    printButton.addEventListener("click", () => {
        window.print();
    });
})();