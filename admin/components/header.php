<?php
$authUser = $authUser ?? get_auth_user();
$siteSetting = $siteSetting ?? get_site_settings();
$siteName = $siteSetting['site_name'] ?: 'Admin Starter';
$logoPath = !empty($siteSetting['logo']) ? '../uploads/logos/' . $siteSetting['logo'] : '../images/logo/logo2.png';
$displayName = $authUser['name'] ?: ($authUser['username'] ?: 'Account');
$shortBrand = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $siteName), 0, 3) ?: 'TDL');
?>
  <header class="main-header">
    <a href="todos" class="logo">
      <span class="logo-mini"><?php echo esc($shortBrand); ?></span>
      <span class="logo-lg"><img src="<?php echo esc($logoPath); ?>" width="70%" alt="<?php echo esc($siteName); ?>"></span>
    </a>
    <nav class="navbar navbar-static-top">
      <a href="#" class="sidebar-toggle" data-toggle="offcanvas" role="button">
        <span class="sr-only">Toggle navigation</span>
        <span class="icon-bar"></span>
        <span class="icon-bar"></span>
        <span class="icon-bar"></span>
      </a>

      <div class="navbar-custom-menu">
        <ul class="nav navbar-nav">
          <li>
            <a href="" onclick="var ic = this.querySelector('i'); if (ic) { ic.classList.add('fa-spin'); } window.location.reload(); return false;" title="Refresh Page" aria-label="Refresh Page">
              <i class="fa fa-refresh" aria-hidden="true"></i>
            </a>
          </li>
          <li class="dropdown user user-menu">
            <a href="#" class="dropdown-toggle" data-toggle="dropdown">
              <img src="assets/dist/img/avatar5.png" class="user-image" alt="User Image">
              <span class="hidden-xs"><?php echo esc($displayName); ?></span>
            </a>
            <ul class="dropdown-menu">
              <li class="user-header">
                <img src="assets/dist/img/avatar5.png" class="img-circle" alt="User Image">
                <p><?php echo esc($displayName); ?>
                  <small><span class="hidden-xs"><?php echo esc($authUser['email']); ?></span></small>
                </p>
              </li>
              <li class="user-footer">
                <div class="pull-left">
                  <a href="profile" class="btn btn-default btn-flat">Profile</a>
                </div>
                <div class="pull-right">
                  <a href="logout.php" class="btn btn-default btn-flat">Sign out</a>
                </div>
              </li>
            </ul>
          </li>
        </ul>
      </div>
    </nav>
  </header>
