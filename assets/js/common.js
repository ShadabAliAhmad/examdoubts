function updateSelectedCount(){
    document.getElementById('selectedCount').innerText =
        'Selected: ' +
        document.querySelectorAll('input[name="selected_ids[]"]:checked').length;
}

function highlightRow(cb){
    cb.closest('tr').classList.toggle('row-selected', cb.checked);
    updateSelectedCount();
}

function selectAllToggle(){
    const cbs = document.querySelectorAll('input[name="selected_ids[]"]');
    const allSelected = [...cbs].every(cb=>cb.checked);
    cbs.forEach(cb=>{
        cb.checked = !allSelected;
        cb.closest('tr').classList.toggle('row-selected', !allSelected);
    });
    updateSelectedCount();
}

function selectByStatus(status){
    const rows = document.querySelectorAll('tbody tr');
    let total = 0, selected = 0;

    rows.forEach(row=>{
        const cb = row.querySelector('input[type="checkbox"]');
        if(!cb) return;
        if(row.dataset.active==status){
            total++;
            if(cb.checked) selected++;
        }
    });

    const shouldSelect = selected !== total;

    rows.forEach(row=>{
        const cb = row.querySelector('input[type="checkbox"]');
        if(!cb) return;
        if(row.dataset.active==status){
            cb.checked = shouldSelect;
            row.classList.toggle('row-selected', shouldSelect);
        }
    });

    updateSelectedCount();
}

document.addEventListener('DOMContentLoaded', updateSelectedCount);