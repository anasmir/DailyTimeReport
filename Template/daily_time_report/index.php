<?php
    function convertToTimeFormat($hours){
        $hour=$hours;$minute="00";$seconds="00";
        if(strpos($hours, ".") !== false){
            $arr = explode(".", $hours);
            $hour = $arr[0];
            
            $value2 = $arr[1]*0.6;
            $minute = $value2;
            if(strpos($value2, ".") !== false){
                $arr2 = explode(".",$value2);
                $minute=$arr2[0];
                $seconds = $arr2[1];
            }
        }
        

        return str_pad($hour, 2, '0',STR_PAD_LEFT).":".str_pad($minute, 2, '0',STR_PAD_LEFT).":".str_pad($seconds, 2, '0',STR_PAD_LEFT);

    }
?>
<div class="page-header">
    <h2><?= t('Daily Time Report') ?></h2>
</div>
<div class="panel">
                <form method="get" action="<?= $this->url->href('DailyTimeReportController', 'index', array('plugin'=>'DailyTimeReport')) ?>">
                    <input type="hidden" name="controller" value="DailyTimeReportController">
                    <input type="hidden" name="action" value="index">
                    <input type="hidden" name="plugin" value="DailyTimeReport">
                    <div class="form-columns">
                        <div>
                            <label><?= t('User') ?>:</label>
                            <select name="user_id" style="width: 120px;">
                                <option value="0"><?= t('All users') ?></option>
                                <?php foreach ($users as $user): ?>
                                    <option value="<?= $user['id'] ?>" <?= $user_id == $user['id'] ? 'selected' : '' ?>>
                                        <?= $this->text->e($user['username']) ?>
                                    </option>
                                <?php endforeach ?>
                            </select>
                        </div>
                        <div>
                            <label><?= t('Type') ?>:</label>
                            <Select name="task_type" style="width: 120px;">
                                <option value="subtask" <?php echo $tasktype==="subtask"?'selected':""; ?>>Sub-Tasks</option>
                                <option value="task" <?php echo $tasktype==="task"?'selected':""; ?>>Tasks</option>
                                <option value="all" <?php echo $tasktype==="" || $tasktype===null || $tasktype==="all" ?'selected':""; ?>>All</option>
                            </Select>
                        </div>
                        <div>
                            <label><?= t('Project') ?></label>
                            <select name="project_id">
                                <option value="0"><?= t('All Projects') ?></option>
                                <?php foreach ($projects as $project): ?>
                                    <option value="<?= $project['id'] ?>" <?= $project_id == $project['id'] ? 'selected' : '' ?>>
                                        <?= $this->text->e($project['name']) ?>
                                    </option>
                                <?php endforeach ?>
                            </select>
                        </div>
                        <div>
                            <label><?= t('Range') ?>:</label>
                            <select name="range" style="width: 120px;">
                                <option value="daily" <?= $range === 'daily' ? 'selected' : '' ?>><?= t('Daily') ?></option>
                                <option value="weekly" <?= $range === 'weekly' ? 'selected' : '' ?>><?= t('Weekly') ?></option>
                                <option value="monthly" <?= $range === 'monthly' ? 'selected' : '' ?>><?= t('Monthly') ?></option>
                            </select>
                        </div>
                        <div>
                            <label><?= t('Date') ?>:</label>
                            <input type="date" name="date" value="<?= $selected_date ?>">
                        </div>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-blue"><?= t('Generate Report') ?></button>
                        <a href="<?= $this->url->href('DailyTimeReportController', 'export', ['plugin' => 'DailyTimeReport', 'date' => $selected_date, 'range' => $range, /*'project_id' => $project_id,*/ 'user_id' => $user_id]) ?>" class="btn btn-green">
                            <?= t('Export CSV') ?>
                        </a>
                    </div>
                   
                </form>
    
    <?php /*
    <a href="<?= $this->url->href('DailyTimeReportController', 'export', ['plugin' => 'DailyTimeReport', 'date' => $selected_date/*, 'project_id' => $project_id*]) ?>" class="btn btn-green">
        <?= t('Export CSV') ?>
    </a> */?>
    <h3><?= t('Total Working Hours by User') ?></h3>
    <table class="table-striped">
        <thead>
            <tr>
                <th><?= t('Username') ?></th>
                <th><?= t('Total Working Time') ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($userTotals as $user => $total): ?>
            <tr>
                <td><?= $this->text->e($user) ?></td>
                <td><?php 
                
                echo $this->text->e(convertToTimeFormat(round($total, 2)));
                //round($total, 2) 
                ?>
            
            
            </td>
            </tr>
            <?php endforeach ?>
        </tbody>
    </table>

    <?php if (!empty($reports)): ?>
        <table class="table-striped">
            <thead>
                <tr>
                    <th><?= t('Username') ?></th>
                    <th><?= t('Task') ?></th>
                    <th><?= t('Subtask') ?></th>
                    <th><?= t('Date') ?></th>
                    <th><?= t('Working Time') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reports as $row): ?>
                    <tr>
                        <td><?= $this->text->e($row['username']) ?></td>
                        <td style="padding: 0px 7px;"><?= $this->text->e($row['task_title']) ?></td>
                        <td><?= $this->text->e($row['subtask_title']) ?></td>
                        <td style="width: 100px;text-align: center;"><?= $this->text->e($row['date']) ?></td>
                        <td style="width: 120px;text-align: right;"><?php 
                        
                        echo $this->text->e(convertToTimeFormat(round($row['hours_spent'], 2)));/*. " ( ".
                         $this->text->e(round($row['hours_spent'], 2))
                         ." )";*/
                        
                        ?></td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    <?php else: ?>
        <p><?= t('No data available for this date.') ?></p>
    <?php endif ?>

</div>