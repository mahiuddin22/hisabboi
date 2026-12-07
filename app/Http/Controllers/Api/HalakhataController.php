<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CustomerPayment;
use App\Models\HalakhataEvent;
use App\Models\HalakhataTemplate;
use App\Services\HalakhataService;
use Illuminate\Http\Request;

class HalakhataController extends Controller
{
    public function __construct(private readonly HalakhataService $halakhataService)
    {
    }

    private function checkApiAccess(string $permission = 'customers.view')
    {
        $user = auth()->user();
        if (!$user || (!$user->canManageBusiness() && !$user->hasPermission($permission))) {
            return response()->json(['success' => false, 'message' => 'হালখাতা মডিউল ব্যবহারের অনুমতি আপনার নেই।'], 403);
        }
        return null;
    }

    public function dashboard()
    {
        if ($resp = $this->checkApiAccess('customers.view')) {
            return $resp;
        }

        return response()->json([
            'success' => true,
            'data' => $this->halakhataService->dashboardData(),
        ]);
    }

    public function events(Request $request)
    {
        if ($resp = $this->checkApiAccess('customers.view')) {
            return $resp;
        }

        return response()->json([
            'success' => true,
            'data' => $this->halakhataService->events(
                $request->input('status'),
                (int) $request->get('per_page', 12)
            ),
        ]);
    }

