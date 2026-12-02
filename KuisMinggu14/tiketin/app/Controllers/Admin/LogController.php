<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\ActivityLogModel;
use App\Models\PaymentLogModel;

/** Audit trail (NFR-015) & log callback pembayaran (PRD §11.5). */
class LogController extends BaseController
{
    public function activity(): string
    {
        $q     = trim((string) $this->request->getGet('q'));
        $model = model(ActivityLogModel::class)->select('activity_logs.*, users.name AS user_name')
            ->join('users', 'users.id = activity_logs.user_id', 'left');
        if ($q !== '') {
            $model->groupStart()->like('activity_logs.activity', $q)->orLike('activity_logs.description', $q)
                ->orLike('users.name', $q)->groupEnd();
        }

        return view('admin/logs', [
            'title' => 'Audit Log Aktivitas',
            'logs'  => $model->orderBy('activity_logs.id', 'DESC')->paginate(20),
            'pager' => model(ActivityLogModel::class)->pager,
            'q'     => $q,
        ]);
    }

    public function payments(): string
    {
        return view('admin/payment_logs', [
            'title' => 'Log Callback Pembayaran',
            'logs'  => model(PaymentLogModel::class)->select('payment_logs.*, payments.payment_reference')
                ->join('payments', 'payments.id = payment_logs.payment_id', 'left')
                ->orderBy('payment_logs.id', 'DESC')->paginate(20),
            'pager' => model(PaymentLogModel::class)->pager,
        ]);
    }
}
