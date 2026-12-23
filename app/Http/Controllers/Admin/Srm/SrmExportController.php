<?php

namespace App\Http\Controllers\Admin\Srm;

use App\Http\Controllers\Controller;
use App\Models\SrmAttendance;
use App\Models\SrmClient;
use App\Models\SrmFollowup;
use App\Models\SrmOrder;
use App\Models\SrmPayment;
use App\Models\SrmQuotation;
use App\Models\SrmVisit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class SrmExportController extends Controller
{
    public function export(Request $request, string $resource)
    {
        $ability = match ($resource) {
            'clients' => 'view_any_srm_client',
            'visits' => 'view_any_srm_visit',
            'followups' => 'view_any_srm_followup',
            'attendance' => 'view_any_srm_attendance',
            'quotations' => 'view_any_srm_quotation',
            'orders' => 'view_any_srm_order',
            'payments' => 'view_any_srm_payment',
            default => abort(404),
        };

        if (! Gate::allows($ability)) {
            abort(403, 'You do not have permission to export this data.');
        }

        $data = $this->fetchData($resource, $request);

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="srm_' . $resource . '_' . now()->format('YmdHis') . '.csv"',
        ];

        $callback = function () use ($data, $resource) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $this->getColumns($resource));
            foreach ($data as $row) {
                fputcsv($handle, $this->rowValues($resource, $row));
            }
            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    protected function fetchData(string $resource, Request $request)
    {
        return match ($resource) {
            'clients' => SrmClient::with('assignedUser', 'coordinator')->orderBy('created_at', 'desc')->get(),
            'visits' => SrmVisit::with('client', 'user')->orderBy('visit_date', 'desc')->get(),
            'followups' => SrmFollowup::with('client', 'assignedUser')->orderBy('due_date', 'desc')->get(),
            'attendance' => SrmAttendance::with('user')->orderBy('date', 'desc')->get(),
            'quotations' => SrmQuotation::with('client', 'creator')->orderBy('quote_date', 'desc')->get(),
            'orders' => SrmOrder::with('client', 'creator')->orderBy('order_date', 'desc')->get(),
            'payments' => SrmPayment::with('order', 'client', 'creator')->orderBy('payment_date', 'desc')->get(),
            default => collect(),
        };
    }

    protected function getColumns(string $resource): array
    {
        return match ($resource) {
            'clients' => ['name', 'type', 'city', 'town_area', 'address', 'principal_director', 'contact_person', 'mobile', 'email', 'student_strength', 'assigned_user', 'coordinator', 'products_interest', 'notes'],
            'visits' => ['client', 'user', 'visit_date', 'kind', 'outcome', 'next_follow_up_date', 'next_follow_up_note', 'discussion_notes'],
            'followups' => ['client', 'assigned_user', 'due_date', 'task', 'source', 'status'],
            'attendance' => ['user', 'date', 'check_in_time', 'check_out_time', 'min_visit_target'],
            'quotations' => ['quote_no', 'client', 'quote_date', 'valid_until', 'item_description', 'qty', 'rate', 'discount', 'total', 'notes', 'status', 'created_by'],
            'orders' => ['order_no', 'quotation_id', 'client', 'order_date', 'item_description', 'qty', 'rate', 'discount', 'total', 'paid_amount', 'delivery_due', 'notes', 'status', 'created_by'],
            'payments' => ['order_id', 'client', 'payment_date', 'amount', 'mode', 'reference_no', 'next_collection_followup_date', 'notes', 'created_by'],
            default => [],
        };
    }

    protected function rowValues(string $resource, $row): array
    {
        return match ($resource) {
            'clients' => [
                $row->name, $row->type, $row->city, $row->town_area, $row->address,
                $row->principal_director, $row->contact_person, $row->mobile, $row->email,
                $row->student_strength, $row->assignedUser?->name, $row->coordinator?->name,
                $row->products_interest, $row->notes,
            ],
            'visits' => [
                $row->client->name, $row->user->name, $row->visit_date, $row->kind, $row->outcome,
                $row->next_follow_up_date, $row->next_follow_up_note, $row->discussion_notes,
            ],
            'followups' => [
                $row->client->name, $row->assignedUser->name, $row->due_date, $row->task, $row->source, $row->status,
            ],
            'attendance' => [
                $row->user->name, $row->date, $row->check_in_time, $row->check_out_time, $row->min_visit_target,
            ],
            'quotations' => [
                $row->quote_no, $row->client->name, $row->quote_date, $row->valid_until, $row->item_description,
                $row->qty, $row->rate, $row->discount, $row->total, $row->notes, $row->status, $row->creator?->name,
            ],
            'orders' => [
                $row->order_no, $row->quotation_id, $row->client->name, $row->order_date, $row->item_description,
                $row->qty, $row->rate, $row->discount, $row->total, $row->paid_amount, $row->delivery_due,
                $row->notes, $row->status, $row->creator?->name,
            ],
            'payments' => [
                $row->order_id, $row->client->name, $row->payment_date, $row->amount, $row->mode,
                $row->reference_no, $row->next_collection_followup_date, $row->notes, $row->creator?->name,
            ],
            default => [],
        };
    }
}