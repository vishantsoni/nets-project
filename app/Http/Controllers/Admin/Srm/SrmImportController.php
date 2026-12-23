<?php

namespace App\Http\Controllers\Admin\Srm;

use App\Http\Controllers\Controller;
use App\Models\SrmClient;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\SrmClientImport;

class SrmImportController extends Controller
{
    public function template()
    {
        $this->authorize('create_srm_client');

        $headers = [
            'name',
            'type',
            'city',
            'town_area',
            'address',
            'principal_director',
            'contact_person',
            'mobile',
            'email',
            'student_strength',
            'assigned_user_email',
            'coordinator_email',
            'products_interest',
            'notes',
        ];

        $fileName = 'srm_clients_template_' . now()->format('YmdHis') . '.xlsx';

        return Excel::download(new \App\Exports\SrmClientTemplateExport($headers), $fileName);
    }

    public function showImportForm()
    {
        $this->authorize('create_srm_client');

        return view('srm.import');
    }

    public function import(Request $request)
    {
        $this->authorize('create_srm_client');

        $request->validate([
            'file' => 'required|file|max:10240',
        ]);

        $ext = strtolower($request->file('file')->getClientOriginalExtension());
        if (! in_array($ext, ['xlsx', 'xls', 'csv'])) {
            back()->withErrors(['file' => 'Only .xlsx, .xls and .csv files are allowed.']);
        }

        $import = new SrmClientImport();
        Excel::import($import, $request->file('file'));

        $summary = $import->getSummary();

        return back()->with('success', sprintf(
            'Import complete: %d added, %d updated, %d skipped.',
            $summary['added'],
            $summary['updated'],
            $summary['skipped']
        ));
    }
}