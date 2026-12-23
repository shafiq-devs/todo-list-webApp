<?php
$siteSetting = $siteSetting ?? get_site_settings();
$siteName = $siteSetting['site_name'] ?: 'Admin Starter';
$footerText = $siteSetting['footer_text'] ?: 'All rights reserved.';
?>
  <footer class="main-footer">
    <div class="pull-right hidden-xs">
      <b>PHP</b> <?php echo esc(PHP_VERSION); ?>
    </div>
    <strong>Copyright &copy; <?php echo date('Y'); ?> <a href="todos"><?php echo esc($siteName); ?></a>.</strong> <?php echo esc($footerText); ?>
  </footer>
