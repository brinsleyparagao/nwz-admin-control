(function(){
    "use strict";

    const cfg = window.nwzacSmartColumns;
    const table = document.querySelector("table.wp-list-table.table-view-list, table.wp-list-table.table-view-excerpt");

    if (!table) {
        return;
    }

    let raf = 0;
    let resizeObserver = null;
    let mutationObserver = null;

    function isVisible(cell) {
        if (!cell) {
            return false;
        }

        if (cell.classList.contains("hidden")) {
            return false;
        }

        const style = window.getComputedStyle(cell);
        return style.display !== "none" && style.visibility !== "hidden";
    }

    function clearInlineWidths() {
        table.querySelectorAll("thead th, thead td").forEach(function(cell) {
            cell.style.removeProperty("width");
            cell.style.removeProperty("min-width");
            cell.style.removeProperty("max-width");
        });
    }

    function clearLayout() {
        table.classList.remove("nwzac-asc-layout");
        table.style.removeProperty("min-width");
        clearInlineWidths();

        const oldColgroup = table.querySelector("colgroup[data-nwzac-asc]");
        if (oldColgroup) {
            oldColgroup.remove();
        }
    }

    function measureTextWidth(element, text) {
        const canvas = measureTextWidth.canvas || (measureTextWidth.canvas = document.createElement("canvas"));
        const ctx = canvas.getContext("2d");

        if (!ctx) {
            return 0;
        }

        const style = window.getComputedStyle(element);
        ctx.font = style.font || ((style.fontSize || "14px") + " " + (style.fontFamily || "sans-serif"));

        return Math.ceil(ctx.measureText(text).width);
    }

    function measureCell(headerCell) {
        let width = cfg.secondaryMin;

        if (!cfg.dynamic) {
            return width;
        }

        const index = headerCell.cellIndex;
        const samples = [headerCell];
        const body = table.tBodies && table.tBodies[0];

        if (body) {
            Array.from(body.rows).slice(0, 15).forEach(function(row) {
                const cell = row.children[index];
                if (cell && isVisible(cell)) {
                    samples.push(cell);
                }
            });
        }

        samples.forEach(function(cell) {
            const target = cell.querySelector(".row-title,.comment-count,.dashicons,.post-state") || cell;
            const text = (target.textContent || "").replace(/\s+/g, " ").trim().slice(0, 75);

            if (!text) {
                return;
            }

            width = Math.max(width, measureTextWidth(target, text) + 28);
        });

        return Math.min(cfg.secondaryMax, Math.max(cfg.secondaryMin, width));
    }

    function applyLayout() {
        if (window.innerWidth <= cfg.mobile) {
            clearLayout();
            return;
        }

        const head = table.querySelector("thead tr");
        if (!head) {
            return;
        }

        // Removes any colgroup created by a previous render.
        const oldColgroup = table.querySelector("colgroup[data-nwzac-asc]");
        if (oldColgroup) {
            oldColgroup.remove();
        }

        table.classList.add("nwzac-asc-layout");
        table.style.removeProperty("min-width");
        clearInlineWidths();

        const allCells = Array.from(head.children).filter(function(cell) {
            return cell.matches("th,td");
        });

        const visibleCells = allCells.filter(isVisible);
        const titleCell = visibleCells.find(function(cell) {
            return cell.classList.contains("column-title");
        });

        if (!titleCell) {
            clearLayout();
            return;
        }

        // Measure the inner space of the container. The natural table width may
        // already have grown because of its content, so it does not necessarily
        // represent the width available inside the WordPress admin.
        const container = table.parentElement;
        let available = 0;
        if (container) {
            const containerStyle = window.getComputedStyle(container);
            const horizontalPadding = (parseFloat(containerStyle.paddingLeft) || 0)
                + (parseFloat(containerStyle.paddingRight) || 0);
            available = Math.floor(container.clientWidth - horizontalPadding);
            if (available <= 0) {
                available = Math.floor(container.getBoundingClientRect().width - horizontalPadding);
            }
        }
        if (available <= 0) {
            available = Math.floor(table.getBoundingClientRect().width);
        }
        if (available <= 0) {
            return;
        }

        const widths = new Map();
        let fixedWidth = 0;

        visibleCells.forEach(function(cell) {
            if (cell === titleCell) {
                return;
            }

            let width;

            if (cell.classList.contains("check-column")) {
                width = 35;
            } else {
                width = measureCell(cell);
            }

            widths.set(cell, width);
            fixedWidth += width;
        });

        // First, shrink the secondary columns down to the configured minimum.
        const requiredWidth = fixedWidth + cfg.titleMin;
        if (requiredWidth > available) {
            const excess = requiredWidth - available;
            let adjustable = 0;

            widths.forEach(function(width, cell) {
                if (!cell.classList.contains("check-column") && width > cfg.secondaryMin) {
                    adjustable += width - cfg.secondaryMin;
                }
            });

            if (adjustable > 0) {
                widths.forEach(function(width, cell) {
                    if (cell.classList.contains("check-column") || width <= cfg.secondaryMin) {
                        return;
                    }

                    const share = (width - cfg.secondaryMin) / adjustable;
                    const newWidth = Math.max(cfg.secondaryMin, width - (excess * share));
                    widths.set(cell, newWidth);
                });

                fixedWidth = 0;
                widths.forEach(function(width) {
                    fixedWidth += width;
                });
            }
        }

        // If the minimums still do not fit, they give way proportionally. The
        // minimum title width is also flexible in narrow containers;
        // no sum of columns may push the table outside the usable area.
        const checkCell = visibleCells.find(function(cell) {
            return cell.classList.contains("check-column");
        });
        const checkWidth = checkCell ? (widths.get(checkCell) || 0) : 0;
        const titleFloor = Math.min(cfg.titleMin, Math.max(0, available - checkWidth));
        const secondaryCells = Array.from(widths.keys()).filter(function(cell) {
            return !cell.classList.contains("check-column");
        });
        let secondaryTotal = secondaryCells.reduce(function(total, cell) {
            return total + (widths.get(cell) || 0);
        }, 0);
        const secondaryBudget = Math.max(0, available - checkWidth - titleFloor);
        if (secondaryTotal > secondaryBudget && secondaryTotal > 0) {
            const scale = secondaryBudget / secondaryTotal;
            secondaryCells.forEach(function(cell) {
                widths.set(cell, (widths.get(cell) || 0) * scale);
            });
        }

        let roundedFixedWidth = 0;

        widths.forEach(function(width, cell) {
            const roundedWidth = Math.max(0, Math.floor(width));
            const px = roundedWidth + "px";
            cell.style.width = px;
            cell.style.minWidth = px;
            cell.style.maxWidth = px;
            roundedFixedWidth += roundedWidth;
        });

        const titleWidth = Math.max(0, available - roundedFixedWidth);
        titleCell.style.width = Math.round(titleWidth) + "px";
        titleCell.style.minWidth = Math.min(cfg.titleMin, titleWidth) + "px";
        titleCell.style.maxWidth = "none";

        table.style.removeProperty("min-width");
    }

    function schedule() {
        cancelAnimationFrame(raf);
        raf = requestAnimationFrame(applyLayout);
    }

    schedule();
    window.addEventListener("resize", schedule, { passive: true });

    // Recalculate when the user shows or hides columns in "Screen Options".
    document.addEventListener("change", function(event) {
        if (event.target && event.target.classList && event.target.classList.contains("hide-column-tog")) {
            schedule();
            window.setTimeout(schedule, 0);
        }
    });

    // Recalculate when WordPress changes the classes or styles of visible columns.
    if (typeof MutationObserver !== "undefined") {
        mutationObserver = new MutationObserver(function(mutations) {
            const relevant = mutations.some(function(mutation) {
                return mutation.type === "attributes" && mutation.attributeName === "class";
            });

            if (relevant) {
                schedule();
            }
        });

        table.querySelectorAll("thead th, thead td").forEach(function(cell) {
            mutationObserver.observe(cell, {
                attributes: true,
                attributeFilter: ["class"]
            });
        });
    }

    if (typeof ResizeObserver !== "undefined") {
        resizeObserver = new ResizeObserver(schedule);
        if (table.parentElement) {
            resizeObserver.observe(table.parentElement);
        }
    }
})();
