<?php

namespace Kanboard\Plugin\DailyTimeReport;

use Kanboard\Core\Plugin\Base;

class Plugin extends Base
{
    public function initialize()
    {
        //$this->route->addRoute('/daily-time-report', 'DailyTimeReportController', 'index', 'DailyTimeReport');
        $this->template->hook->attach('template:dashboard:sidebar', 'DailyTimeReport:daily_time_report/index_button');
    }

    public function getPluginName()
    {
        return 'DailyTimeReport';
    }

    public function getPluginDescription()
    {
        return 'Shows daily working time report of users by task and subtask.';
    }

    public function getPluginAuthor()
    {
        return 'Anas Mir';
    }

    public function getPluginVersion()
    {
        return '1.0.0';
    }

    public function getPluginHomepage()
    {
        return 'https://fqmsys.com';
    }
}