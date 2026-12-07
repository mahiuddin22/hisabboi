<?php

namespace App\Http\Controllers;

use App\Models\Customer;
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

    private function authorizeAccess(string $permission = 'customers.view'): void
    {
        $user = auth()->user();
        if (!$user || (!$user->canManageBusiness() && !$user->hasPermission($permission))) {
            abort(403, 'হালখাতা মডিউল ব্যবহারের অনুমতি আপনার নেই।');
        }
    }

    public function dashboard()
    {
        $this->authorizeAccess('customers.view');

        return view('halakhata.dashboard', $this->halakhataService->dashboardData());
    }

    public function events(Request $request)
    {
        $this->authorizeAccess('customers.view');

        $events = $this->halakhataService->events($request->input('status'), 12, true);
        $dueCustomers = Customer::where('total_due', '>', 0)->orderBy('total_due', 'desc')->get();

        return view('halakhata.events', compact('events', 'dueCustomers'));
    }

    public function storeEvent(Request $request)
    {
        $this->authorizeAccess('customers.create');

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'event_date' => 'required|date',
            'target_amount' => 'nullable|numeric|min:0',
            'status' => 'required|in:upcoming,active,completed,cancelled',
            'description' => 'nullable|string|max:2000',
            'attach_all_due' => 'nullable|boolean',
        ]);

        $this->halakhataService->storeEvent(auth()->user(), $data, $request->boolean('attach_all_due'));

        return redirect()->route('halakhata.events')->with('success', 'নতুন হালখাতা ইভেন্ট সফলভাবে তৈরি হয়েছে।');
    }

    public function showEvent(HalakhataEvent $event)
    {
        $this->authorizeAccess('customers.view');

        $data = $this->halakhataService->showEvent($event);

        return view('halakhata.event-show', [
            'event' => $data['event'],
            'availableCustomers' => $data['available_customers'],
            'totalInitialDue' => $data['total_initial_due'],
            'totalCollected' => $data['total_collected'],
            'collectionRate' => $data['collection_rate'],
        ]);
    }

    public function updateEvent(Request $request, HalakhataEvent $event)
    {
        $this->authorizeAccess('customers.edit');

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'event_date' => 'required|date',
            'target_amount' => 'nullable|numeric|min:0',
            'status' => 'required|in:upcoming,active,completed,cancelled',
            'description' => 'nullable|string|max:2000',
        ]);

        $this->halakhataService->updateEvent($event, $data);

        return back()->with('success', 'ইভেন্টের তথ্য আপডেট করা হয়েছে।');
    }

    public function destroyEvent(HalakhataEvent $event)
    {
        $this->authorizeAccess('customers.delete');
        $this->halakhataService->deleteEvent($event);
        return redirect()->route('halakhata.events')->with('success', 'হালখাতা ইভেন্ট মুছে ফেলা হয়েছে।');
    }

    public function attachCustomersToEvent(Request $request, HalakhataEvent $event)
    {
        $this->authorizeAccess('customers.edit');

        $request->validate([
            'customer_ids' => 'required|array|min:1',
            'customer_ids.*' => 'exists:customers,id',
        ]);

        $this->halakhataService->attachCustomers($event, $request->customer_ids);

        return back()->with('success', 'নির্বাচিত গ্রাহকদের ইভেন্টে যুক্ত করা হয়েছে।');
    }

    public function ledger(Request $request)
    {
        $this->authorizeAccess('customers.view');

        $result = $this->halakhataService->ledger(
            $request->only('search', 'status', 'event_id'),
            15,
            true
        );

        $customers = $result['customers'];
        $summary = $result['summary'];
        $filter = $result['filter'];
        $events = HalakhataEvent::orderBy('event_date', 'desc')->get();

        return view('halakhata.ledger', compact('customers', 'events', 'summary', 'filter'));
    }

    public function collectPayment(Request $request)
    {
        $this->authorizeAccess('customers.edit');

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
            $payment = $this->halakhataService->collectPayment(auth()->user(), $data);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('halakhata.ledger')
            ->with('success', "৳{$payment->amount} পেমেন্ট সফলভাবে রেকর্ড করা হয়েছে।")
            ->with('receipt_payment_id', $payment->id);
    }

    public function receipt(CustomerPayment $payment)
    {
        $this->authorizeAccess('customers.view');
        $payment->load(['customer', 'halakhataEvent', 'user']);
        return view('halakhata.receipt', compact('payment'));
    }

    public function importCsv(Request $request)
    {
        $this->authorizeAccess('customers.create');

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
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "মোট {$imported} জন গ্রাহকের তথ্য সফলভাবে ইমপোর্ট করা হয়েছে।");
    }

    public function communication(Request $request)
    {
        $this->authorizeAccess('customers.view');
        $data = $this->halakhataService->communicationData(15);

        $customers = Customer::orderBy('total_due', 'desc')->get();
        $events = HalakhataEvent::orderBy('event_date', 'desc')->get();
        $templates = $data['templates'];
        $logs = $data['logs'];

        return view('halakhata.communication', compact('customers', 'events', 'templates', 'logs'));
    }

    public function sendCommunication(Request $request)
    {
        $this->authorizeAccess('customers.view');

        $data = $request->validate([
            'channel' => 'required|in:sms,email',
            'customer_ids' => 'required|array|min:1',
            'customer_ids.*' => 'exists:customers,id',
            'halakhata_event_id' => 'nullable|exists:halakhata_events,id',
            'template_id' => 'nullable|exists:halakhata_templates,id',
            'subject' => 'nullable|string|max:255',
            'message' => 'required|string|max:5000',
        ]);

        $result = $this->halakhataService->sendCommunication(auth()->user(), $data);
        $sentCount = $result['sent_count'];
        $failedCount = $result['failed_count'];

        return back()->with('success', "মোট {$sentCount} জন গ্রাহককে বার্তা পাঠানো/লগ করা হয়েছে" . ($failedCount > 0 ? " ({$failedCount}টি ব্যর্থ)" : '') . '।');
    }

    public function logCall(Request $request)
    {
        $this->authorizeAccess('customers.view');

        $data = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'halakhata_event_id' => 'nullable|exists:halakhata_events,id',
            'note' => 'nullable|string|max:1000',
            'status' => 'required|in:completed,failed,queued',
        ]);

        $result = $this->halakhataService->logCall(auth()->user(), $data);

        return back()->with('success', "{$result['customer']->name}-এর কল লগ সংরক্ষণ করা হয়েছে।");
    }

    public function templates()
    {
        $this->authorizeAccess('customers.view');
        $templates = $this->halakhataService->templates();

        return view('halakhata.templates', compact('templates'));
    }

    public function storeTemplate(Request $request)
    {
        $this->authorizeAccess('customers.create');

        $data = $request->validate([
            'type' => 'required|in:sms,email',
            'title' => 'required|string|max:255',
            'subject' => 'nullable|string|max:255',
            'body' => 'required|string|max:5000',
        ]);

        $this->halakhataService->storeTemplate($data);
        return back()->with('success', 'নতুন টেমপ্লেট সফলভাবে সংরক্ষিত হয়েছে।');
    }

    public function updateTemplate(Request $request, HalakhataTemplate $template)
    {
        $this->authorizeAccess('customers.edit');

        $data = $request->validate([
            'type' => 'required|in:sms,email',
            'title' => 'required|string|max:255',
            'subject' => 'nullable|string|max:255',
            'body' => 'required|string|max:5000',
        ]);

        $this->halakhataService->updateTemplate($template, $data);
        return back()->with('success', 'টেমপ্লেট আপডেট করা হয়েছে।');
    }

    public function destroyTemplate(HalakhataTemplate $template)
    {
        $this->authorizeAccess('customers.delete');
        $this->halakhataService->deleteTemplate($template);
        return back()->with('success', 'টেমপ্লেট মুছে ফেলা হয়েছে।');
    }

    public function reports(Request $request)
    {
        $this->authorizeAccess('customers.view');

        $result = $this->halakhataService->reports(
            $request->only('event_id', 'from_date', 'to_date', 'payment_method'),
            20,
            true
        );

        $payments = $result['payments'];
        $totalCollected = $result['total_collected'];
        $totalRemainingDue = $result['total_remaining_due'];
        $events = HalakhataEvent::orderBy('event_date', 'desc')->get();

        return view('halakhata.reports', compact('payments', 'totalCollected', 'totalRemainingDue', 'events'));
    }

    public function exportCsv(Request $request)
    {
        $this->authorizeAccess('customers.view');

        return $this->halakhataService->exportCsv($request->only('event_id', 'from_date', 'to_date'));
    }
}
