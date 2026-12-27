<aside class="sidebar admin-sidebar">
  <a class="brand" href="<?= $baseUrl ?>/index.php?page=admin"><span class="brand-mark">D</span><span><strong>Dear Days</strong><small>Admin space</small></span></a>
  <nav class="main-nav">
    <a class="<?= $page === 'admin' ? 'active' : '' ?>" href="<?= $baseUrl ?>/index.php?page=admin"><span>⌂</span> Admin Dashboard</a>
    <a class="<?= $page === 'admin-users' ? 'active' : '' ?>" href="<?= $baseUrl ?>/index.php?page=admin-users"><span>♧</span> User Management</a>
    <a class="<?= $page === 'admin-resets' ? 'active' : '' ?>" href="<?= $baseUrl ?>/index.php?page=admin-resets"><span>↺</span> Reset Requests</a>
    <a class="<?= $page === 'admin-profile' ? 'active' : '' ?>" href="<?= $baseUrl ?>/index.php?page=admin-profile"><span>◯</span> Admin Profile</a>
  </nav>
  <nav class="account-nav"><a href="<?= $baseUrl ?>/index.php?page=logout"><span>↪</span> Logout</a></nav>
</aside>
