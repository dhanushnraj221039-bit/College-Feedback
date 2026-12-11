    </div>
  </main>

  <footer class="public-footer">
    <div class="container" style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:12px;">
      <span>&copy; <?= date('Y') ?> <?= e(get_college_name()) ?> &mdash; <?= e(APP_NAME) ?></span>
      <span>Active Period: <strong><?= e(get_active_feedback_period()) ?></strong></span>
    </div>
  </footer>
</div>
<script src="<?= e(url('/assets/js/main.js')) ?>"></script>
</body>
</html>
