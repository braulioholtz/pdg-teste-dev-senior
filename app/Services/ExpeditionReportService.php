<?php

namespace App\Services;

use App\Models\ExpeditionReport;
use Illuminate\Support\Collection;

class ExpeditionReportService
{
    public function summary(string $region): Collection
    {
        $reports = ExpeditionReport::query()
            ->where('region', $region)
            ->orderByDesc('anomaly_score')
            ->limit(25)
            ->with(['firstObservation:id,expedition_report_id,instrument'])
            ->withSum('observations as observation_samples', 'sample_count')
            ->get();

        return $reports->map(function (ExpeditionReport $report) {
            return [
                'expedition_code' => $report->expedition_code,
                'region' => $report->region,
                'anomaly_score' => $report->anomaly_score,
                'first_instrument' => optional($report->firstObservation)->instrument,
                'observation_samples' => (int) ($report->observation_samples ?? 0),
                'metadata' => $report->metadata,
            ];
        });
    }
}
