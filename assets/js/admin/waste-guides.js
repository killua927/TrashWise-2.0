function toggleEdit(id, show) {
    const readRow = document.querySelector(`.read-row-${id}`);
    const editRow = document.querySelector(`.edit-row-${id}`);
    
    if (show) {
        readRow.style.display = 'none';
        editRow.style.display = 'table-row';
    } else {
        readRow.style.display = 'table-row';
        editRow.style.display = 'none';
    }
}