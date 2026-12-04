<?php

namespace App\Http\Controllers;

class PraMonitoringController extends AbstractMonitoringController
{
    protected function reportType(): string
    {
        return 'pra-monitoring';
    }

    protected function usesCoverLetterPdf(): bool
    {
        return true;
    }
}
