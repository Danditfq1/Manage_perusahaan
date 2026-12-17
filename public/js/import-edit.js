(() => {
    const form = document.querySelector('[data-import-edit]');
    if (!form) return;

    const kind = form.elements.type;
    const category = form.elements.category;
    const newCategory = form.elements.new_category;
    const scope = form.elements.scope;
    const categories = form.querySelectorAll('[data-import-category]');
    const scopeField = form.querySelector('[data-import-scope]');

    function updateFields() {
        const type = kind.selectedOptions[0]?.dataset.type;
        const needsCategory = type !== 'opening';
        const isExpense = type === 'expense';

        categories.forEach((field) => field.hidden = !needsCategory);
        category.disabled = newCategory.disabled = !needsCategory;
        scopeField.hidden = !isExpense;
        scope.disabled = !isExpense;

        for (const group of category.querySelectorAll('[data-category-type]')) {
            group.hidden = group.disabled = group.dataset.categoryType !== type;
        }
        if (category.selectedOptions[0]?.closest('optgroup')?.disabled) {
            category.value = '';
        }

    }

    kind.addEventListener('change', updateFields);
    updateFields();
})();

