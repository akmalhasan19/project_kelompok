<?php

namespace App\Http\Requests\Manager;

use App\Http\Requests\Admin\ReportFilterRequest as BaseReportFilterRequest;
use Illuminate\Support\Facades\Gate;

/**
 * Validasi filter laporan dan export CSV Manager.
 *
 * Rules identik dengan versi admin; hanya gerbang otorisasi yang berbeda.
 */
class ReportFilterRequest extends BaseReportFilterRequest
{
    public function authorize(): bool
    {
        return Gate::allows('report.viewFacility');
    }
}
