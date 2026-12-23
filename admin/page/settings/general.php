<?php
$pageTitle = 'General & Brand Settings';

$setting = get_site_settings(true);
$errors = get_validation_errors();
?>

<div class="content-wrapper">
    <section class="content">
        <div class="row">
            <div class="col-md-7">
                <form action="actions/settings/update_general.php" method="POST" enctype="multipart/form-data">
                    <?php echo csrf_token_tag(); ?>
                    <div class="box box-primary">
                        <div class="box-header with-border"><h3 class="box-title">Brand &amp; Identity</h3></div>
                        <div class="box-body">
                            <div class="form-group <?php echo isset($errors['site_name']) ? 'has-error' : ''; ?>">
                                <label>Site / Application Name *</label>
                                <input type="text" name="site_name" class="form-control" value="<?php echo esc(old_input('site_name', $setting['site_name'] ?? 'Admin Starter')); ?>" required>
                                <?php if (isset($errors['site_name'])) { ?><span class="help-block"><?php echo esc($errors['site_name']); ?></span><?php } ?>
                            </div>
                            <div class="form-group">
                                <label>Tagline</label>
                                <input type="text" name="tagline" class="form-control" value="<?php echo esc(old_input('tagline', $setting['tagline'] ?? '')); ?>">
                            </div>
                            <div class="form-group">
                                <label>Footer Text</label>
                                <input type="text" name="footer_text" class="form-control" value="<?php echo esc(old_input('footer_text', $setting['footer_text'] ?? '')); ?>">
                            </div>
                            <div class="row">
                                <div class="form-group col-md-6">
                                    <label>Brand Logo</label>
                                    <?php if (!empty($setting['logo'])) { ?>
                                        <div style="margin-bottom:8px;"><img src="../uploads/logos/<?php echo esc($setting['logo']); ?>" style="max-height:60px;" alt="Logo"></div>
                                    <?php } ?>
                                    <input type="file" name="logo" class="form-control" accept="image/*">
                                </div>
                                <div class="form-group col-md-6">
                                    <label>Favicon</label>
                                    <?php if (!empty($setting['favicon'])) { ?>
                                        <div style="margin-bottom:8px;"><img src="../uploads/logos/<?php echo esc($setting['favicon']); ?>" style="max-height:40px;" alt="Favicon"></div>
                                    <?php } ?>
                                    <input type="file" name="favicon" class="form-control" accept="image/*">
                                </div>
                            </div>
                        </div>
                        <div class="box-footer">
                            <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Save Settings</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </section>
</div>
