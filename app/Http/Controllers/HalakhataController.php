<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\HalakhataCommLog;
use App\Models\HalakhataEvent;
use App\Models\HalakhataEventCustomer;
use App\Models\HalakhataTemplate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class HalakhataController extends Controller
{
    private function authorizeAccess(string $permission = 'customers.view'): void
    {
        $user = auth()->user();
        if (!$user || (!$user->canManageBusiness() && !$user->hasPermission($permission))) {
            abort(403, 'হালখাতা মডিউল ব্যবহারের অনুমতি আপনার নেই।');
        }
    }

    private function ensureDefaultTemplates(): void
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
        $this->authorizeAccess('customers.view');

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

        // গত ১৪ দিনের আদায়ের গ্রাফ ডেটা
        $days = collect();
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

        return view('halakhata.dashboard', compact(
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
        ));
    }

    public function events(Request $request)
    {
        $this->authorizeAccess('customers.view');

        $query = HalakhataEvent::withCount('eventCustomers')
            ->withSum('eventCustomers as total_initial_due', 'initial_due')
            ->withSum('payments as total_collected', 'amount');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $events = $query->orderBy('event_date', 'desc')->paginate(12)->withQueryString();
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

        DB::transaction(function () use ($data, $request) {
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
        });

        return redirect()->route('halakhata.events')->with('success', 'নতুন হালখাতা ইভেন্ট সফলভাবে তৈরি হয়েছে।');
    }

    public function showEvent(HalakhataEvent $event)
    {
        $this->authorizeAccess('customers.view');

        $event->load(['eventCustomers.customer', 'payments.customer']);
        $availableCustomers = Customer::where('total_due', '>', 0)
            ->whereNotIn('id', $event->eventCustomers->pluck('customer_id'))
            ->orderBy('total_due', 'desc')
            ->get();

        $totalInitialDue = (float) $event->eventCustomers->sum('initial_due');
        $totalCollected = (float) $event->payments->sum('amount');
        $collectionRate = $totalInitialDue > 0 ? round(($totalCollected / $totalInitialDue) * 100, 1) : 0;

        return view('halakhata.event-show', compact(
            'event',
            'availableCustomers',
            'totalInitialDue',
            'totalCollected',
            'collectionRate'
        ));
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

        $event->update([
            'name' => $data['name'],
            'event_date' => $data['event_date'],
            'target_amount' => $data['target_amount'] ?? 0,
            'status' => $data['status'],
            'description' => $data['description'] ?? null,
        ]);

        return back()->with('success', 'ইভেন্টের তথ্য আপডেট করা হয়েছে।');
    }

    public function destroyEvent(HalakhataEvent $event)
    {
        $this->authorizeAccess('customers.delete');
        $event->delete();
        return redirect()->route('halakhata.events')->with('success', 'হালখাতা ইভেন্ট মুছে ফেলা হয়েছে।');
    }

    public function attachCustomersToEvent(Request $request, HalakhataEvent $event)
    {
        $this->authorizeAccess('customers.edit');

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

        return back()->with('success', 'নির্বাচিত গ্রাহকদের ইভেন্টে যুক্ত করা হয়েছে।');
    }

    public function ledger(Request $request)
    {
        $this->authorizeAccess('customers.view');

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
            $query->whereHas('payments', fn ($q) => $q->where('halakhata_event_id', $eventId))
                ->orWhereIn('id', HalakhataEventCustomer::where('halakhata_event_id', $eventId)->pluck('customer_id'));
        }

        $customers = $query->orderBy('total_due', 'desc')->paginate(15)->withQueryString();
        $events = HalakhataEvent::orderBy('event_date', 'desc')->get();
        $summary = [
            'total_due' => (float) Customer::sum('total_due'),
            'total_collected' => (float) CustomerPayment::sum('amount'),
            'due_count' => Customer::where('total_due', '>', 0)->count(),
            'paid_count' => Customer::where('total_due', '<=', 0)->count(),
        ];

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

        $customer = Customer::findOrFail($data['customer_id']);

        if ($customer->total_due > 0 && (float) $data['amount'] > (float) $customer->total_due) {
            return back()->with('error', 'পরিশোধের পরিমাণ মোট বাকির চেয়ে বেশি হতে পারবে না (সর্বোচ্চ: ৳' . number_format($customer->total_due, 2) . ')।');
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

        $path = $request->file('csv_file')->getRealPath();
        $rows = array_map('str_getcsv', file($path));
        if (count($rows) < 2) {
            return back()->with('error', 'CSV ফাইলে কোনো ডেটা পাওয়া যায়নি।');
        }

        // প্রথম রো হেডার বাদ দিন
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

        return back()->with('success', "মোট {$imported} জন গ্রাহকের তথ্য সফলভাবে ইমপোর্ট করা হয়েছে।");
    }

    public function communication(Request $request)
    {
        $this->authorizeAccess('customers.view');
        $this->ensureDefaultTemplates();

        $customers = Customer::orderBy('total_due', 'desc')->get();
        $events = HalakhataEvent::orderBy('event_date', 'desc')->get();
        $templates = HalakhataTemplate::orderBy('type')->orderBy('id')->get();
        $logs = HalakhataCommLog::with(['customer', 'event', 'template', 'user'])
            ->latest()
            ->paginate(15);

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

        $customer = Customer::findOrFail($data['customer_id']);

        HalakhataCommLog::create([
            'halakhata_event_id' => $data['halakhata_event_id'] ?? null,
            'customer_id' => $customer->id,
            'user_id' => auth()->id(),
            'channel' => 'call',
            'recipient' => $customer->phone,
            'message' => $data['note'] ?? 'ফোনে যোগাযোগ করা হয়েছে',
            'status' => $data['status'],
            'sent_at' => now(),
        ]);

        return back()->with('success', "{$customer->name}-এর কল লগ সংরক্ষণ করা হয়েছে।");
    }

    public function templates()
    {
        $this->authorizeAccess('customers.view');
        $this->ensureDefaultTemplates();

        $templates = HalakhataTemplate::orderBy('type')->latest()->get();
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

        HalakhataTemplate::create($data);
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

        $template->update($data);
        return back()->with('success', 'টেমপ্লেট আপডেট করা হয়েছে।');
    }

    public function destroyTemplate(HalakhataTemplate $template)
    {
        $this->authorizeAccess('customers.delete');
        $template->delete();
        return back()->with('success', 'টেমপ্লেট মুছে ফেলা হয়েছে।');
    }

    public function reports(Request $request)
    {
        $this->authorizeAccess('customers.view');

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

        $payments = $query->orderBy('payment_date', 'desc')->orderBy('id', 'desc')->paginate(20)->withQueryString();
        $totalCollected = (float) (clone $query)->sum('amount');
        $totalRemainingDue = (float) Customer::sum('total_due');
        $events = HalakhataEvent::orderBy('event_date', 'desc')->get();

        return view('halakhata.reports', compact('payments', 'totalCollected', 'totalRemainingDue', 'events'));
    }

    public function exportCsv(Request $request)
    {
        $this->authorizeAccess('customers.view');

        $query = CustomerPayment::with(['customer', 'halakhataEvent']);
        if ($request->filled('event_id')) {
            $query->where('halakhata_event_id', $request->event_id);
        }
        if ($request->filled('from_date')) {
            $query->whereDate('payment_date', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $query->whereDate('payment_date', '<=', $request->to_date);
        }

        $payments = $query->orderBy('payment_date', 'desc')->get();
        $filename = 'halakhata_report_' . now()->format('Ymd_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($payments) {
            $file = fopen('php://output', 'w');
            // UTF-8 BOM for Excel Bangla support
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($file, ['তারিখ', 'গ্রাহকের নাম', 'ফোন', 'ইভেন্ট', 'মাধ্যম', 'পরিমাণ (টাকা)', 'নোট']);
            foreach ($payments as $p) {
                fputcsv($file, [
                    $p->payment_date?->format('Y-m-d'),
                    $p->customer?->name ?? 'N/A',
                    $p->customer?->phone ?? '',
                    $p->halakhataEvent?->name ?? 'সাধারণ আদায়',
                    strtoupper($p->payment_method),
                    $p->amount,
                    $p->note ?? '',
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
