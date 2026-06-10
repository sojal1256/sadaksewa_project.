// assets/js/main.js

// Auto-uppercase plate number inputs
document.querySelectorAll('input[name="plate_number"]').forEach(el => {
    el.addEventListener('input', function() {
        this.value = this.value.toUpperCase();
    });
});

// Auto-dismiss alerts after 4 seconds
document.querySelectorAll('.alert').forEach(el => {
    setTimeout(() => {
        el.style.transition = 'opacity 0.5s';
        el.style.opacity = '0';
        setTimeout(() => el.remove(), 500);
    }, 4000);
});

// Confirm before delete/sensitive actions
document.querySelectorAll('[data-confirm]').forEach(el => {
    el.addEventListener('click', function(e) {
        if (!confirm(this.dataset.confirm || 'Are you sure?')) {
            e.preventDefault();
        }
    });
});
