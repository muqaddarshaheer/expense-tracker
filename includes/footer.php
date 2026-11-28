</main>
</div>

<!-- Toast container -->
<div class="toast-container position-fixed bottom-0 end-0 p-3" id="toastBox"></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
  window.BASE_URL = '<?= e(BASE_URL) ?>';
  window.CSRF = '<?= e(csrf_token()) ?>';
  window.CURRENCY = '<?= e(CURRENCY) ?>';
</script>
<script src="<?= e(BASE_URL) ?>/assets/js/app.js"></script>
</body>
</html>