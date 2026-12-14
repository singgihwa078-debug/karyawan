document.addEventListener('DOMContentLoaded', function () {
    // Toggle Sidebar Mobile
    const sidebar = document.getElementById('adminSidebar');
    const toggleBtn = document.getElementById('btnToggleSidebar');
    if (sidebar && toggleBtn) {
        toggleBtn.addEventListener('click', function () {
            sidebar.classList.toggle('show');
        });
    }

    // Jam Real-time pada Halaman Absensi Karyawan
    const clockEl = document.getElementById('liveClock');
    const dateEl = document.getElementById('liveDate');
    if (clockEl) {
        function updateClock() {
            const now = new Date();
            const pad = n => String(n).padStart(2, '0');
            clockEl.textContent = `${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())}`;
            if (dateEl) {
                dateEl.textContent = now.toLocaleDateString('id-ID', {
                    weekday: 'long', year: 'numeric', month: 'long', day: 'numeric'
                });
            }
        }
        updateClock();
        setInterval(updateClock, 1000);
    }

    // Validasi Form Bootstrap 5
    document.querySelectorAll('.needs-validation').forEach(form => {
        form.addEventListener('submit', function (event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        }, false);
    });
});
