<?php

namespace App\Controllers\Manage;

use App\Controllers\BaseController;
use App\Libraries\SimpleXlsx;
use App\Models\ActivityLogModel;
use App\Models\EventModel;
use App\Services\ReportService;
use CodeIgniter\HTTP\ResponseInterface;
use Dompdf\Dompdf;
use Dompdf\Options;

/** Reporting PDF / Excel (FR-061 s.d. FR-067). */
class ReportController extends BaseController
{
    public function index(): string
    {
        return view('manage/reports/index', ['title' => 'Laporan', 'types' => ReportService::TYPES]);
    }

    public function show(string $type): string
    {
        $this->checkType($type);

        return view('manage/reports/show', [
            'title'   => ReportService::TYPES[$type][0],
            'report'  => (new ReportService($this->user))->build($type, $this->filters()),
            'filters' => $this->filters(),
            'events'  => model(EventModel::class)->ownedBy($this->user)->orderBy('event_date', 'DESC')->findAll(),
            'types'   => ReportService::TYPES,
        ]);
    }

    public function export(string $type, string $format): ResponseInterface
    {
        $this->checkType($type);
        $report   = (new ReportService($this->user))->build($type, $this->filters());
        $filename = 'Laporan-' . ucfirst($type) . '-' . date('Ymd-His');
        ActivityLogModel::record('report.export', "Ekspor laporan {$report['title']} ({$format})");

        if ($format === 'xlsx') {
            $rows = [];
            foreach ($report['rows'] as $r) {
                $rows[] = array_map(static fn ($k) => $r[$k] ?? '', array_keys($report['columns']));
            }
            if ($report['totals']) {
                $rows[] = array_map(static fn ($k) => $report['totals'][$k] ?? ($k === array_key_first($report['columns']) ? 'TOTAL' : ''), array_keys($report['columns']));
            }
            $title = 'TIKETIN - ' . $report['title'] . ($report['period'] ? ' (' . $report['period'][0] . ' s.d. ' . $report['period'][1] . ')' : '');

            return $this->response
                ->setContentType('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
                ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '.xlsx"')
                ->setBody(SimpleXlsx::build(ucfirst($type), array_values($report['columns']), $rows, $title));
        }

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $pdf = new Dompdf($options);
        $pdf->loadHtml(view('pdf/report', ['report' => $report, 'user' => $this->user]));
        $pdf->setPaper('A4', count($report['columns']) > 6 ? 'landscape' : 'portrait');
        $pdf->render();

        return $this->response
            ->setContentType('application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '.pdf"')
            ->setBody($pdf->output());
    }

    private function filters(): array
    {
        return [
            'from'     => (string) $this->request->getGet('from'),
            'to'       => (string) $this->request->getGet('to'),
            'event_id' => (int) $this->request->getGet('event_id') ?: null,
        ];
    }

    private function checkType(string $type): void
    {
        if (! isset(ReportService::TYPES[$type])) {
            $this->notFound('Laporan tidak ditemukan.');
        }
    }
}
