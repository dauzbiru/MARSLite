<?php

namespace App\Http\Controllers;

class ReMonitoringController extends AbstractMonitoringController
{
    protected function reportType(): string
    {
        return 're-monitoring';
    }
}
