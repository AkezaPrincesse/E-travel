document.addEventListener('DOMContentLoaded', function() {
    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
    
    // Handle residence type toggle
    const residenceType = document.getElementById('residenceType');
    if (residenceType) {
        residenceType.addEventListener('change', function() {
            const isRwandan = this.value === 'rwandan';
            document.getElementById('rwandanAddress').style.display = isRwandan ? 'block' : 'none';
            document.getElementById('abroadAddress').style.display = isRwandan ? 'none' : 'block';
            document.getElementById('rwandanDocuments').style.display = isRwandan ? 'block' : 'none';
            document.getElementById('abroadDocuments').style.display = isRwandan ? 'none' : 'block';
        });
    }
    
    // Confirm before delete actions
    const deleteButtons = document.querySelectorAll('.btn-delete');
    deleteButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            if (!confirm('Are you sure you want to delete this?')) {
                e.preventDefault();
            }
        });
    });
});