<?php
$pageTitle = 'Dashboard';
$authUser = $authUser ?? get_auth_user();
$userId = (int)$authUser['id'];

TodoService::ensureDefaultCategories($userId);
$summary = TodoService::getSummaryCounts($userId);
$todayResult = TodoService::getTasks($userId, ['view' => 'today'], 1, 8);
$todayTasks = $todayResult['items'];
?>

<div class="content-wrapper">
    <section class="content-header">
        <h1>
            Dashboard
            <small>Personal Task Overview</small>
        </h1>
    </section>

    <section class="content">
        <div class="row">
            <div class="col-lg-3 col-xs-6">
                <div class="small-box bg-aqua">
                    <div class="inner">
                        <h3><?php echo $summary['total_tasks']; ?></h3>
                        <p>Total Tasks</p>
                    </div>
                    <div class="icon"><i class="fa fa-tasks"></i></div>
                    <a href="todos?view=all" class="small-box-footer">All Tasks <i class="fa fa-arrow-circle-right"></i></a>
                </div>
            </div>

            <div class="col-lg-3 col-xs-6">
                <div class="small-box bg-yellow">
                    <div class="inner">
                        <h3><?php echo $summary['today_tasks']; ?></h3>
                        <p>Today's Tasks</p>
                    </div>
                    <div class="icon"><i class="fa fa-clock-o"></i></div>
                    <a href="todos?view=today" class="small-box-footer">View Today <i class="fa fa-arrow-circle-right"></i></a>
                </div>
            </div>

            <div class="col-lg-3 col-xs-6">
                <div class="small-box bg-green">
                    <div class="inner">
                        <h3><?php echo $summary['completed_tasks']; ?></h3>
                        <p>Completed Tasks</p>
                    </div>
                    <div class="icon"><i class="fa fa-check-circle"></i></div>
                    <a href="todos?view=completed" class="small-box-footer">View Completed <i class="fa fa-arrow-circle-right"></i></a>
                </div>
            </div>

            <div class="col-lg-3 col-xs-6">
                <div class="small-box bg-red">
                    <div class="inner">
                        <h3><?php echo $summary['overdue_tasks']; ?></h3>
                        <p>Overdue Tasks</p>
                    </div>
                    <div class="icon"><i class="fa fa-exclamation-circle"></i></div>
                    <a href="todos?view=all&amp;due_date=overdue" class="small-box-footer">View Overdue <i class="fa fa-arrow-circle-right"></i></a>
                </div>
            </div>
        </div>

        <div class="box box-primary">
            <div class="box-header with-border">
                <h3 class="box-title">Today's Tasks</h3>
                <div class="box-tools pull-right">
                    <a href="todos?view=all" class="btn btn-primary btn-xs"><i class="fa fa-check-square-o"></i> Open Todo Workspace</a>
                </div>
            </div>
            <div class="box-body table-responsive no-padding">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Category</th>
                            <th>Priority</th>
                            <th>Due Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($todayTasks)) { ?>
                            <?php foreach ($todayTasks as $t) { ?>
                                <tr>
                                    <td><strong><?php echo esc($t['title']); ?></strong></td>
                                    <td>
                                        <?php if (!empty($t['category_name'])) { ?>
                                            <?php
                                            $catHex = ltrim((string)$t['category_color'], '#');
                                            $catInk = '#ffffff';
                                            if (strlen($catHex) === 6) {
                                                $yiq = (hexdec(substr($catHex, 0, 2)) * 299 + hexdec(substr($catHex, 2, 2)) * 587 + hexdec(substr($catHex, 4, 2)) * 114) / 1000;
                                                if ($yiq >= 155) $catInk = '#0f172a';
                                            }
                                            ?>
                                            <span class="label" style="background-color:<?php echo esc($t['category_color']); ?>;color:<?php echo $catInk; ?>;">
                                                <i class="fa <?php echo esc($t['category_icon']); ?>"></i> <?php echo esc($t['category_name']); ?>
                                            </span>
                                        <?php } else { ?>
                                            <span class="label label-default">Inbox</span>
                                        <?php } ?>
                                    </td>
                                    <td><span class="label label-info">P<?php echo (int)$t['priority']; ?></span></td>
                                    <td><?php echo esc($t['due_date'] ?: '—'); ?></td>
                                </tr>
                            <?php } ?>
                        <?php } else { ?>
                            <tr><td colspan="4" class="text-center text-muted" style="padding:18px;">No pending tasks scheduled for today. <a href="todos">Add a task &rarr;</a></td></tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>
