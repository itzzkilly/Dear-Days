<aside class="sidebar">
  <a class="brand" href="<?= $baseUrl ?>/index.php?page=dashboard">
    <span class="brand-mark">D</span>
    <span><strong>Dear Days</strong><small>A little diary for every day.</small></span>
  </a>
  <nav class="main-nav">
    <a class="<?= $page === 'dashboard' ? 'active' : '' ?>" href="<?= $baseUrl ?>/index.php?page=dashboard"><span>⌂</span> Dashboard</a>
    <a class="<?= $page === 'journal' ? 'active' : '' ?>" href="<?= $baseUrl ?>/index.php?page=journal"><span>✎</span> My Journal</a>
    <a class="<?= $page === 'calendar' ? 'active' : '' ?>" href="<?= $baseUrl ?>/index.php?page=calendar"><span>□</span> Calendar</a>
    <a class="<?= $page === 'tasks' ? 'active' : '' ?>" href="<?= $baseUrl ?>/index.php?page=tasks"><span>✓</span> My Tasks</a>
    <a class="<?= $page === 'notifications' ? 'active' : '' ?>" href="<?= $baseUrl ?>/index.php?page=notifications"><span>♡</span> Notifications</a>
    <a class="<?= $page === 'customization' ? 'active' : '' ?>" href="<?= $baseUrl ?>/index.php?page=customization"><span>✦</span> Customization</a>
  </nav>
  <nav class="account-nav">
    <a class="<?= $page === 'profile' ? 'active' : '' ?>" href="<?= $baseUrl ?>/index.php?page=profile"><span>◯</span> My Profile</a>
    <a href="<?= $baseUrl ?>/index.php?page=logout"><span>↪</span> Logout</a>
  </nav>
  <div class="sidebar-flower">✿</div>
</aside>
