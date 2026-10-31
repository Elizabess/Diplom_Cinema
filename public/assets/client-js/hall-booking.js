"use strict";

(() => {
    const form = document.getElementById("booking-form");
    const list = document.getElementById("selected-list");
    const totalElement = document.getElementById("selection-total");

    if (!form || !list || !totalElement) {
        return;
    }

    const inputs = Array.from(
        form.querySelectorAll(".seat-input")
    );

    const money = new Intl.NumberFormat("ru-RU", {
        style: "currency",
        currency: "RUB"
    });

    function selectedInputs() {
        return inputs.filter(
            input => input.checked && !input.disabled
        );
    }

    function updateSelection() {
        const selected = selectedInputs();

        list.replaceChildren();

        let totalKopecks = 0;

        if (selected.length === 0) {
            const item = document.createElement("li");
            item.textContent = "Места пока не выбраны.";
            list.append(item);
        }

        selected.forEach(input => {
            const row = input.dataset.row;
            const number = input.dataset.number;
            const price = Number(input.dataset.price);

            totalKopecks += price;

            const item = document.createElement("li");

            item.textContent =
                `Ряд ${row}, место ${number} — ` +
                money.format(price / 100);

            list.append(item);
        });

        totalElement.textContent =
            `Выбрано мест: ${selected.length}. ` +
            `Предварительно: ${money.format(totalKopecks / 100)}`;
    }

    inputs.forEach(input => {
        input.addEventListener("change", updateSelection);
    });

    form.addEventListener("submit", event => {
        if (selectedInputs().length === 0) {
            event.preventDefault();
            alert("Выберите хотя бы одно свободное кресло.");
        }
    });

    updateSelection();
})();