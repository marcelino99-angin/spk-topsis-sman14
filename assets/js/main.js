// Auto-hide alert setelah 4 detik
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.alert-auto-hide').forEach(function(el) {
        setTimeout(function() {
            el.style.transition = 'opacity 0.4s';
            el.style.opacity = '0';
            setTimeout(function() { el.remove(); }, 400);
        }, 4000);
    });
});

// Konfirmasi hapus
function konfirmasiHapus(msg) {
    return confirm(msg || 'Yakin ingin menghapus data ini?');
}