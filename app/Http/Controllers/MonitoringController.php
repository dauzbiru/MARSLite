<?php

namespace App\Http\Controllers;

class MonitoringController extends AbstractMonitoringController
{
    protected function reportType(): string
    {
        return 'monitoring';
    }
}
