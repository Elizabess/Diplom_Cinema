"use strict";

(() => {
    const dataElement = document.getElementById("scheme-data");
    const form = document.getElementById("scheme-form");
    const grid = document.getElementById("scheme-grid");
    const layoutInput = document.getElementById("scheme-layout");
    const saveButton = document.getElementById("scheme-save");
    const summary = document.getElementById("scheme-summary");

    if (
        !dataElement ||
        !form ||
        !grid ||
        !layoutInput ||
        !saveButton ||
        !summary
    ) {
        return;
    }

    const data = JSON.parse(dataElement.textContent);

    const typeOrder = ["standard", "vip", "gap"];

    const typeNames = {
        standard: "обычное кресло",
        vip: "VIP-кресло",
        gap: "проход"
    };

    const typeSymbols = {
        standard: "О",
        vip: "V",
        gap: "·"
    };

    let dirty = false;

    function updateForm() {
        layoutInput.value = JSON.stringify(data.cells);

        const standardCount = data.cells.filter(
            cell => cell.type === "standard"
        ).length;

        const vipCount = data.cells.filter(
            cell => cell.type === "vip"
        ).length;

        const gapCount = data.cells.length
            - standardCount
            - vipCount;

        summary.textContent =
            `Обычных: ${standardCount}. ` +
            `VIP: ${vipCount}. ` +
            `Проходов: ${gapCount}.`;
    }

    data.cells.sort(
        (a, b) => a.row - b.row || a.number - b.number
    );

    let currentRowNumber = 0;
    let rowElement = null;

    data.cells.forEach(cell => {
        if (cell.row !== currentRowNumber) {
            currentRowNumber = cell.row;

            rowElement = document.createElement("div");
            rowElement.className = "scheme-row";

            const rowLabel = document.createElement("span");
            rowLabel.className = "row-label";
            rowLabel.textContent = `Ряд ${cell.row}`;

            rowElement.append(rowLabel);
            grid.append(rowElement);
        }

        const button = document.createElement("button");

        button.type = "button";
        button.disabled = data.locked;

        function paintButton() {
            button.className = `seat seat-${cell.type}`;

            button.textContent =
                `${typeSymbols[cell.type]} ${cell.number}`;

            const description =
                `Ряд ${cell.row}, позиция ${cell.number}: ` +
                typeNames[cell.type];

            button.title = description;
            button.setAttribute("aria-label", description);
        }

        button.addEventListener("click", () => {
            const currentIndex = typeOrder.indexOf(cell.type);
            const nextIndex = (currentIndex + 1) % typeOrder.length;

            cell.type = typeOrder[nextIndex];
            dirty = true;

            paintButton();
            updateForm();
        });

        paintButton();
        rowElement.append(button);
    });

    updateForm();

    saveButton.disabled = data.locked;

    form.addEventListener("submit", event => {
        if (data.locked) {
            event.preventDefault();
            return;
        }

        const hasChair = data.cells.some(
            cell => cell.type !== "gap"
        );

        if (!hasChair) {
            event.preventDefault();
            alert("Оставьте хотя бы одно кресло.");
            return;
        }

        updateForm();

        dirty = false;

        saveButton.disabled = true;
        saveButton.textContent = "Сохранение…";
    });

    window.addEventListener("beforeunload", event => {
        if (dirty) {
            event.preventDefault();
            event.returnValue = "";
        }
    });
})();