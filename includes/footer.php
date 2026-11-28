</main>
</div> <!-- Penutup main-content -->
</div> <!-- Penutup wrapper -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function toggleSidebar() {
    document.getElementById('appSidebar')?.classList.toggle('show');
    document.getElementById('sidebarBackdrop')?.classList.toggle('show');
}
function printModalOnly() {
    document.body.classList.add('printing-modal');
    window.print();
    setTimeout(() => document.body.classList.remove('printing-modal'), 300);
}
</script>
</body>
</html>
