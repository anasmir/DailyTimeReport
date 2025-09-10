<?php

namespace Kanboard\Plugin\DailyTimeReport\Controller;

use Kanboard\Controller\BaseController;

class DailyTimeReportController extends BaseController
{
    public function index()
    {
        $date = $this->request->getStringParam('date', date('Y-m-d'));
		$task_type = $this->request->getStringParam('task_type', date('Y-m-d'));
        $user_id = $this->request->getIntegerParam('user_id', 0);
        $range = $this->request->getStringParam('range', 'daily');
        $project_id = $this->request->getIntegerParam('project_id', 0);
        $start = $date;
        $end = $date;
        if ($range === 'weekly') {
            $start = date('Y-m-d', strtotime('monday this week', strtotime($date)));
            $end = date('Y-m-d', strtotime('sunday this week', strtotime($date)));
        } elseif ($range === 'monthly') {
            $start = date('Y-m-01', strtotime($date));
            $end = date('Y-m-t', strtotime($date));
        }
		$pdo = $this->db->getConnection();
        
        $stmt = $this->execute_query($pdo, $task_type, $date, $start, $end, $project_id, $user_id);
        
        $reports = $stmt->fetchAll();

        $userTotals = [];
        foreach ($reports as $row) {
            $username = $row['username'];
            $userTotals[$username] = ($userTotals[$username] ?? 0) + $row['hours_spent'];
        }
        $projects = $this->projectModel->getAll();
        $users = $this->userModel->getAll();

        $this->response->html($this->helper->layout->app('DailyTimeReport:daily_time_report/index', [
            'title' => t('Daily Time Report'),
            'reports' => $reports,
            'selected_date' => $date,
            'project_id' => $project_id,
            'projects' => $projects,
            'range' => $range,
            'tasktype' => $task_type,
            'userTotals' => $userTotals,
            'user_id' => $user_id,
            'users' => $users,
        ]));

        // $this->response->html($this->template->render('DailyTimeReport:daily_time_report/index', [
        //     'title' => t('Daily Time Report'),
        //     'reports' => $reports,
        //     'selected_date' => $date,
        //     'range' => $range,
        //     'task_type' => $task_type,
        //     'userTotals' => $userTotals,
        //     'user_id' => $user_id,
        //     'users' => $users,
        // ]));

        /*
		$stmt = $pdo->prepare("
			SELECT username, task_title, subtask_title, date, SUM(hours_spent) as hours_spent FROM (
				-- Subtask time
				SELECT 
					u.username,
					t.title AS task_title,
					s.title AS subtask_title,
					DATE(FROM_UNIXTIME(stt.start)) AS date,
					stt.time_spent AS hours_spent
				FROM subtask_time_tracking stt
				JOIN subtasks s ON stt.subtask_id = s.id
				JOIN tasks t ON s.task_id = t.id
				JOIN users u ON stt.user_id = u.id
				WHERE DATE(FROM_UNIXTIME(stt.start)) = ?

				UNION ALL

				-- Task time
				SELECT 
					u.username,
					t.title AS task_title,
					NULL AS subtask_title,
					DATE(FROM_UNIXTIME(tr.date)) AS date,
					tr.time_spent AS hours_spent
				FROM transitions tr
				JOIN tasks t ON tr.task_id = t.id
				JOIN users u ON tr.user_id = u.id
				WHERE DATE(FROM_UNIXTIME(tr.date)) = ?
			) AS all_data
			GROUP BY username, task_title, subtask_title, date
			ORDER BY username, date, task_title
		");

		$stmt->execute([$date, $date]); */
		

        /*$reports = $this->db->getConnection()->prepare(
            // Combined task + subtask query
            "
            SELECT username, task_title, subtask_title, date, SUM(hours_spent) as hours_spent FROM (
                -- Subtask time
                SELECT 
                    u.username,
                    t.title AS task_title,
                    s.title AS subtask_title,
                    DATE(FROM_UNIXTIME(stt.start)) AS date,
                    stt.time_spent AS hours_spent
                FROM subtask_time_tracking stt
                JOIN subtasks s ON stt.subtask_id = s.id
                JOIN tasks t ON s.task_id = t.id
                JOIN users u ON stt.user_id = u.id
                WHERE DATE(FROM_UNIXTIME(stt.start)) = ?
                
                UNION ALL

                -- Task time
                SELECT 
                    u.username,
                    t.title AS task_title,
                    NULL AS subtask_title,
                    DATE(FROM_UNIXTIME(tr.date)) AS date,
                    tr.time_spent AS hours_spent
                FROM transitions tr
                JOIN tasks t ON tr.task_id = t.id
                JOIN users u ON tr.user_id = u.id
                WHERE DATE(FROM_UNIXTIME(tr.date)) = ?
            ) AS all_data
            GROUP BY username, task_title, subtask_title, date
            ORDER BY username, date, task_title
            ", [$date, $date]
        )->fetchAll();*/

       
    }
    public function export()
    {
        $date = $this->request->getStringParam('date', date('Y-m-d'));
		$task_type = $this->request->getStringParam('task_type', "subtask");
        $user_id = $this->request->getIntegerParam('user_id', 0);
        $range = $this->request->getStringParam('range', 'daily');
        $project_id = $this->request->getIntegerParam('project_id', 0);
        $start = $date;
        $end = $date;
        if ($range === 'weekly') {
            $start = date('Y-m-d', strtotime('monday this week', strtotime($date)));
            $end = date('Y-m-d', strtotime('sunday this week', strtotime($date)));
        } elseif ($range === 'monthly') {
            $start = date('Y-m-01', strtotime($date));
            $end = date('Y-m-t', strtotime($date));
        }
		$pdo = $this->db->getConnection();
        $stmt = $this->execute_query($pdo, $task_type, $date, $start, $end, $project_id, $user_id);
        
        $reports = $stmt->fetchAll();

        // Use same logic to calculate $start and $end dates as in index()

        // Run the same SQL query to get $reports

        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="daily_time_report_' . $date . '.csv"');

        $fp = fopen('php://output', 'w');

        // Header row
        fputcsv($fp, ['Username', 'Task', 'Subtask', 'Date', 'Hours Spent']);

        foreach ($reports as $row) {
            // Clean text values by stripping tags (if any)
            fputcsv($fp, [
                strip_tags($row['username']),
                strip_tags($row['task_title']),
                strip_tags($row['subtask_title'] ?? ''),
                strip_tags($row['date']),
                round($row['hours_spent'], 2)
            ]);
        }

        fclose($fp);
        exit;
    }
    public function execute_query($pdo, $task_type, $date, $start, $end, $project_id, $user_id)
    {
        
        switch ($task_type) {
            case 'task':
                $stmt = $pdo->prepare("
                    SELECT username, task_title, subtask_title, date, SUM(hours_spent) as hours_spent FROM (

                        -- Task time
                        SELECT 
                            u.username,
                            t.title AS task_title,
                            NULL AS subtask_title,
                            DATE(FROM_UNIXTIME(tr.date)) AS date,
                            tr.time_spent AS hours_spent
                        FROM transitions tr
                        JOIN tasks t ON tr.task_id = t.id
                        JOIN users u ON tr.user_id = u.id
                        WHERE DATE(FROM_UNIXTIME(tr.date)) BETWEEN ? AND ? 
                        AND (? = 0 OR t.project_id = ?)
                        AND (? = 0 OR tr.user_id = ?)
                    ) AS all_data
                    GROUP BY username, task_title, subtask_title, date
                    ORDER BY username, date, task_title
                ");

                $stmt->execute([$start, $end, $project_id, $project_id, $user_id, $user_id]);
                break;
            case "all":
            $stmt = $pdo->prepare("
                    SELECT username, task_title, subtask_title, date, SUM(hours_spent) as hours_spent FROM (
                        -- Subtask time
                        SELECT 
                            u.username,
                            t.title AS task_title,
                            s.title AS subtask_title,
                            DATE(FROM_UNIXTIME(stt.start)) AS date,
                            stt.time_spent AS hours_spent
                        FROM subtask_time_tracking stt
                        JOIN subtasks s ON stt.subtask_id = s.id
                        JOIN tasks t ON s.task_id = t.id
                        JOIN users u ON stt.user_id = u.id
                        WHERE DATE(FROM_UNIXTIME(stt.start)) BETWEEN ? AND ? 
                        AND (? = 0 OR t.project_id = ?)
                        AND (? = 0 OR stt.user_id = ?)

                        UNION ALL

                        -- Task time
                        SELECT 
                            u.username,
                            t.title AS task_title,
                            NULL AS subtask_title,
                            DATE(FROM_UNIXTIME(tr.date)) AS date,
                            tr.time_spent AS hours_spent
                        FROM transitions tr
                        JOIN tasks t ON tr.task_id = t.id
                        JOIN users u ON tr.user_id = u.id
                        WHERE DATE(FROM_UNIXTIME(tr.date)) BETWEEN ? AND ? 
                        AND (? = 0 OR t.project_id = ?)
                        AND (? = 0 OR tr.user_id = ?)
                    ) AS all_data
                    GROUP BY username, task_title, subtask_title, date
                    ORDER BY username, date, task_title
                ");

                $stmt->execute([$start, $end, $project_id, $project_id, $user_id,$user_id, $start, $end, $project_id, $project_id, $user_id, $user_id]);
                break;
                default:
                    $stmt = $pdo->prepare("
                        SELECT username, task_title, subtask_title, date, SUM(hours_spent) as hours_spent FROM (
                            -- Subtask time
                            SELECT 
                                u.username,
                                t.title AS task_title,
                                s.title AS subtask_title,
                                DATE(FROM_UNIXTIME(stt.start)) AS date,
                                stt.time_spent AS hours_spent
                            FROM subtask_time_tracking stt
                            JOIN subtasks s ON stt.subtask_id = s.id
                            JOIN tasks t ON s.task_id = t.id
                            JOIN users u ON stt.user_id = u.id
                            WHERE DATE(FROM_UNIXTIME(stt.start)) BETWEEN ? AND ?
                            AND (? = 0 OR t.project_id = ?)
                            AND (? = 0 OR stt.user_id = ?)
                        ) AS all_data
                        GROUP BY username, task_title, subtask_title, date
                        ORDER BY username, date, task_title
                    ");
    
                    $stmt->execute([$start, $end, $project_id, $project_id, $user_id, $user_id]);
                    break;
        }
        return $stmt;
    }
}