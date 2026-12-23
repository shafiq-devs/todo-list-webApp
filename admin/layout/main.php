<?php
$siteSetting = $siteSetting ?? get_site_settings();
$siteName = $siteSetting['site_name'] ?: 'Admin Starter';
$faviconUrl = !empty($siteSetting['favicon']) ? '../uploads/logos/' . $siteSetting['favicon'] : '../images/logo/fav.png';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <?php echo '<BASE href="' . esc(admin_base_url()) . '">'; ?>
  <title><?php echo esc(($pageTitle ?? 'Admin Panel') . ' | ' . $siteName); ?></title>
  <link rel="manifest" href="../manifest.php">
  <link rel="apple-touch-icon" href="../images/pwa/icon-192.png">
  <link rel="icon" type="image/png" href="<?php echo esc($faviconUrl); ?>">
  <meta content="width=device-width, initial-scale=1, viewport-fit=cover" name="viewport">
  <meta name="theme-color" content="#3a86ff">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="default">
  <link rel="stylesheet" href="assets/bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="assets/dist/css/font-awesome/css/font-awesome.min.css">
  <link rel="stylesheet" href="assets/dist/css/AdminLTE.min.css">
  <link rel="stylesheet" href="assets/dist/css/skins/_all-skins.min.css">
  <link rel="stylesheet" href="assets/css/sidebar-theme.css?v=5">
  <script src="assets/plugins/jQuery/jQuery-2.2.0.min.js"></script>
  <?php echo $pageStyles ?? ''; ?>
</head>
<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">

  <?php include COMPONENTS_PATH . '/header.php'; ?>
  <?php include COMPONENTS_PATH . '/sidebar.php'; ?>

  <?php echo $content ?? ''; ?>

  <?php include COMPONENTS_PATH . '/footer.php'; ?>

</div><!-- ./wrapper -->

<?php include COMPONENTS_PATH . '/flash.php'; ?>

<script src="assets/bootstrap/js/bootstrap.min.js"></script>
<script src="assets/plugins/fastclick/fastclick.js"></script>
<script src="assets/dist/js/app.min.js"></script>
<script src="assets/js/pwa.js?v=1"></script>
<?php echo $pageScripts ?? ''; ?>
</body>
</html>
