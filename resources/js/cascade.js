// Cascading <select> fields (Division -> District -> Upazila, later
// Union -> Village), driven by data attributes in the rendered HTML.
//
// EMBEDDED mode (Division / District / Upazila — 8 divisions,
// 64 districts, 503 upazilas, small enough to ship in the page):
//   * a child <select> declares its parent with
//     data-cascade-parent="<id of the parent select>";
//   * every child <option> that belongs to one parent value carries
//     data-parent="<that parent option's value>";
//   * the empty "all / choose" option has NO data-parent and is
//     always shown.
// On a parent change the child hides (and disables) every option
// whose data-parent does not match the parent's current value, and
// clears the child selection when it is no longer valid — which
// cascades further down the chain. On page load the same filter
// runs once, so a submit/reload with a parent already selected
// shows exactly that parent's children, the same set the server
// rendered. With JS off all options stay visible and the existing
// server-side cross-field validation still applies, so nothing
// breaks — the cascade is progressive enhancement only.
//
// ON-DEMAND mode (Union / Village — ~4,500 unions, ~87,000
// villages, too many to embed): a child <select> with
// data-cascade-url="<endpoint>?parent_id=" is populated by fetch
// instead of filtering embedded options. Same parent-change and
// reset rules. On page load a pre-selected value (edit forms, or a
// validation-failed reload) is re-selected after the fetch, from
// the child's data-selected attribute. A request counter per child
// ignores stale responses when the parent changes quickly.
async function loadRemoteChildren(child, parent, initial = false) {
    const url = child.dataset.cascadeUrl;
    const parentValue = parent.value;
    const seq = (child._cascadeSeq = (child._cascadeSeq ?? 0) + 1);

    // Keep only the empty "choose" option; drop previous children.
    child.querySelectorAll('option:not([value=""])').forEach((o) => o.remove());
    child.value = '';

    if (!parentValue) {
        return;
    }

    let items = [];
    try {
        const response = await fetch(url + encodeURIComponent(parentValue), {
            headers: { Accept: 'application/json' },
        });
        items = response.ok ? await response.json() : [];
    } catch {
        items = [];
    }
    // A newer request for this child already started — ignore this one.
    if (seq !== child._cascadeSeq) {
        return;
    }

    items.forEach((item) => {
        const option = document.createElement('option');
        option.value = String(child.dataset.valueKey === 'slug' && item.slug ? item.slug : item.id);
        option.textContent = item.name;
        child.appendChild(option);
    });

    if (items.length === 0 && child.dataset.emptyText) {
        // Honest empty state: the parent genuinely has no children
        // yet (e.g. a 2026 upazila with no unions, or villages not
        // seeded at all). A disabled option explains it; the select
        // stays submittable as empty.
        const none = document.createElement('option');
        none.value = '';
        none.disabled = true;
        none.textContent = child.dataset.emptyText;
        child.appendChild(none);
    }

    const preselect = initial ? child.dataset.selected : null;
    if (preselect && [...child.options].some((o) => o.value === preselect)) {
        child.value = preselect;
    }
}
function filterEmbeddedChildren(child, parent) {
    const parentValue = parent.value;
    let selectedStillVisible = false;
    child.querySelectorAll('option').forEach((option) => {
        const belongsTo = option.dataset.parent;
        const visible = !belongsTo || !parentValue || belongsTo === parentValue;
        option.hidden = !visible;
        option.disabled = !visible;
        if (visible && option.value === child.value) {
            selectedStillVisible = true;
        }
    });
    if (!selectedStillVisible) {
        child.value = '';
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const childrenByParent = new Map();
    document.querySelectorAll('select[data-cascade-parent]').forEach((child) => {
        const parentId = child.dataset.cascadeParent;
        if (!childrenByParent.has(parentId)) {
            childrenByParent.set(parentId, []);
        }
        childrenByParent.get(parentId).push(child);
    });

    const applyToChildrenOf = async (parent, initial = false) => {
        for (const child of childrenByParent.get(parent.id) ?? []) {
            if (child.dataset.cascadeUrl) {
                await loadRemoteChildren(child, parent, initial);
            } else {
                filterEmbeddedChildren(child, parent);
            }
            // Recurse: the child may itself be a parent (District
            // is a child of Division and a parent of Upazila; Union
            // is a child of Upazila and a parent of Village).
            // Programmatic value changes do not fire 'change', so
            // this cannot loop.
            await applyToChildrenOf(child, initial);
        }
    };

    childrenByParent.forEach((children, parentId) => {
        const parent = document.getElementById(parentId);
        if (!parent) return;
        parent.addEventListener('change', () => applyToChildrenOf(parent));
        // Initial state: a submit/reload with a parent pre-selected
        // must show exactly that parent's children.
        applyToChildrenOf(parent, true);
    });
});
