  </main>
</div><!-- /adm-main -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
function openAdmSidebar(){
  document.getElementById('admSidebar').classList.add('open');
  document.getElementById('admOverlay').classList.add('show');
  document.body.style.overflow='hidden';
}
function closeAdmSidebar(){
  document.getElementById('admSidebar').classList.remove('open');
  document.getElementById('admOverlay').classList.remove('show');
  document.body.style.overflow='';
}
window.addEventListener('resize',()=>{ if(window.innerWidth>=992) closeAdmSidebar(); });
<?php if(isset($extra_js)) echo $extra_js; ?>
</script>
</body>
</html>
