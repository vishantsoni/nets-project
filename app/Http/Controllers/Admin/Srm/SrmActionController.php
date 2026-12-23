<?php

namespace App\Http\Controllers\Admin\Srm;

use App\Http\Controllers\Controller;
use App\Models\SrmAttendance;
use App\Models\SrmClient;
use App\Models\SrmFollowup;
use App\Models\SrmOrder;
use App\Models\SrmPayment;
use App\Models\SrmQuotation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class SrmActionController extends Controller
{
    public function checkIn(Request $request)
    {
        $this->authorize('create_srm_attendance');

        $user = auth()->user();
        $today = Carbon::today()->toDateString();

        if (SrmAttendance::where('user_id', $user->id)->where('date', $today)->exists()) {
            return back()->withErrors(['check_in' => 'You have already checked in today.']);
        }

        SrmAttendance::create([
            'user_id' => $user->id,
            'date' => $today,
            'check_in_time' => Carbon::now()->toTimeString(),
            'min_visit_target' => $user->daily_visit_target,
        ]);

        return back()->with('success', 'Check-in recorded successfully.');
    }

    public function checkOut(Request $request)
    {
        $this->authorize('update_srm_attendance');

        $user = auth()->user();
        $today = Carbon::today()->toDateString();

        $attendance = SrmAttendance::where('user_id', $user->id)->where('date', $today)->first();

        if (! $attendance) {
            return back()->withErrors(['check_out' => 'You must check in before checking out.']);
        }

        if ($attendance->check_out_time) {
            return back()->withErrors(['check_out' => 'You have already checked out today.']);
        }

        $attendance->update(['check_out_time' => Carbon::now()->toTimeString()]);

        return back()->with('success', 'Check-out recorded successfully.');
    }

    public function markFollowupCompleted(Request $request, $id)
    {
        $this->authorize('update_srm_followup');

        $followup = SrmFollowup::findOrFail($id);
        $followup->update(['status' => 'Completed']);

        return back()->with('success', 'Follow-up marked as completed.');
    }

    public function convertQuotationToOrder(Request $request, $id)
    {
        $this->authorize('create_srm_order');

        $quotation = SrmQuotation::with('client')->findOrFail($id);

        if ($quotation->order) {
            return back()->withErrors(['quotation' => 'An order already exists for this quotation.']);
        }

        $order = SrmOrder::create([
            'order_no' => SrmOrder::generateOrderNo(),
            'quotation_id' => $quotation->id,
            'client_id' => $quotation->client_id,
            'order_date' => now()->toDateString(),
            'item_description' => $quotation->item_description,
            'qty' => $quotation->qty,
            'rate' => $quotation->rate,
            'discount' => $quotation->discount,
            'total' => $quotation->total,
            'paid_amount' => 0,
            'delivery_due' => $quotation->valid_until,
            'notes' => 'Converted from quotation ' . $quotation->quote_no . '. ' . $quotation->notes,
            'status' => 'Confirmed',
            'created_by' => auth()->id(),
        ]);

        return redirect()->route('filament.admin.resources.srm-orders.view', $order)
            ->with('success', 'Order ' . $order->order_no . ' created from quotation.');
    }

    public function recordPayment(Request $request)
    {
        $this->authorize('create_srm_payment');

        $validated = $request->validate([
            'order_id' => 'required|exists:srm_orders,id',
            'client_id' => 'required|exists:srm_clients,id',
            'payment_date' => 'required|date',
            'amount' => 'required|numeric|min:0.01',
            'mode' => 'required|in:UPI,Bank Transfer,Cash,Cheque,Other',
            'reference_no' => 'nullable|string|max:255',
            'next_collection_followup_date' => 'nullable|date',
            'notes' => 'nullable|string',
        ]);

        return DB::transaction(function () use ($validated) {
            $order = SrmOrder::where('id', $validated['order_id'])->lockForUpdate()->first();

            $remaining = max(0, (float) $order->total - (float) $order->paid_amount);
            if ((float) $validated['amount'] > $remaining + 0.0001) {
                abort(409, 'Payment amount exceeds the order remaining balance of ' . number_format($remaining, 2));
            }

            $payment = SrmPayment::create([
                'order_id' => $validated['order_id'],
                'client_id' => $validated['client_id'],
                'payment_date' => $validated['payment_date'],
                'amount' => $validated['amount'],
                'mode' => $validated['mode'],
                'reference_no' => $validated['reference_no'],
                'next_collection_followup_date' => $validated['next_collection_followup_date'] ?? null,
                'notes' => $validated['notes'],
                'created_by' => auth()->id(),
            ]);

            $order->refreshStatusFromPayments();

            if ($validated['next_collection_followup_date']) {
                SrmFollowup::create([
                    'client_id' => $validated['client_id'],
                    'assigned_user_id' => auth()->id(),
                    'due_date' => $validated['next_collection_followup_date'],
                    'task' => 'Collection follow-up for order ' . $order->order_no,
                    'source' => 'Payment',
                    'status' => 'Pending',
                ]);
            }

            return redirect()->route('filament.admin.resources.srm-orders.view', $order)
                ->with('success', 'Payment of ' . number_format($validated['amount'], 2) . ' recorded.');
        });
    }

    public function deletePayment(Request $request, $id)
    {
        $this->authorize('delete_srm_payment');

        return DB::transaction(function () use ($id) {
            $payment = SrmPayment::findOrFail($id);
            $order = $payment->order;

            $payment->delete();

            $order->refreshStatusFromPayments();

            return back()->with('success', 'Payment deleted and order status updated.');
        });
    }
}