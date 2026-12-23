<?php
$authUser = $authUser ?? get_auth_user();
$currentRoute = current_route();
$currentView = get_str('view', 'all');
?>
  <aside class="main-sidebar">
    <section class="sidebar">
      <ul class="sidebar-menu">
        <li class="<?php echo ($currentRoute === 'todos' && $currentView === 'inbox') ? 'active' : ''; ?>">
          <a href="todos?view=inbox"><i class="fa fa-inbox"></i> <span>Inbox</span></a>
        </li>
        <li class="<?php echo ($currentRoute === 'todos' && $currentView === 'today') ? 'active' : ''; ?>">
          <a href="todos?view=today"><i class="fa fa-clock-o"></i> <span>Today</span></a>
        </li>
        <li class="<?php echo ($currentRoute === 'todos' && $currentView === 'upcoming') ? 'active' : ''; ?>">
          <a href="todos?view=upcoming"><i class="fa fa-calendar"></i> <span>Upcoming</span></a>
        </li>
        <li class="<?php echo ($currentRoute === 'todos' && ($currentView === 'all' || $currentView === '')) ? 'active' : ''; ?>">
          <a href="todos?view=all"><i class="fa fa-check-square-o"></i> <span>All Tasks</span></a>
        </li>
        <li class="<?php echo ($currentRoute === 'todos' && $currentView === 'completed') ? 'active' : ''; ?>">
          <a href="todos?view=completed"><i class="fa fa-check-circle-o"></i> <span>Completed</span></a>
        </li>

        <li <?php echo is_active('dashboard', true); ?>>
          <a href="dashboard"><i class="fa fa-dashboard"></i> <span>Dashboard</span></a>
        </li>

        <li class="treeview <?php echo is_active(['settings/*', 'profile']); ?>">
          <a href="javascript:void(0)">
            <i class="fa fa-cogs"></i> <span>Settings</span>
            <i class="fa fa-angle-left pull-right"></i>
          </a>
          <ul class="treeview-menu">
            <li <?php echo is_active('settings/general', true); ?>>
              <a href="settings/general"><i class="fa fa-sliders"></i> General &amp; Brand</a>
            </li>
            <li <?php echo is_active('profile', true); ?>>
              <a href="profile"><i class="fa fa-user-circle"></i> My Profile</a>
            </li>
          </ul>
        </li>
      </ul>
    </section>
  </aside>
