<?php

namespace App\Http\Controllers;

use App\Http\Requests\Monitoring\DoCheckinMonitoringRequest;
use App\Http\Requests\Monitoring\SaveTemuanRequest;
use App\Http\Requests\Monitoring\UpdateMonitoringInfoRequest;
use App\Models\Category;
use App\Models\Gerai;
use App\Services\Monitoring\MonitoringAssessmentService;
use App\Services\Monitoring\MonitoringCheckinService;
use App\Services\Monitoring\MonitoringExportPdfService;
use App\Services\Monitoring\MonitoringTemuanService;
use App\Services\Monitoring\ReportTypeConfig;
use Illuminate\Http\Request;

/**
 * Base controller tipis bersama untuk Monitoring, Pra-Monitoring, dan Re-Monitoring di MARSLite.
 */
abstract class AbstractMonitoringController extends Controller
{
    abstract protected function reportType(): string;

    protected function config(): ReportTypeConfig
    {
        return ReportTypeConfig::for($this->reportType());
    }

    public function selectGerai(MonitoringCheckinService $checkin)
    {
        return $checkin->selectGerai($this->config());
    }

    public function checkinForm(Gerai $gerai, MonitoringCheckinService $checkin)
    {
        return $checkin->checkinForm($this->config(), $gerai);
    }

    public function doCheckin(DoCheckinMonitoringRequest $request, Gerai $gerai, MonitoringCheckinService $checkin)
    {
        return $checkin->doCheckin($this->config(), $request, $gerai, $request->validated());
    }

    public function assessment($id, MonitoringAssessmentService $assessment)
    {
        return $assessment->assessment($this->config(), $id);
    }

    public function startEdit($id, MonitoringAssessmentService $assessment)
    {
        return $assessment->startEdit($this->config(), $id);
    }

    public function cancelAssessment($id, MonitoringAssessmentService $assessment)
    {
        return $assessment->cancelAssessment($this->config(), $id);
    }

    public function assessmentForm($id, Category $category, MonitoringAssessmentService $assessment)
    {
        return $assessment->assessmentForm($this->config(), $id, $category);
    }

    public function saveAssessmentForm(Request $request, $id, Category $category, MonitoringAssessmentService $assessment)
    {
        return $assessment->saveAssessmentForm($this->config(), $request, $id, $category);
    }

    public function temuanForm($id, MonitoringTemuanService $temuan)
    {
        return $temuan->temuanForm($this->config(), $id);
    }

    public function saveTemuan(SaveTemuanRequest $request, $id, MonitoringTemuanService $temuan)
    {
        return $temuan->saveTemuan($this->config(), $request, $id, $request->validated());
    }

    public function submit(Request $request, $id, MonitoringAssessmentService $assessment)
    {
        return $assessment->submit($this->config(), $id);
    }

    public function show($id, MonitoringAssessmentService $assessment)
    {
        return $assessment->show($this->config(), $id);
    }

    public function pdf($id, Request $request, MonitoringExportPdfService $exportPdf)
    {
        return $exportPdf->pdf($this->config(), $id, $request);
    }

    public function updateInfo(UpdateMonitoringInfoRequest $request, $id, MonitoringTemuanService $temuan)
    {
        return $temuan->updateInfo($this->config(), $request, $id);
    }

    public function destroy(Request $request, $id, MonitoringTemuanService $temuan)
    {
        return $temuan->destroy($this->config(), $request, $id);
    }
}
