  </main>

  <footer class="border-t border-slate-200 bg-white py-5 text-center text-xs text-slate-500">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-3">
      <div class="flex items-center gap-2">
        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
        <span>ARZU EVENT Management Portal</span>
      </div>
      <div>
        <span>Authenticated as <strong class="text-slate-800"><?= htmlspecialchars($_SESSION['admin_user'] ?? 'Admin') ?></strong></span>
      </div>
    </div>
  </footer>

</body>
</html>
