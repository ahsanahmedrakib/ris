<?php

namespace App\Http\Controllers\Admin;

use App\Enums\FeeStatus;
use App\Enums\FeeType;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\ClassRoom;
use App\Models\FeeInvoice;
use App\Models\FeePayment;
use App\Models\FeeStructure;
use App\Models\Student;
use App\Support\NumberConverter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class FeeController extends Controller
{
    public function index(): View
    {
        $stats = [
            'total_collected' => FeePayment::sum('amount'),
            'total_pending' => FeeInvoice::whereIn('status', [FeeStatus::Pending, FeeStatus::Partial])->sum('amount'),
            'total_overdue' => FeeInvoice::where('status', FeeStatus::Overdue)->sum('amount'),
            'total_invoices' => FeeInvoice::count(),
        ];

        $recentPayments = FeePayment::with(['student.user', 'invoice.feeStructure'])
            ->latest('paid_at')
            ->take(10)
            ->get();

        return view('admin.fees.index', compact('stats', 'recentPayments'));
    }

    public function structures(): View
    {
        $structures = FeeStructure::with(['classRoom', 'academicYear'])->latest()->get();

        // Rows that share a group key were created from the "সকল শ্রেণি" option
        // and represent one schedule applied to several classes, so they are
        // collapsed into a single table row. Rows without a key are one class's
        // schedule on their own.
        $rows = collect();

        $structures
            ->groupBy(fn (FeeStructure $structure) => $structure->group_key ?? 'class_'.$structure->id)
            ->each(function ($group) use (&$rows): void {
                $representative = $group->first();

                $rows->push([
                    'representative' => $representative,
                    'class_count' => $group->pluck('class_id')->unique()->count(),
                    'items' => $group
                        ->unique(fn (FeeStructure $structure) => $structure->fee_type.'|'.$structure->amount.'|'.$structure->description)
                        ->values(),
                ]);
            });

        $classes = ClassRoom::get();
        $currentSessionYear = AcademicYear::currentSession();
        $academicYears = AcademicYear::forSessionDropdown();

        return view('admin.fees.structures', compact('rows', 'classes', 'academicYears', 'currentSessionYear'));
    }

    public function storeStructure(Request $request): RedirectResponse
    {
        // Amounts may be typed with Bengali digits (e.g. ২০০০), so fold them to
        // ASCII before the numeric rule runs.
        $request->merge([
            'items' => collect($request->input('items', []))
                ->map(function ($item) {
                    if (is_array($item) && array_key_exists('amount', $item)) {
                        $item['amount'] = $this->normalizeAmount($item['amount']);
                    }

                    return $item;
                })
                ->all(),
        ]);

        $validated = $request->validate($this->storeStructureRules(), $this->structureMessages());

        try {
            DB::transaction(function () use ($validated): void {
                $isAllClasses = $validated['class_id'] === 'all';

                $classIds = $isAllClasses
                    ? ClassRoom::pluck('id')->all()
                    : [$validated['class_id']];

                $groupKey = $isAllClasses ? (string) Str::uuid() : null;

                foreach ($classIds as $classId) {
                    foreach ($validated['items'] as $item) {
                        FeeStructure::create([
                            'class_id' => $classId,
                            'academic_year_id' => $validated['academic_year_id'],
                            'fee_type' => $item['fee_type'],
                            'amount' => $item['amount'],
                            'description' => $item['description'] ?? null,
                            'group_key' => $groupKey,
                        ]);
                    }
                }
            });

            return redirect()->route('admin.fees.structures')
                ->with('success', 'ফি কাঠামো সফলভাবে তৈরি হয়েছে।');
        } catch (\Exception $e) {
            return back()->withInput()
                ->with('error', 'ফি কাঠামো তৈরি করতে সমস্যা হয়েছে। '.$e->getMessage());
        }
    }

    public function editStructure(FeeStructure $feeStructure): JsonResponse
    {
        $items = FeeStructure::where('class_id', $feeStructure->class_id)
            ->where('academic_year_id', $feeStructure->academic_year_id)
            ->orderBy('id')
            ->get()
            ->map(fn (FeeStructure $item): array => [
                'id' => $item->id,
                'fee_type' => $item->fee_type,
                'amount' => $item->amount,
                'description' => $item->description,
            ])
            ->values();

        return response()->json([
            'id' => $feeStructure->id,
            'class_id' => $feeStructure->group_key !== null ? 'all' : $feeStructure->class_id,
            'academic_year_id' => $feeStructure->academic_year_id,
            'items' => $items,
        ]);
    }

    public function updateStructure(Request $request, FeeStructure $feeStructure): RedirectResponse
    {
        // Amounts may be typed with Bengali digits (e.g. ২০০০), so fold them to
        // ASCII before the numeric rule runs.
        $request->merge([
            'items' => collect($request->input('items', []))
                ->map(function ($item) {
                    if (is_array($item) && array_key_exists('amount', $item)) {
                        $item['amount'] = $this->normalizeAmount($item['amount']);
                    }

                    return $item;
                })
                ->all(),
        ]);

        $validated = $request->validate($this->updateStructureRules(), $this->structureMessages());

        try {
            DB::transaction(function () use ($validated, $feeStructure): void {
                $targetYearId = (int) $validated['academic_year_id'];
                $sourceYearId = (int) $feeStructure->academic_year_id;

                if ($validated['class_id'] === 'all') {
                    // A batch edit applies the submitted list to every class
                    // that still belongs to the group. Classes edited on their
                    // own have left the group (they carry no group key) and are
                    // deliberately left untouched.
                    $groupKey = $feeStructure->group_key;

                    $classIds = $groupKey
                        ? FeeStructure::where('group_key', $groupKey)
                            ->pluck('class_id')
                            ->unique()
                            ->values()
                            ->all()
                        : [$feeStructure->class_id];

                    foreach ($classIds as $classId) {
                        $this->syncClassFeeItems(
                            (int) $classId,
                            (int) $classId,
                            $sourceYearId,
                            $targetYearId,
                            $validated['items'],
                            $groupKey,
                        );
                    }
                } else {
                    $this->syncClassFeeItems(
                        (int) $feeStructure->class_id,
                        (int) $validated['class_id'],
                        $sourceYearId,
                        $targetYearId,
                        $validated['items'],
                        null,
                    );
                }
            });

            return redirect()->route('admin.fees.structures')
                ->with('success', 'ফি কাঠামো সফলভাবে হালনাগাদ হয়েছে।');
        } catch (\Exception $e) {
            return back()->withInput()
                ->with('error', 'ফি কাঠামো হালনাগাদ করতে সমস্যা হয়েছে। '.$e->getMessage());
        }
    }

    public function destroyStructure(FeeStructure $feeStructure): RedirectResponse
    {
        try {
            if ($feeStructure->group_key) {
                FeeStructure::where('group_key', $feeStructure->group_key)->delete();
            } else {
                $feeStructure->delete();
            }

            return redirect()->route('admin.fees.structures')
                ->with('success', 'ফি কাঠামো সফলভাবে মুছে ফেলা হয়েছে।');
        } catch (\Exception $e) {
            return back()
                ->with('error', 'ফি কাঠামো মুছে ফেলতে সমস্যা হয়েছে। '.$e->getMessage());
        }
    }

    public function invoices(Request $request): View
    {
        $query = FeeInvoice::with(['student.user', 'feeStructure.classRoom']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('class_id')) {
            $query->whereHas('student', fn ($q) => $q->where('class_id', $request->class_id));
        }

        $invoices = $query->latest()->paginate(10)->withQueryString();
        $classes = ClassRoom::get();
        $statuses = FeeStatus::cases();

        return view('admin.fees.invoices', compact('invoices', 'classes', 'statuses'));
    }

    public function generateInvoices(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'fee_structure_id' => 'required|exists:fee_structures,id',
        ], [
            'fee_structure_id.required' => 'ফি কাঠামো নির্বাচন আবশ্যক।',
            'fee_structure_id.exists' => 'নির্বাচিত ফি কাঠামো বিদ্যমান নেই।',
        ]);

        try {
            $feeStructure = FeeStructure::findOrFail($validated['fee_structure_id']);
            $students = Student::where('class_id', $feeStructure->class_id)
                ->where('is_active', true)
                ->get();

            $count = 0;
            foreach ($students as $student) {
                $exists = FeeInvoice::where('student_id', $student->id)
                    ->where('fee_structure_id', $feeStructure->id)
                    ->exists();

                if (! $exists) {
                    FeeInvoice::create([
                        'student_id' => $student->id,
                        'fee_structure_id' => $feeStructure->id,
                        'amount' => $feeStructure->amount,
                        'paid_amount' => 0,
                        'due_date' => $feeStructure->due_date
                            ?? $feeStructure->academicYear?->end_date
                            ?? now()->endOfYear()->toDateString(),
                        'status' => FeeStatus::Pending->value,
                    ]);
                    $count++;
                }
            }

            return redirect()->route('admin.fees.invoices')
                ->with('success', "{$count}টি ফি চালান সফলভাবে তৈরি হয়েছে।");
        } catch (\Exception $e) {
            return back()
                ->with('error', 'ফি চালান তৈরি করতে সমস্যা হয়েছে। '.$e->getMessage());
        }
    }

    public function payments(): View
    {
        $payments = FeePayment::with(['student.user', 'invoice.feeStructure', 'payer'])
            ->latest('paid_at')
            ->paginate(10);

        return view('admin.fees.payments', compact('payments'));
    }

    public function recordPayment(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'invoice_id' => 'required|exists:fee_invoices,id',
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|string|in:cash,bank_transfer,mobile_banking,cheque',
            'transaction_id' => 'nullable|string|max:100',
        ], [
            'invoice_id.required' => 'চালান নির্বাচন আবশ্যক।',
            'invoice_id.exists' => 'নির্বাচিত চালান বিদ্যমান নেই।',
            'amount.required' => 'পরিমাণ আবশ্যক।',
            'amount.numeric' => 'পরিমাণ অবশ্যই একটি সংখ্যা হতে হবে।',
            'amount.min' => 'পরিমাণ ০.০১ এর বেশি হতে হবে।',
            'payment_method.required' => 'পেমেন্ট পদ্ধতি আবশ্যক।',
            'payment_method.in' => 'সঠিক পেমেন্ট পদ্ধতি নির্বাচন করুন।',
        ]);

        try {
            $invoice = FeeInvoice::findOrFail($validated['invoice_id']);

            $newPaidAmount = $invoice->paid_amount + $validated['amount'];
            if ($newPaidAmount > $invoice->amount) {
                return back()->withInput()
                    ->with('error', 'পরিশোধিত পরিমাণ বকেয়া পরিমাণের চেয়ে বেশি হতে পারবে না।');
            }

            FeePayment::create([
                'invoice_id' => $invoice->id,
                'student_id' => $invoice->student_id,
                'amount' => $validated['amount'],
                'payment_method' => $validated['payment_method'],
                'transaction_id' => $validated['transaction_id'] ?? null,
                'paid_by' => Auth::id(),
                'paid_at' => now(),
            ]);

            $invoice->paid_amount = $newPaidAmount;
            $invoice->status = $newPaidAmount >= $invoice->amount
                ? FeeStatus::Paid->value
                : FeeStatus::Partial->value;
            $invoice->save();

            return redirect()->route('admin.fees.payments')
                ->with('success', 'পেমেন্ট সফলভাবে রেকর্ড করা হয়েছে।');
        } catch (\Exception $e) {
            return back()->withInput()
                ->with('error', 'পেমেন্ট রেকর্ড করতে সমস্যা হয়েছে। '.$e->getMessage());
        }
    }

    public function edit(int $id): View
    {
        $invoice = FeeInvoice::with(['student.user', 'feeStructure'])->findOrFail($id);

        return view('admin.fees.edit', compact('invoice'));
    }

    public function destroy(int $id): RedirectResponse
    {
        try {
            FeeInvoice::findOrFail($id)->delete();

            return redirect()->route('admin.fees.invoices')
                ->with('success', 'ফি চালান সফলভাবে মুছে ফেলা হয়েছে।');
        } catch (\Exception $e) {
            return back()
                ->with('error', 'ফি চালান মুছে ফেলতে সমস্যা হয়েছে। '.$e->getMessage());
        }
    }

    /**
     * Bring one class's fee schedule in line with the submitted item list.
     *
     * Rows are matched by their posted id first (the class the edit modal was
     * loaded from) and by fee type afterwards, so a batch received through the
     * "সকল শ্রেণি" row updates every class in one go while row ids of the
     * untouched classes — and with them their invoice links — are preserved.
     */
    private function syncClassFeeItems(
        int $sourceClassId,
        int $targetClassId,
        int $sourceYearId,
        int $targetYearId,
        array $items,
        ?string $groupKey,
    ): void {
        $scope = FeeStructure::query()
            ->where('class_id', $sourceClassId)
            ->where('academic_year_id', $sourceYearId);

        if ($groupKey !== null) {
            $scope->where('group_key', $groupKey);
        }

        $current = $scope->get();

        $matchedIds = [];

        foreach ($items as $item) {
            $row = null;

            if (filled($item['id'] ?? null)) {
                $row = $current->firstWhere('id', (int) $item['id']);
            }

            if ($row === null) {
                $row = $current->first(
                    fn (FeeStructure $structure) => FeeType::normalize($structure->fee_type)
                        === FeeType::normalize((string) $item['fee_type'])
                );
            }

            $attributes = [
                'class_id' => $targetClassId,
                'academic_year_id' => $targetYearId,
                'fee_type' => $item['fee_type'],
                'amount' => $item['amount'],
                'description' => $item['description'] ?? null,
            ];

            if ($row !== null) {
                $row->update($attributes);
                $matchedIds[] = $row->id;
            } else {
                FeeStructure::create($attributes);
            }
        }

        foreach ($current as $row) {
            if (! in_array($row->id, $matchedIds, true)) {
                $row->delete();
            }
        }
    }

    /**
     * Fold Bengali (and Arabic-Indic) digits and grouping separators into a
     * plain ASCII number string so the numeric validation and column accept it.
     */
    private function normalizeAmount(mixed $amount): string
    {
        return str_replace([',', ' '], '', (string) NumberConverter::toAscii($amount));
    }

    /**
     * The create form posts one class together with a repeatable list of fee
     * rows, so a whole class fee schedule is saved in a single submission.
     * `class_id` may be `all` to seed the rows for every class at once.
     *
     * @return array<string, mixed>
     */
    private function storeStructureRules(): array
    {
        return [
            'class_id' => [
                'required',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ((string) $value !== 'all' && ! ClassRoom::whereKey($value)->exists()) {
                        $fail('নির্বাচিত শ্রেণি বিদ্যমান নেই।');
                    }
                },
            ],
            'academic_year_id' => 'required|exists:academic_years,id',
            'items' => 'required|array|min:1',
            'items.*.fee_type' => 'required|string|max:100',
            'items.*.amount' => 'required|numeric|min:0',
            'items.*.description' => 'nullable|string|max:500',
        ];
    }

    /**
     * The edit form mirrors the create form: it posts the whole class + year
     * fee list, with `items.*.id` identifying rows that already exist so they
     * can be updated in place while added rows are created and removed rows
     * are deleted. `class_id` is `all` when the "সকল শ্রেণি" batch row is
     * edited and the submitted list is then applied to every class in it.
     *
     * @return array<string, mixed>
     */
    private function updateStructureRules(): array
    {
        return [
            'class_id' => [
                'required',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ((string) $value !== 'all' && ! ClassRoom::whereKey($value)->exists()) {
                        $fail('নির্বাচিত শ্রেণি বিদ্যমান নেই।');
                    }
                },
            ],
            'academic_year_id' => 'required|exists:academic_years,id',
            'items' => 'required|array|min:1',
            'items.*.id' => 'nullable|integer',
            'items.*.fee_type' => 'required|string|max:100',
            'items.*.amount' => 'required|numeric|min:0',
            'items.*.description' => 'nullable|string|max:500',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function structureMessages(): array
    {
        return [
            'class_id.required' => 'শ্রেণি নির্বাচন আবশ্যক।',
            'class_id.exists' => 'নির্বাচিত শ্রেণি বিদ্যমান নেই।',
            'academic_year_id.required' => 'শিক্ষাবর্ষ নির্বাচন আবশ্যক।',
            'academic_year_id.exists' => 'নির্বাচিত শিক্ষাবর্ষ বিদ্যমান নেই।',
            'fee_type.required' => 'ফি-এর ধরন আবশ্যক।',
            'fee_type.max' => 'ফি-এর ধরন ১০০ অক্ষরের বেশি হতে পারবে না।',
            'amount.required' => 'পরিমাণ আবশ্যক।',
            'amount.numeric' => 'পরিমাণ অবশ্যই একটি সংখ্যা হতে হবে।',
            'amount.min' => 'পরিমাণ ০ এর বেশি হতে হবে।',
            'items.required' => 'কমপক্ষে একটি ফি যোগ করুন।',
            'items.min' => 'কমপক্ষে একটি ফি যোগ করুন।',
            'items.*.fee_type.required' => 'ফি-এর ধরন আবশ্যক।',
            'items.*.fee_type.max' => 'ফি-এর ধরন ১০০ অক্ষরের বেশি হতে পারবে না।',
            'items.*.amount.required' => 'পরিমাণ আবশ্যক।',
            'items.*.amount.numeric' => 'পরিমাণ অবশ্যই একটি সংখ্যা হতে হবে।',
            'items.*.amount.min' => 'পরিমাণ ০ এর বেশি হতে হবে।',
        ];
    }
}