    public function storeEvent(Request $request)
    {
        if ($resp = $this->checkApiAccess('customers.create')) {
            return $resp;
        }

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'event_date' => 'required|date',
            'target_amount' => 'nullable|numeric|min:0',
            'status' => 'required|in:upcoming,active,completed,cancelled',
            'description' => 'nullable|string|max:2000',
            'attach_all_due' => 'nullable|boolean',
        ]);

        $event = $this->halakhataService->storeEvent($request->user(), $data, $request->boolean('attach_all_due'));

        return response()->json([
            'success' => true,
            'message' => 'নতুন হালখাতা ইভেন্ট সফলভাবে তৈরি হয়েছে।',
            'data' => $event->loadCount('eventCustomers'),
        ], 201);
    }

    public function showEvent(HalakhataEvent $event)
    {
        if ($resp = $this->checkApiAccess('customers.view')) {
            return $resp;
        }

        return response()->json([
            'success' => true,
            'data' => $this->halakhataService->showEvent($event),
        ]);
    }

    public function updateEvent(Request $request, HalakhataEvent $event)
    {
        if ($resp = $this->checkApiAccess('customers.edit')) {
            return $resp;
        }

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'event_date' => 'required|date',
            'target_amount' => 'nullable|numeric|min:0',
            'status' => 'required|in:upcoming,active,completed,cancelled',
            'description' => 'nullable|string|max:2000',
        ]);

        $event = $this->halakhataService->updateEvent($event, $data);

        return response()->json([
            'success' => true,
            'message' => 'ইভেন্টের তথ্য আপডেট করা হয়েছে।',
            'data' => $event,
        ]);
    }

    public function destroyEvent(HalakhataEvent $event)
    {
        if ($resp = $this->checkApiAccess('customers.delete')) {
            return $resp;
        }

        $this->halakhataService->deleteEvent($event);

        return response()->json([
            'success' => true,
            'message' => 'হালখাতা ইভেন্ট মুছে ফেলা হয়েছে।',
        ]);
    }

    public function attachCustomersToEvent(Request $request, HalakhataEvent $event)
    {
        if ($resp = $this->checkApiAccess('customers.edit')) {
            return $resp;
        }

        $request->validate([
            'customer_ids' => 'required|array|min:1',
            'customer_ids.*' => 'exists:customers,id',
        ]);

        $event = $this->halakhataService->attachCustomers($event, $request->customer_ids);

        return response()->json([
            'success' => true,
            'message' => 'নির্বাচিত গ্রাহকদের ইভেন্টে যুক্ত করা হয়েছে।',
            'data' => $event,
        ]);
    }

    public function ledger(Request $request)
    {
        if ($resp = $this->checkApiAccess('customers.view')) {
            return $resp;
        }

        $result = $this->halakhataService->ledger(
            $request->only('search', 'status', 'event_id'),
            (int) $request->get('per_page', 15)
        );

        return response()->json([
            'success' => true,
            'data' => $result['customers'],
            'summary' => $result['summary'],
        ]);
    }

    public function collectPayment(Request $request)
    {
        if ($resp = $this->checkApiAccess('customers.edit')) {
            return $resp;
        }

        $data = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'halakhata_event_id' => 'nullable|exists:halakhata_events,id',
            'amount' => 'required|numeric|min:1',
            'payment_date' => 'required|date',
            'payment_method' => 'required|in:cash,bkash,nagad,rocket,bank,card',
            'transaction_id' => 'nullable|string|max:100',
            'note' => 'nullable|string|max:500',
        ]);

        try {
            $payment = $this->halakhataService->collectPayment($request->user(), $data);
        } catch (\RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => "৳{$payment->amount} পেমেন্ট সফলভাবে রেকর্ড করা হয়েছে।",
            'data' => $payment->load(['customer', 'halakhataEvent']),
            'new_due_balance' => (float) $payment->customer->fresh()->total_due,
        ], 201);
    }

    public function receipt(CustomerPayment $payment)
    {
        if ($resp = $this->checkApiAccess('customers.view')) {
            return $resp;
        }

        return response()->json([
            'success' => true,
            'data' => $payment->load(['customer', 'halakhataEvent', 'user']),
        ]);
    }

    public function importCsv(Request $request)
    {
        if ($resp = $this->checkApiAccess('customers.create')) {
            return $resp;
        }

        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:2048',
            'halakhata_event_id' => 'nullable|exists:halakhata_events,id',
        ]);

        try {
            $imported = $this->halakhataService->importCsv(
                $request->file('csv_file')->getRealPath(),
                $request->filled('halakhata_event_id') ? (int) $request->halakhata_event_id : null
            );
        } catch (\RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => "মোট {$imported} জন গ্রাহকের তথ্য সফলভাবে ইমপোর্ট করা হয়েছে।",
            'imported_count' => $imported,
        ]);
    }

    public function communication(Request $request)
    {
        if ($resp = $this->checkApiAccess('customers.view')) {
            return $resp;
        }

        return response()->json([
            'success' => true,
            'data' => $this->halakhataService->communicationData((int) $request->get('per_page', 15)),
        ]);
    }

    public function sendCommunication(Request $request)
    {
        if ($resp = $this->checkApiAccess('customers.view')) {
            return $resp;
        }

        $data = $request->validate([
            'channel' => 'required|in:sms,email',
            'customer_ids' => 'required|array|min:1',
            'customer_ids.*' => 'exists:customers,id',
            'halakhata_event_id' => 'nullable|exists:halakhata_events,id',
            'template_id' => 'nullable|exists:halakhata_templates,id',
            'subject' => 'nullable|string|max:255',
            'message' => 'required|string|max:5000',
        ]);

        $result = $this->halakhataService->sendCommunication($request->user(), $data);
        $sentCount = $result['sent_count'];
        $failedCount = $result['failed_count'];

        return response()->json([
            'success' => true,
            'message' => "মোট {$sentCount} জন গ্রাহককে বার্তা পাঠানো/লগ করা হয়েছে" . ($failedCount > 0 ? " ({$failedCount}টি ব্যর্থ)" : '') . '।',
            'sent_count' => $sentCount,
            'failed_count' => $failedCount,
        ]);
    }

    public function logCall(Request $request)
    {
        if ($resp = $this->checkApiAccess('customers.view')) {
            return $resp;
        }

        $data = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'halakhata_event_id' => 'nullable|exists:halakhata_events,id',
            'note' => 'nullable|string|max:1000',
            'status' => 'required|in:completed,failed,queued',
        ]);

        $result = $this->halakhataService->logCall($request->user(), $data);

        return response()->json([
            'success' => true,
            'message' => "{$result['customer']->name}-এর কল লগ সংরক্ষণ করা হয়েছে।",
            'data' => $result['log'],
        ], 201);
    }

    public function templates()
    {
        if ($resp = $this->checkApiAccess('customers.view')) {
            return $resp;
        }

        return response()->json([
            'success' => true,
            'data' => $this->halakhataService->templates(),
        ]);
    }

    public function storeTemplate(Request $request)
    {
        if ($resp = $this->checkApiAccess('customers.create')) {
            return $resp;
        }

        $data = $request->validate([
            'type' => 'required|in:sms,email',
            'title' => 'required|string|max:255',
            'subject' => 'nullable|string|max:255',
            'body' => 'required|string|max:5000',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'নতুন টেমপ্লেট সফলভাবে সংরক্ষিত হয়েছে।',
            'data' => $this->halakhataService->storeTemplate($data),
        ], 201);
    }

    public function updateTemplate(Request $request, HalakhataTemplate $template)
    {
        if ($resp = $this->checkApiAccess('customers.edit')) {
            return $resp;
        }

        $data = $request->validate([
            'type' => 'required|in:sms,email',
            'title' => 'required|string|max:255',
            'subject' => 'nullable|string|max:255',
            'body' => 'required|string|max:5000',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'টেমপ্লেট আপডেট করা হয়েছে।',
            'data' => $this->halakhataService->updateTemplate($template, $data),
        ]);
    }

    public function destroyTemplate(HalakhataTemplate $template)
    {
        if ($resp = $this->checkApiAccess('customers.delete')) {
            return $resp;
        }

        $this->halakhataService->deleteTemplate($template);

        return response()->json([
            'success' => true,
            'message' => 'টেমপ্লেট মুছে ফেলা হয়েছে।',
        ]);
    }

    public function reports(Request $request)
    {
        if ($resp = $this->checkApiAccess('customers.view')) {
            return $resp;
        }

        $result = $this->halakhataService->reports(
            $request->only('event_id', 'from_date', 'to_date', 'payment_method'),
            (int) $request->get('per_page', 20)
        );

        return response()->json([
            'success' => true,
            'data' => $result['payments'],
            'total_collected' => $result['total_collected'],
            'total_remaining_due' => $result['total_remaining_due'],
        ]);
    }

    public function exportCsv(Request $request)
    {
        if ($resp = $this->checkApiAccess('customers.view')) {
            return $resp;
        }

        return $this->halakhataService->exportCsv($request->only('event_id', 'from_date', 'to_date'));
    }
}
