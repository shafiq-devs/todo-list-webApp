<?php
$pageTitle = 'Edit Profile';

$authUser = get_auth_user(true);
$errors = get_validation_errors();
?>

<div class="content-wrapper">
    <section class="content-header">
        <h1>My Profile</h1>
    </section>
    <section class="content">
        <div class="row">
            <div class="col-md-6">
                <div class="box box-primary">
                    <div class="box-header with-border"><h3 class="box-title">Update Account</h3></div>
                    <form action="actions/profile/update.php" method="POST">
                        <?php echo csrf_token_tag(); ?>
                        <div class="box-body">
                            <div class="form-group <?php echo isset($errors['name']) ? 'has-error' : ''; ?>">
                                <label>Full Name *</label>
                                <input type="text" name="name" class="form-control" value="<?php echo esc(old_input('name', $authUser['name'])); ?>" required>
                                <?php if (isset($errors['name'])) { ?><span class="help-block"><?php echo esc($errors['name']); ?></span><?php } ?>
                            </div>
                            <div class="form-group <?php echo isset($errors['username']) ? 'has-error' : ''; ?>">
                                <label>Username *</label>
                                <input type="text" name="username" class="form-control" value="<?php echo esc(old_input('username', $authUser['username'])); ?>" required>
                                <?php if (isset($errors['username'])) { ?><span class="help-block"><?php echo esc($errors['username']); ?></span><?php } ?>
                            </div>
                            <div class="form-group <?php echo isset($errors['email']) ? 'has-error' : ''; ?>">
                                <label>Email *</label>
                                <input type="email" name="email" class="form-control" value="<?php echo esc(old_input('email', $authUser['email'])); ?>" required>
                                <?php if (isset($errors['email'])) { ?><span class="help-block"><?php echo esc($errors['email']); ?></span><?php } ?>
                            </div>
                            <div class="form-group <?php echo isset($errors['password']) ? 'has-error' : ''; ?>">
                                <label>New Password <small class="text-muted">(leave blank to keep current)</small></label>
                                <input type="password" name="password" class="form-control" autocomplete="new-password">
                                <?php if (isset($errors['password'])) { ?><span class="help-block"><?php echo esc($errors['password']); ?></span><?php } ?>
                            </div>
                            <div class="form-group">
                                <label>Confirm Password</label>
                                <input type="password" name="password_confirmation" class="form-control" autocomplete="new-password">
                            </div>
                        </div>
                        <div class="box-footer">
                            <button type="submit" class="btn btn-primary">Save Changes</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>
</div>
