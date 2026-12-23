<?php

namespace App\Http\Controllers\Admin\Srm;

use App\Http\Controllers\Controller;
use App\Models\SrmOrder;
use App\Models\SrmQuotation;
use Illuminate\Support\Facades\Gate;

class SrmPrintController extends Controller
{
    public function quotation($id)
    {
        if (! Gate::allows('view_srm_quotation')) {
            abort(403);
        }

        $quotation = SrmQuotation::with('client', 'creator')->findOrFail($id);

        return view('srm.print.quotation', compact('quotation'));
    }

    public function order($id)
    {
        if (! Gate::allows('view_srm_order')) {
            abort(403);
        }

        $order = SrmOrder::with('client', 'creator')->findOrFail($id);

        return view('srm.print.order', compact('order'));
    }
}