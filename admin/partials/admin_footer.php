</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
window.addEventListener('resize', function() {
  const t = document.getElementById('sidebarToggle');
  if (t) t.style.display = window.innerWidth < 992 ? 'block' : 'none';
});
window.dispatchEvent(new Event('resize'));
document.addEventListener('click', function(e) {
  const sidebar = document.getElementById('adminSidebar');
  const toggle  = document.getElementById('sidebarToggle');
  if (window.innerWidth < 992 && sidebar.classList.contains('open') && !sidebar.contains(e.target) && e.target !== toggle) {
    sidebar.classList.remove('open');
  }
});
</script>
</body>
</html>
