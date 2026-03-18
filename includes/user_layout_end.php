  </main><!-- /content -->
</div><!-- /main-wrap -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
function openSidebar(){
  document.getElementById('sidebar').classList.add('open');
  document.getElementById('sOverlay').classList.add('show');
  document.body.style.overflow='hidden';
}
function closeSidebar(){
  document.getElementById('sidebar').classList.remove('open');
  document.getElementById('sOverlay').classList.remove('show');
  document.body.style.overflow='';
}
window.addEventListener('resize',()=>{ if(window.innerWidth>=992) closeSidebar(); });
</script>
<?php if(isset($extra_js)) echo $extra_js; ?>
</body>
</html>
