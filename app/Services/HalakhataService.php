<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\HalakhataCommLog;
use App\Models\HalakhataEvent;
use App\Models\HalakhataEventCustomer;
use App\Models\HalakhataTemplate;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HalakhataService
{
    public function ensureDefaultTemplates(): void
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

    public function dashboardData(): array
    {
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

        return compact(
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
        );
    }

    public function events(?string $status = null, int $perPage = 12, bool $withQueryString = false)
    {
        $query = HalakhataEvent::withCount('eventCustomers')
            ->withSum('eventCustomers as total_initial_due', 'initial_due')
            ->withSum('payments as total_collected', 'amount');

        if (!empty($status)) {
            $query->where('status', $status);
        }

        $events = $query->orderBy('event_date', 'desc')->paginate($perPage);
        if ($withQueryString) {
            $events->withQueryString();
        }

        return $events;
    }

    public function storeEvent(User $user, array $data, bool $attachAllDue = false): HalakhataEvent
    {
        return DB::transaction(function () use ($user, $data, $attachAllDue) {
            $event = HalakhataEvent::create([
                'user_id' => $user->id,
                'name' => $data['name'],
                'event_date' => $data['event_date'],
                'target_amount' => $data['target_amount'] ?? 0,
                'status' => $data['status'],
                'description' => $data['description'] ?? null,
            ]);

            if ($attachAllDue) {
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
    }

    public function showEvent(HalakhataEvent $event): array
    {
        $event->load(['eventCustomers.customer', 'payments.customer']);

        $availableCustomers = Customer::where('total_due', '>', 0)
            ->whereNotIn('id', $event->eventCustomers->pluck('customer_id'))
            ->orderBy('total_due', 'desc')
            ->get();

        $totalInitialDue = (float) $event->eventCustomers->sum('initial_due');
        $totalCollected = (float) $event->payments->sum('amount');
        $collectionRate = $totalInitialDue > 0 ? round(($totalCollected / $totalInitialDue) * 100, 1) : 0;

        return [
            'event' => $event,
            'available_customers' => $availableCustomers,
            'total_initial_due' => $totalInitialDue,
            'total_collected' => $totalCollected,
            'collection_rate' => $collectionRate,
        ];
    }

    public function updateEvent(HalakhataEvent $event, array $data): HalakhataEvent
    {
        $event->update([
            'name' => $data['name'],
            'event_date' => $data['event_date'],
            'target_amount' => $data['target_amount'] ?? 0,
            'status' => $data['status'],
            'description' => $data['description'] ?? null,
        ]);

        return $event->fresh();
    }

    public function deleteEvent(HalakhataEvent $event): void
    {
        $event->delete();
    }

    public function attachCustomers(HalakhataEvent $event, array $customerIds): HalakhataEvent
    {
        $customers = Customer::whereIn('id', $customerIds)->get();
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

        return $event->fresh()->load('eventCustomers.customer');
    }

    public function ledger(array $filters = [], int $perPage = 15, bool $withQueryString = false): array
    {
        $query = Customer::withSum('payments as total_paid_sum', 'amount')
            ->with(['payments' => fn ($q) => $q->latest('payment_date')->latest('id')->take(3)]);

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $filter = $filters['status'] ?? 'all';
        if ($filter === 'due') {
            $query->where('total_due', '>', 0);
        } elseif ($filter === 'paid') {
            $query->where('total_due', '<=', 0);
        } elseif ($filter === 'partial') {
            $query->where('total_due', '>', 0)->has('payments');
        }

        if (!empty($filters['event_id'])) {
            $eventId = (int) $filters['event_id'];
            $query->where(function ($q) use ($eventId) {
                $q->whereHas('payments', fn ($pq) => $pq->where('halakhata_event_id', $eventId))
                    ->orWhereIn('id', HalakhataEventCustomer::where('halakhata_event_id', $eventId)->pluck('customer_id'));
            });
        }

        $customers = $query->orderBy('total_due', 'desc')->paginate($perPage);
        if ($withQueryString) {
            $customers->withQueryString();
        }

        $summary = [
            'total_due' => (float) Customer::sum('total_due'),
            'total_collected' => (float) CustomerPayment::sum('amount'),
            'due_count' => Customer::where('total_due', '>', 0)->count(),
            'paid_count' => Customer::where('total_due', '<=', 0)->count(),
        ];

        return [
            'customers' => $customers,
            'summary' => $summary,
            'filter' => $filter,
        ];
    }

    public function collectPayment(User $user, array $data): CustomerPayment
    {
        $customer = Customer::findOrFail($data['customer_id']);

        if ($customer->total_due > 0 && (float) $data['amount'] > (float) $customer->total_due) {
            throw new \RuntimeException(
                'পরিশোধের পরিমাণ মোট বাকির চেয়ে বেশি হতে পারবে না (সর্বোচ্চ: ৳' . number_format($customer->total_due, 2) . ')।'
            );
        }

        return DB::transaction(function () use ($user, $data, $customer) {
            $payment = CustomerPayment::create([
                'customer_id' => $customer->id,
                'user_id' => $user->id,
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
    }

    public function importCsv(string $filePath, ?int $eventId = null): int
    {
        $rows = array_map('str_getcsv', file($filePath));
        if (count($rows) < 2) {
            throw new \RuntimeException('CSV ফাইলে কোনো ডেটা পাওয়া যায়নি।');
        }

        array_shift($rows);
        $imported = 0;

        DB::transaction(function () use ($rows, $eventId, &$imported) {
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

                if ($eventId) {
                    HalakhataEventCustomer::firstOrCreate(
                        [
                            'halakhata_event_id' => $eventId,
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

        return $imported;
    }

    public function communicationData(int $perPage = 15): array
    {
        $this->ensureDefaultTemplates();

        return [
            'logs' => HalakhataCommLog::with(['customer', 'event', 'template', 'user'])
                ->latest()
                ->paginate($perPage),
            'templates' => HalakhataTemplate::orderBy('type')->orderBy('id')->get(),
        ];
    }

    public function sendCommunication(User $user, array $data): array
    {
        $event = !empty($data['halakhata_event_id']) ? HalakhataEvent::find($data['halakhata_event_id']) : null;
        $shopName = $user->business->name ?? config('app.name', 'হিসাববই');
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

            $renderedSubject = !empty($data['subject'])
                ? str_replace(['{নাম}', '{দোকান}', '{ইভেন্ট}'], [$customer->name, $shopName, $event->name ?? 'হালখাতা'], $data['subject'])
                : null;

            $recipient = $data['channel'] === 'email' ? $customer->email : $customer->phone;

            if (empty($recipient) || $recipient === 'N/A') {
                HalakhataCommLog::create([
                    'halakhata_event_id' => $event?->id,
                    'customer_id' => $customer->id,
                    'user_id' => $user->id,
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
                'user_id' => $user->id,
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

        return [
            'sent_count' => $sentCount,
            'failed_count' => $failedCount,
        ];
    }

    public function logCall(User $user, array $data): array
    {
        $customer = Customer::findOrFail($data['customer_id']);

        $log = HalakhataCommLog::create([
            'halakhata_event_id' => $data['halakhata_event_id'] ?? null,
            'customer_id' => $customer->id,
            'user_id' => $user->id,
            'channel' => 'call',
            'recipient' => $customer->phone,
            'message' => $data['note'] ?? 'ফোনে যোগাযোগ করা হয়েছে',
            'status' => $data['status'],
            'sent_at' => now(),
        ]);

        return [
            'customer' => $customer,
            'log' => $log,
        ];
    }

    public function templates(): Collection
    {
        $this->ensureDefaultTemplates();

        return HalakhataTemplate::orderBy('type')->latest()->get();
    }

    public function storeTemplate(array $data): HalakhataTemplate
    {
        return HalakhataTemplate::create($data);
    }

    public function updateTemplate(HalakhataTemplate $template, array $data): HalakhataTemplate
    {
        $template->update($data);

        return $template->fresh();
    }

    public function deleteTemplate(HalakhataTemplate $template): void
    {
        $template->delete();
    }

    public function reports(array $filters = [], int $perPage = 20, bool $withQueryString = false): array
    {
        $query = CustomerPayment::with(['customer', 'halakhataEvent', 'user']);

        if (!empty($filters['event_id'])) {
            $query->where('halakhata_event_id', $filters['event_id']);
        }
        if (!empty($filters['from_date'])) {
            $query->whereDate('payment_date', '>=', $filters['from_date']);
        }
        if (!empty($filters['to_date'])) {
            $query->whereDate('payment_date', '<=', $filters['to_date']);
        }
        if (!empty($filters['payment_method'])) {
            $query->where('payment_method', $filters['payment_method']);
        }

        $totalCollected = (float) (clone $query)->sum('amount');
        $payments = $query->orderBy('payment_date', 'desc')->orderBy('id', 'desc')->paginate($perPage);
        if ($withQueryString) {
            $payments->withQueryString();
        }

        return [
            'payments' => $payments,
            'total_collected' => $totalCollected,
            'total_remaining_due' => (float) Customer::sum('total_due'),
        ];
    }

    public function exportCsv(array $filters = []): StreamedResponse
    {
        $query = CustomerPayment::with(['customer', 'halakhataEvent']);
        if (!empty($filters['event_id'])) {
            $query->where('halakhata_event_id', $filters['event_id']);
        }
        if (!empty($filters['from_date'])) {
            $query->whereDate('payment_date', '>=', $filters['from_date']);
        }
        if (!empty($filters['to_date'])) {
            $query->whereDate('payment_date', '<=', $filters['to_date']);
        }

        $payments = $query->orderBy('payment_date', 'desc')->get();
        $filename = 'halakhata_report_' . now()->format('Ymd_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($payments) {
            $file = fopen('php://output', 'w');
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
