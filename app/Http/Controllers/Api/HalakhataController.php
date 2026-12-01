<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\HalakhataController as WebHalakhataController;
use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\HalakhataCommLog;
use App\Models\HalakhataEvent;
use App\Models\HalakhataEventCustomer;
use App\Models\HalakhataTemplate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class HalakhataController extends WebHalakhataController
{
    private function checkApiAccess(string $permission = 'customers.view')
    {
        $user = auth()->user();
        if (!$user || (!$user->canManageBusiness() && !$user->hasPermission($permission))) {
            return response()->json(['success' => false, 'message' => 'হালখাতা মডিউল ব্যবহারের অনুমতি আপনার নেই।'], 403);
        }
        return null;
    }

    private function seedDefaultTemplatesIfNeeded(): void
    {
        if (HalakhataTemplate::count() > 0) {
            return;
        }

        $defaults = [
            [
                'type' => 'sms',
                'title' => 'হালখাতা আমন্ত্রণ',
                'subject' => null,
                'body' => 'প্রিয় {নাম}, {দোকান}-এর পক্ষ থেকে "{ইভেন্ট}" ({তারিখ}) উপলক্ষে আপনাকে আন্তরিক আমন্ত্রণ! আপনার বর্তমান বাকি {বাকি} টাকা। শুভ হালখাতা!',
                'is_default' => true,
            ],
            [
                'type' => 'sms',
                'title' => 'বাকি পরিশোধ রিমাইন্ডার',
                'subject' => null,
                'body' => 'সম্মানিত {নাম}, {দোকান}-এ আপনার মোট বাকি {বাকি} টাকা। অনুগ্রহ করে সুবিধামতো পরিশোধ করার অনুরোধ রইলো। ধন্যবাদ।',
                'is_default' => true,
            ],
            [
                'type' => 'sms',
                'title' => 'পেমেন্ট রসিদ ও ধন্যবাদ',
                'subject' => null,
                'body' => 'ধন্যবাদ {নাম}! {তারিখ} তারিখে {পরিশোধ} টাকা জমা হয়েছে। আপনার বর্তমান বাকি {বাকি} টাকা। - {দোকান}',
                'is_default' => true,
            ],
            [
                'type' => 'email',
                'title' => 'হালখাতা আমন্ত্রণপত্র (ইমেইল)',
                'subject' => '{দোকান} - শুভ হালখাতা ও বাকি হিসাব হালনাগাদ',
                'body' => "প্রিয় {নাম},\n\nআসসালামু আলাইকুম। নতুন বছরের শুভেচ্ছা! আমাদের \"{ইভেন্ট}\" অনুষ্ঠান আগামী {তারিখ} তারিখে অনুষ্ঠিত হতে যাচ্ছে।\n\nআপনার বর্তমান বকেয়া হিসাব: {বাকি} টাকা।\nঅনুষ্ঠানে আপনার উপস্থিতি ও হিসাব নিষ্পত্তির জন্য আন্তরিক আমন্ত্রণ রইলো।\n\nশুভেচ্ছান্তে,\n{দোকান}",
                'is_default' => true,
            ],
        ];

        foreach ($defaults as $tpl) {
            HalakhataTemplate::create($tpl);
        }
    }

    public function dashboard()
    {
        if ($resp = $this->checkApiAccess('customers.view')) {
            return $resp;
        }

        $totalDue = (float) Customer::sum('total_due');
        $totalCollected = (float) CustomerPayment::whereNotNull('halakhata_event_id')->sum('amount');
        $allTimeCollected = (float) CustomerPayment::sum('amount');
        $denominator = $totalDue + $totalCollected;
        $collectionRate = $denominator > 0 ? round(($totalCollected / $denominator) * 100, 1) : 0;

        $activeEventsCount = HalakhataEvent::whereIn('status', ['active', 'upcoming'])->count();
        $dueCustomersCount = Customer::where('total_due', '>', 0)->count();

        $events = HalakhataEvent::withCount('eventCustomers')
            ->withSum('payments as collected_sum', 'amount')
            ->orderByRaw("FIELD(status, 'active', 'upcoming', 'completed', 'cancelled')")
            ->orderBy('event_date', 'desc')
            ->take(6)
            ->get();

        $topDueCustomers = Customer::where('total_due', '>', 0)
            ->orderBy('total_due', 'desc')
            ->take(10)
            ->get();

        $recentPayments = CustomerPayment::with(['customer', 'halakhataEvent', 'user'])
            ->latest('payment_date')
            ->latest('id')
            ->take(10)
            ->get();

        $chartLabels = [];
        $chartValues = [];
        for ($i = 13; $i >= 0; $i--) {
            $date = now()->subDays($i)->toDateString();
            $chartLabels[] = now()->subDays($i)->format('d M');
            $chartValues[] = (float) CustomerPayment::whereDate('payment_date', $date)->sum('amount');
        }

        $commStats = [
            'sms' => HalakhataCommLog::where('channel', 'sms')->count(),
            'email' => HalakhataCommLog::where('channel', 'email')->count(),
            'call' => HalakhataCommLog::where('channel', 'call')->count(),
        ];

        return response()->json([
            'success' => true,
            'data' => compact(
                'totalDue',
                'totalCollected',
                'allTimeCollected',
                'collectionRate',
                'activeEventsCount',
                'dueCustomersCount',
                'events',
                'topDueCustomers',
                'recentPayments',
                'chartLabels',
                'chartValues',
                'commStats'
            ),
        ]);
    }

    public function events(Request $request)
    {
        if ($resp = $this->checkApiAccess('customers.view')) {
            return $resp;
        }

        $query = HalakhataEvent::withCount('eventCustomers')
            ->withSum('eventCustomers as total_initial_due', 'initial_due')
            ->withSum('payments as total_collected', 'amount');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $events = $query->orderBy('event_date', 'desc')->paginate($request->get('per_page', 12));

        return response()->json([
            'success' => true,
            'data' => $events,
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

        $event = DB::transaction(function () use ($data, $request) {
            $event = HalakhataEvent::create([
                'user_id' => auth()->id(),
                'name' => $data['name'],
                'event_date' => $data['event_date'],
                'target_amount' => $data['target_amount'] ?? 0,
                'status' => $data['status'],
                'description' => $data['description'] ?? null,
            ]);

            if ($request->boolean('attach_all_due')) {
                $dueCustomers = Customer::where('total_due', '>', 0)->get();
                foreach ($dueCustomers as $customer) {
                    HalakhataEventCustomer::create([
                        'halakhata_event_id' => $event->id,
                        'customer_id' => $customer->id,
                        'initial_due' => $customer->total_due,
                        'paid_amount' => 0,
                        'invitation_status' => 'pending',
                    ]);
                }
            }

            return $event;
        });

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

        $event->load(['eventCustomers.customer', 'payments.customer']);
        $availableCustomers = Customer::where('total_due', '>', 0)
            ->whereNotIn('id', $event->eventCustomers->pluck('customer_id'))
            ->orderBy('total_due', 'desc')
            ->get();

        $totalInitialDue = (float) $event->eventCustomers->sum('initial_due');
        $totalCollected = (float) $event->payments->sum('amount');
        $collectionRate = $totalInitialDue > 0 ? round(($totalCollected / $totalInitialDue) * 100, 1) : 0;

        return response()->json([
            'success' => true,
            'data' => [
                'event' => $event,
                'available_customers' => $availableCustomers,
                'total_initial_due' => $totalInitialDue,
                'total_collected' => $totalCollected,
                'collection_rate' => $collectionRate,
            ],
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

        $event->update([
            'name' => $data['name'],
            'event_date' => $data['event_date'],
            'target_amount' => $data['target_amount'] ?? 0,
            'status' => $data['status'],
            'description' => $data['description'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'ইভেন্টের তথ্য আপডেট করা হয়েছে।',
            'data' => $event->fresh(),
        ]);
    }

    public function destroyEvent(HalakhataEvent $event)
    {
        if ($resp = $this->checkApiAccess('customers.delete')) {
            return $resp;
        }

        $event->delete();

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

        $customers = Customer::whereIn('id', $request->customer_ids)->get();
        foreach ($customers as $customer) {
            HalakhataEventCustomer::firstOrCreate(
                [
                    'halakhata_event_id' => $event->id,
                    'customer_id' => $customer->id,
                ],
                [
                    'initial_due' => $customer->total_due,
                    'paid_amount' => 0,
                    'invitation_status' => 'pending',
                ]
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'নির্বাচিত গ্রাহকদের ইভেন্টে যুক্ত করা হয়েছে।',
            'data' => $event->fresh()->load('eventCustomers.customer'),
        ]);
    }

    public function ledger(Request $request)
    {
        if ($resp = $this->checkApiAccess('customers.view')) {
            return $resp;
        }

        $query = Customer::withSum('payments as total_paid_sum', 'amount')
            ->with(['payments' => fn ($q) => $q->latest('payment_date')->latest('id')->take(3)]);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $filter = $request->get('status', 'all');
        if ($filter === 'due') {
            $query->where('total_due', '>', 0);
        } elseif ($filter === 'paid') {
            $query->where('total_due', '<=', 0);
        } elseif ($filter === 'partial') {
            $query->where('total_due', '>', 0)->has('payments');
        }

        if ($request->filled('event_id')) {
            $eventId = (int) $request->event_id;
            $query->where(function ($q) use ($eventId) {
                $q->whereHas('payments', fn ($pq) => $pq->where('halakhata_event_id', $eventId))
                    ->orWhereIn('id', HalakhataEventCustomer::where('halakhata_event_id', $eventId)->pluck('customer_id'));
            });
        }

        $customers = $query->orderBy('total_due', 'desc')->paginate($request->get('per_page', 15));
        $summary = [
            'total_due' => (float) Customer::sum('total_due'),
            'total_collected' => (float) CustomerPayment::sum('amount'),
            'due_count' => Customer::where('total_due', '>', 0)->count(),
            'paid_count' => Customer::where('total_due', '<=', 0)->count(),
        ];

        return response()->json([
            'success' => true,
            'data' => $customers,
            'summary' => $summary,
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

        $customer = Customer::findOrFail($data['customer_id']);

        if ($customer->total_due > 0 && (float) $data['amount'] > (float) $customer->total_due) {
            return response()->json([
                'success' => false,
                'message' => 'পরিশোধের পরিমাণ মোট বাকির চেয়ে বেশি হতে পারবে না (সর্বোচ্চ: ৳' . number_format($customer->total_due, 2) . ')।',
            ], 422);
        }

        $payment = DB::transaction(function () use ($data, $customer) {
            $payment = CustomerPayment::create([
                'customer_id' => $customer->id,
                'user_id' => auth()->id(),
                'halakhata_event_id' => $data['halakhata_event_id'] ?? null,
                'amount' => $data['amount'],
                'payment_date' => $data['payment_date'],
                'payment_method' => $data['payment_method'],
                'transaction_id' => $data['transaction_id'] ?? null,
                'note' => $data['note'] ?? 'হালখাতা বাকি আদায়',
            ]);

            $newDue = max(0, (float) $customer->total_due - (float) $data['amount']);
            $customer->update(['total_due' => $newDue]);

            if (!empty($data['halakhata_event_id'])) {
                $ec = HalakhataEventCustomer::firstOrCreate(
                    [
                        'halakhata_event_id' => $data['halakhata_event_id'],
                        'customer_id' => $customer->id,
                    ],
                    [
                        'initial_due' => $customer->total_due + (float) $data['amount'],
                        'paid_amount' => 0,
                        'invitation_status' => 'attended',
                    ]
                );
                $ec->paid_amount = (float) $ec->paid_amount + (float) $data['amount'];
                $ec->invitation_status = $newDue <= 0 ? 'settled' : 'attended';
                $ec->save();
            }

            return $payment;
        });

        return response()->json([
            'success' => true,
            'message' => "৳{$payment->amount} পেমেন্ট সফলভাবে রেকর্ড করা হয়েছে।",
            'data' => $payment->load(['customer', 'halakhataEvent']),
            'new_due_balance' => (float) $customer->fresh()->total_due,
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

        $path = $request->file('csv_file')->getRealPath();
        $rows = array_map('str_getcsv', file($path));
        if (count($rows) < 2) {
            return response()->json([
                'success' => false,
                'message' => 'CSV ফাইলে কোনো ডেটা পাওয়া যায়নি।',
            ], 422);
        }

        array_shift($rows);
        $imported = 0;

        DB::transaction(function () use ($rows, $request, &$imported) {
            foreach ($rows as $row) {
                if (count($row) < 2 || empty(trim($row[0]))) {
                    continue;
                }
                $name = trim($row[0]);
                $phone = trim($row[1] ?? '');
                $email = isset($row[2]) && trim($row[2]) !== '' ? trim($row[2]) : null;
                $due = isset($row[3]) ? (float) preg_replace('/[^0-9.]/', '', $row[3]) : 0;
                $address = isset($row[4]) ? trim($row[4]) : null;

                $customer = Customer::where('phone', $phone)->first();
                if ($customer) {
                    if ($due > 0) {
                        $customer->increment('total_due', $due);
                    }
                } else {
                    $customer = Customer::create([
                        'name' => $name,
                        'phone' => $phone ?: 'N/A',
                        'email' => $email,
                        'address' => $address,
                        'total_due' => $due,
                    ]);
                }

                if ($request->filled('halakhata_event_id')) {
                    HalakhataEventCustomer::firstOrCreate(
                        [
                            'halakhata_event_id' => $request->halakhata_event_id,
                            'customer_id' => $customer->id,
                        ],
                        [
                            'initial_due' => $customer->total_due,
                            'paid_amount' => 0,
                            'invitation_status' => 'pending',
                        ]
                    );
                }
                $imported++;
            }
        });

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
        $this->seedDefaultTemplatesIfNeeded();

        $logs = HalakhataCommLog::with(['customer', 'event', 'template', 'user'])
            ->latest()
            ->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => [
                'logs' => $logs,
                'templates' => HalakhataTemplate::orderBy('type')->orderBy('id')->get(),
            ],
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

        $event = !empty($data['halakhata_event_id']) ? HalakhataEvent::find($data['halakhata_event_id']) : null;
        $shopName = auth()->user()->business->name ?? config('app.name', 'হিসাববই');
        $customers = Customer::whereIn('id', $data['customer_ids'])->get();

        $sentCount = 0;
        $failedCount = 0;

        foreach ($customers as $customer) {
            $renderedBody = str_replace(
                ['{নাম}', '{বাকি}', '{পরিশোধ}', '{তারিখ}', '{ইভেন্ট}', '{দোকান}'],
                [
                    $customer->name,
                    number_format((float) $customer->total_due, 0),
                    '0',
                    $event ? $event->event_date->format('d/m/Y') : now()->format('d/m/Y'),
                    $event ? $event->name : 'হালখাতা',
                    $shopName,
                ],
                $data['message']
            );

            $renderedSubject = $data['subject']
                ? str_replace(['{নাম}', '{দোকান}', '{ইভেন্ট}'], [$customer->name, $shopName, $event->name ?? 'হালখাতা'], $data['subject'])
                : null;

            $recipient = $data['channel'] === 'email' ? $customer->email : $customer->phone;

            if (empty($recipient) || $recipient === 'N/A') {
                HalakhataCommLog::create([
                    'halakhata_event_id' => $event?->id,
                    'customer_id' => $customer->id,
                    'user_id' => auth()->id(),
                    'template_id' => $data['template_id'] ?? null,
                    'channel' => $data['channel'],
                    'recipient' => $recipient,
                    'subject' => $renderedSubject,
                    'message' => $renderedBody,
                    'status' => 'failed',
                    'meta' => ['reason' => 'গ্রাহকের বৈধ ফোন/ইমেইল পাওয়া যায়নি'],
                    'sent_at' => now(),
                ]);
                $failedCount++;
                continue;
            }

            $status = 'sent';
            $meta = ['provider' => $data['channel'] === 'sms' ? 'gateway_log' : 'smtp'];

            if ($data['channel'] === 'email') {
                try {
                    Mail::raw($renderedBody, function ($mail) use ($recipient, $renderedSubject) {
                        $mail->to($recipient)->subject($renderedSubject ?: 'হালখাতা বার্তা');
                    });
                    $status = 'delivered';
                } catch (\Throwable $e) {
                    $status = 'queued';
                    $meta['note'] = 'SMTP কনফিগার না থাকায় লগে সংরক্ষিত';
                }
            }

            HalakhataCommLog::create([
                'halakhata_event_id' => $event?->id,
                'customer_id' => $customer->id,
                'user_id' => auth()->id(),
                'template_id' => $data['template_id'] ?? null,
                'channel' => $data['channel'],
                'recipient' => $recipient,
                'subject' => $renderedSubject,
                'message' => $renderedBody,
                'status' => $status,
                'meta' => $meta,
                'sent_at' => now(),
            ]);

            if ($event) {
                HalakhataEventCustomer::where('halakhata_event_id', $event->id)
                    ->where('customer_id', $customer->id)
                    ->where('invitation_status', 'pending')
                    ->update(['invitation_status' => 'invited']);
            }

            $sentCount++;
        }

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

        $customer = Customer::findOrFail($data['customer_id']);

        $log = HalakhataCommLog::create([
            'halakhata_event_id' => $data['halakhata_event_id'] ?? null,
            'customer_id' => $customer->id,
            'user_id' => auth()->id(),
            'channel' => 'call',
            'recipient' => $customer->phone,
            'message' => $data['note'] ?? 'ফোনে যোগাযোগ করা হয়েছে',
            'status' => $data['status'],
            'sent_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => "{$customer->name}-এর কল লগ সংরক্ষণ করা হয়েছে।",
            'data' => $log,
        ], 201);
    }

    public function templates()
    {
        if ($resp = $this->checkApiAccess('customers.view')) {
            return $resp;
        }
        $this->seedDefaultTemplatesIfNeeded();

        return response()->json([
            'success' => true,
            'data' => HalakhataTemplate::orderBy('type')->latest()->get(),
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

        $template = HalakhataTemplate::create($data);

        return response()->json([
            'success' => true,
            'message' => 'নতুন টেমপ্লেট সফলভাবে সংরক্ষিত হয়েছে।',
            'data' => $template,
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

        $template->update($data);

        return response()->json([
            'success' => true,
            'message' => 'টেমপ্লেট আপডেট করা হয়েছে।',
            'data' => $template->fresh(),
        ]);
    }

    public function destroyTemplate(HalakhataTemplate $template)
    {
        if ($resp = $this->checkApiAccess('customers.delete')) {
            return $resp;
        }

        $template->delete();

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

        $query = CustomerPayment::with(['customer', 'halakhataEvent', 'user']);

        if ($request->filled('event_id')) {
            $query->where('halakhata_event_id', $request->event_id);
        }
        if ($request->filled('from_date')) {
            $query->whereDate('payment_date', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $query->whereDate('payment_date', '<=', $request->to_date);
        }
        if ($request->filled('payment_method')) {
            $query->where('payment_method', $request->payment_method);
        }

        $totalCollected = (float) (clone $query)->sum('amount');
        $payments = $query->orderBy('payment_date', 'desc')->orderBy('id', 'desc')->paginate($request->get('per_page', 20));
        $totalRemainingDue = (float) Customer::sum('total_due');

        return response()->json([
            'success' => true,
            'data' => $payments,
            'total_collected' => $totalCollected,
            'total_remaining_due' => $totalRemainingDue,
        ]);
    }

    public function exportCsv(Request $request)
    {
        if ($resp = $this->checkApiAccess('customers.view')) {
            return $resp;
        }

        return parent::exportCsv($request);
    }
}
