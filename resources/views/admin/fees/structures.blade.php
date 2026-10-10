@extends('layouts.admin')

@section('title', 'ফি কাঠামো')

@section('content')
    <div class="space-y-6" x-data="feeStructuresApp()">

        <datalist id="feeTypeOptions">
            @foreach (\App\Enums\FeeType::cases() as $type)
                <option value="{{ $type->label() }}"></option>
            @endforeach
        </datalist>

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-heading font-bold text-gray-900">ফি কাঠামো</h1>
                <p class="text-sm text-gray-500 mt-1">সকল ফি কাঠামোর তালিকা</p>
            </div>
            <button @click="openCreateModal()"
                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-ris-primary text-white text-sm font-medium rounded-lg hover:bg-ris-dark transition-colors shadow-sm cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                নতুন ফি কাঠামো
            </button>
        </div>

        {{-- Data Table --}}
        <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="gradient-logo">
                            <th class="text-left px-4 py-3.5 font-medium text-white whitespace-nowrap">ক্রমিক</th>
                            <th class="text-left px-4 py-3.5 font-medium text-white whitespace-nowrap">শ্রেণি</th>
                            <th class="text-left px-4 py-3.5 font-medium text-white whitespace-nowrap">শিক্ষাবর্ষ</th>
                            <th class="text-left px-4 py-3.5 font-medium text-white whitespace-nowrap">ধরন</th>
                            <th class="text-right px-4 py-3.5 font-medium text-white whitespace-nowrap">পরিমাণ</th>
                            <th class="text-left px-4 py-3.5 font-medium text-white">বিবরণ</th>
                            <th
                                class="text-right px-4 py-3.5 font-medium text-white whitespace-nowrap sticky right-0 bg-linear-to-r from-ris-light to-ris-dark z-10">
                                কার্যক্রম</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50" data-table-body>
                        @forelse($rows as $index => $row)
                            @php $grouped = $row['class_count'] > 1; @endphp
                            <tr class="hover:bg-gray-50 transition-colors">
                                <td class="px-4 py-3 text-gray-500 whitespace-nowrap">{{ $index + 1 }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    @if ($grouped)
                                        <div class="flex flex-col">
                                            <span class="font-heading font-semibold text-ris-primary">সকল শ্রেণি</span>
                                            <span class="text-xs text-gray-400">{{\App\Support\NumberConverter::toBangla((string) $row['class_count'])}}টি শ্রেণি</span>
                                        </div>
                                    @else
                                        <span class="font-medium text-gray-900">{{ $row['representative']->classRoom->name ?? '-' }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-gray-600 whitespace-nowrap">
                                    {{ $row['representative']->academicYear?->yearLabel() ?? '-' }}</td>
                                <td class="px-4 py-3">
                                    <div class="space-y-1">
                                        @foreach ($row['items'] as $item)
                                            @php
                                                $feeType = \App\Enums\FeeType::tryFrom(
                                                    \App\Enums\FeeType::normalize($item->fee_type)
                                                );
                                            @endphp
                                            <span
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium {{ $feeType ? $feeType->color() : 'bg-gray-100 text-gray-700' }}">
                                                {{ $feeType?->label() ?? $item->fee_type }}
                                            </span>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="space-y-1">
                                        @foreach ($row['items'] as $item)
                                            <div
                                                class="font-heading font-bold text-ris-primary whitespace-nowrap">
                                                ৳{{ number_format($item->amount, 2) }}</div>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-gray-500">
                                    <div class="space-y-1">
                                        @foreach ($row['items'] as $item)
                                            <div class="max-w-40 truncate" title="{{ $item->description ?: '-' }}">
                                                {{ $item->description ?: '-' }}</div>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="px-4 py-3 sticky right-0 bg-white z-10">
                                    <div class="flex items-center justify-end gap-1">
                                        <button @click="openEditModal({{ $row['representative']->id }})"
                                            class="p-1.5 rounded-lg text-amber-600 bg-amber-50 hover:bg-amber-100 transition-colors cursor-pointer"
                                            title="{{ $grouped ? 'সব শ্রেণি সম্পাদনা' : 'সম্পাদনা' }}">
                                            <svg class="w-6 h-6" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                            </svg>
                                        </button>
                                        <form method="POST"
                                            action="{{ route('admin.fees.structures.destroy', $row['representative']) }}"
                                            @submit="if (! confirm('আপনি কি নিশ্চিত এই ফি কাঠামোটি মুছে ফেলতে চান?')) $event.preventDefault()">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="p-1.5 rounded-lg text-red-600 bg-red-50 hover:bg-red-100 transition-colors cursor-pointer"
                                                title="{{ $grouped ? 'সব শ্রেণি মুছুন' : 'মুছুন' }}">
                                                <svg class="w-6 h-6" fill="none" stroke="currentColor"
                                                    viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                        d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-5 py-14 text-center">
                                    <svg class="w-12 h-12 text-gray-300 mx-auto mb-3" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                            d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                                    </svg>
                                    <p class="text-gray-500 font-medium">কোনো ফি কাঠামো নেই</p>
                                    <p class="text-sm text-gray-400 mt-1">নতুন ফি কাঠামো যোগ করুন</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Toast --}}
        <div x-show="toasts.length" x-cloak class="fixed top-5 right-5 z-9999 space-y-3">
            <template x-for="(toast, index) in toasts" :key="index">
                <div x-show="true" x-transition:enter="transition ease-out duration-300"
                    x-transition:enter-start="opacity-0 translate-x-8" x-transition:enter-end="opacity-100 translate-x-0"
                    x-transition:leave="transition ease-in duration-200"
                    x-transition:leave-start="opacity-100 translate-x-0" x-transition:leave-end="opacity-0 translate-x-8"
                    :class="toast.type === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-700' :
                        'bg-red-50 border-red-200 text-red-700'"
                    class="flex items-center gap-3 px-5 py-3 rounded-xl border shadow-lg min-w-75 max-w-112.5">
                    <svg x-show="toast.type === 'success'" class="w-5 h-5 shrink-0" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <svg x-show="toast.type === 'error'" class="w-5 h-5 shrink-0" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span class="text-sm font-medium" x-text="toast.message"></span>
                    <button @click="toasts.splice(index, 1)" class="ml-auto shrink-0 opacity-60 hover:opacity-100 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </template>
        </div>

        {{-- ═══════════════ CREATE MODAL ═══════════════ --}}
        <div x-show="showCreateModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/60" @click="showCreateModal = false"></div>
            <div
                class="relative bg-white rounded-2xl shadow-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto animate-slide-up">
                <div class="gradient-logo px-6 py-4 flex items-center justify-between rounded-t-2xl">
                    <h3 class="font-heading font-bold text-white text-lg">নতুন ফি কাঠামো যোগ করুন</h3>
                    <button @click="showCreateModal = false" class="text-white/80 hover:text-white transition-colors cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
                <form action="{{ route('admin.fees.structures.store') }}" method="POST" class="p-6 space-y-5"
                    @submit.prevent="validateCreateForm($el)">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">শ্রেণি <span
                                    class="text-red-500">*</span></label>
                            <select name="class_id" x-model="createForm.class_id"
                                @blur="validateCreateField('class_id')"
                                class="w-full px-4 py-2.5 border rounded-lg text-sm focus:ring-2 focus:ring-ris-primary/20 focus:border-ris-primary outline-none transition-colors bg-white"
                                :class="(createErrors.class_id || (createAttempted && !createForm.class_id)) ?
                                'border-red-400' : 'border-gray-200'">
                                <option value="">-- নির্বাচন করুন --</option>
                                <option value="all">সকল শ্রেণি</option>
                                @foreach ($classes as $class)
                                    <option value="{{ $class->id }}">{{ $class->name }}</option>
                                @endforeach
                            </select>
                            <template x-if="createErrors.class_id || (createAttempted && !createForm.class_id)">
                                <p class="mt-1 text-xs text-red-600" x-text="createErrors.class_id || 'শ্রেণি নির্বাচন আবশ্যক।'"></p>
                            </template>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">শিক্ষাবর্ষ <span
                                    class="text-red-500">*</span></label>
                            <select name="academic_year_id" x-model="createForm.academic_year_id"
                                @blur="validateCreateField('academic_year_id')"
                                class="w-full px-4 py-2.5 border rounded-lg text-sm focus:ring-2 focus:ring-ris-primary/20 focus:border-ris-primary outline-none transition-colors bg-white"
                                :class="(createErrors.academic_year_id || (createAttempted && !createForm.academic_year_id)) ?
                                'border-red-400' : 'border-gray-200'">
                                <option value="">-- নির্বাচন করুন --</option>
                                @foreach ($academicYears as $year)
                                    <option value="{{ $year->id }}">{{ $year->yearLabel() }}</option>
                                @endforeach
                            </select>
                            <template x-if="createErrors.academic_year_id || (createAttempted && !createForm.academic_year_id)">
                                <p class="mt-1 text-xs text-red-600"
                                    x-text="createErrors.academic_year_id || 'শিক্ষাবর্ষ নির্বাচন আবশ্যক।'"></p>
                            </template>
                        </div>
                        <div class="sm:col-span-2">
                            <div class="flex items-center justify-between mb-2">
                                <label class="block text-sm font-medium text-gray-700">ফি-এর তালিকা <span
                                        class="text-red-500">*</span></label>
                                <button type="button" @click="addFeeRow()"
                                    class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-medium text-ris-primary bg-ris-primary/10 rounded-lg hover:bg-ris-primary/20 transition-colors cursor-pointer">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M12 4v16m8-8H4" />
                                    </svg>
                                    ফি যোগ করুন
                                </button>
                            </div>

                            <div class="space-y-3">
                                <template x-for="(row, index) in createForm.items" :key="index">
                                    <div class="rounded-xl border border-gray-200 bg-gray-50/50 p-3">
                                        <div class="flex items-center justify-between mb-2">
                                            <span class="text-xs font-semibold text-gray-500"
                                                x-text="'ফি #' + (index + 1)"></span>
                                            <button type="button" x-show="createForm.items.length > 1"
                                                @click="removeFeeRow(index)"
                                                class="p-1 rounded-md text-red-500 hover:bg-red-50 transition-colors cursor-pointer"
                                                title="ফি মুছুন">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor"
                                                    viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
                                            </button>
                                        </div>
                                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                            <div>
                                                <label
                                                    class="block text-xs font-medium text-gray-500 mb-1">ফি-এর ধরন
                                                    <span class="text-red-500">*</span></label>
                                                <input type="text" :name="`items[${index}][fee_type]`"
                                                    x-model="row.fee_type" @blur="validateFeeRow(index)" list="feeTypeOptions"
                                                    class="w-full px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:ring-ris-primary/20 focus:border-ris-primary outline-none transition-colors"
                                                    :class="feeRowError(index, 'fee_type') ? 'border-red-400' : 'border-gray-200'"
                                                    placeholder="যেমন: বেতন">
                                                <template x-if="feeRowError(index, 'fee_type')">
                                                    <p class="mt-1 text-xs text-red-600"
                                                        x-text="feeRowError(index, 'fee_type')"></p>
                                                </template>
                                            </div>
                                            <div>
                                                <label
                                                    class="block text-xs font-medium text-gray-500 mb-1">পরিমাণ (৳)
                                                    <span class="text-red-500">*</span></label>
                                                <input type="text" inputmode="decimal"
                                                    :name="`items[${index}][amount]`" x-model="row.amount"
                                                    @blur="validateFeeRow(index)"
                                                    class="w-full px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:ring-ris-primary/20 focus:border-ris-primary outline-none transition-colors"
                                                    :class="feeRowError(index, 'amount') ? 'border-red-400' : 'border-gray-200'"
                                                    placeholder="যেমন: ২০০০">
                                                <template x-if="feeRowError(index, 'amount')">
                                                    <p class="mt-1 text-xs text-red-600"
                                                        x-text="feeRowError(index, 'amount')"></p>
                                                </template>
                                            </div>
                                            <div>
                                                <label
                                                    class="block text-xs font-medium text-gray-500 mb-1">বিবরণ</label>
                                                <input type="text" :name="`items[${index}][description]`"
                                                    x-model="row.description"
                                                    class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:ring-2 focus:ring-ris-primary/20 focus:border-ris-primary outline-none transition-colors"
                                                    placeholder="যেমন: মাসিক বেতন">
                                            </div>
                                        </div>
                                    </div>
                                </template>
                                <template x-if="createErrors.items">
                                    <p class="text-xs text-red-600" x-text="createErrors.items"></p>
                                </template>
                            </div>
                        </div>
                    </div>
                    <div class="flex justify-end gap-3 pt-2">
                        <button type="button" @click="showCreateModal = false"
                            class="px-5 py-2.5 bg-gray-100 text-gray-600 text-sm font-medium rounded-lg hover:bg-gray-200 transition-colors cursor-pointer">বাতিল</button>
                        <button type="submit" :disabled="formSubmitting"
                            class="px-6 py-2.5 bg-ris-primary text-white text-sm font-medium rounded-lg hover:bg-ris-dark transition-colors shadow-sm inline-flex items-center gap-2 disabled:opacity-60 disabled:cursor-not-allowed disabled:shadow-none cursor-pointer">
                            <template x-if="formSubmitting">
                                <svg class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                </svg>
                            </template>
                            <span x-text="formSubmitting ? 'সংরক্ষণ হচ্ছে...' : 'তৈরি করুন'">তৈরি করুন</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- ═══════════════ EDIT MODAL ═══════════════ --}}
        <div x-show="showEditModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/60" @click="showEditModal = false"></div>
            <div
                class="relative bg-white rounded-2xl shadow-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto animate-slide-up">
                <div class="gradient-logo px-6 py-4 flex items-center justify-between rounded-t-2xl">
                    <h3 class="font-heading font-bold text-white text-lg">ফি কাঠামো সম্পাদনা করুন</h3>
                    <button @click="showEditModal = false" class="text-white/80 hover:text-white transition-colors cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
                <template x-if="editLoading">
                    <div class="py-12 text-center">
                        <svg class="w-8 h-8 text-gray-300 mx-auto mb-3 animate-spin" fill="none"
                            viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor"
                                d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                        </svg>
                        <p class="text-gray-400 text-sm">লোড হচ্ছে...</p>
                    </div>
                </template>
                <template x-if="editData">
                    <form :action="`{{ url('admin/fees/structures') }}/${editData.id}`" method="POST" class="p-6 space-y-5"
                        @submit.prevent="validateEditForm($el)">
                        @csrf
                        @method('PUT')
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">শ্রেণি <span
                                        class="text-red-500">*</span></label>
                                <template x-if="editData.class_id === 'all'">
                                    <div>
                                        <input type="hidden" name="class_id" value="all">
                                        <div
                                            class="w-full px-4 py-2.5 rounded-lg border border-gray-200 bg-gray-50 text-sm font-medium text-gray-700">
                                            সকল শ্রেণি</div>
                                    </div>
                                </template>
                                <template x-if="editData.class_id !== 'all'">
                                    <select name="class_id" x-model="editData.class_id"
                                        @blur="validateEditField('class_id')"
                                        class="w-full px-4 py-2.5 border rounded-lg text-sm focus:ring-2 focus:ring-ris-primary/20 focus:border-ris-primary outline-none transition-colors bg-white"
                                        :class="(editErrors.class_id || (editAttempted && !editData.class_id)) ?
                                        'border-red-400' : 'border-gray-200'">
                                        <option value="">-- নির্বাচন করুন --</option>
                                        @foreach ($classes as $class)
                                            <option :value="'{{ $class->id }}'" x-text="'{{ $class->name }}'"></option>
                                        @endforeach
                                    </select>
                                </template>
                                <template x-if="editErrors.class_id || (editAttempted && !editData.class_id)">
                                    <p class="mt-1 text-xs text-red-600" x-text="editErrors.class_id || 'শ্রেণি নির্বাচন আবশ্যক।'"></p>
                                </template>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">শিক্ষাবর্ষ <span
                                        class="text-red-500">*</span></label>
                                <select name="academic_year_id" x-model="editData.academic_year_id"
                                    @blur="validateEditField('academic_year_id')"
                                    class="w-full px-4 py-2.5 border rounded-lg text-sm focus:ring-2 focus:ring-ris-primary/20 focus:border-ris-primary outline-none transition-colors bg-white"
                                    :class="(editErrors.academic_year_id || (editAttempted && !editData.academic_year_id)) ?
                                    'border-red-400' : 'border-gray-200'">
                                    <option value="">-- নির্বাচন করুন --</option>
                                    @foreach ($academicYears as $year)
                                        <option :value="'{{ $year->id }}'" x-text="'{{ $year->yearLabel() }}'"
                                            :selected="editData.academic_year_id == '{{ $year->id }}'"></option>
                                    @endforeach
                                </select>
                                <template x-if="editErrors.academic_year_id || (editAttempted && !editData.academic_year_id)">
                                    <p class="mt-1 text-xs text-red-600"
                                        x-text="editErrors.academic_year_id || 'শিক্ষাবর্ষ নির্বাচন আবশ্যক।'"></p>
                                </template>
                            </div>
                            <div class="sm:col-span-2">
                                <div class="flex items-center justify-between mb-2">
                                    <label class="block text-sm font-medium text-gray-700">ফি-এর তালিকা <span
                                            class="text-red-500">*</span></label>
                                    <button type="button" @click="addEditFeeRow()"
                                        class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-medium text-ris-primary bg-ris-primary/10 rounded-lg hover:bg-ris-primary/20 transition-colors cursor-pointer">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M12 4v16m8-8H4" />
                                        </svg>
                                        ফি যোগ করুন
                                    </button>
                                </div>

                                <div class="space-y-3">
                                    <template x-for="(row, index) in editData.items" :key="row.id || ('new_' + index)">
                                        <div class="rounded-xl border border-gray-200 bg-gray-50/50 p-3">
                                            <div class="flex items-center justify-between mb-2">
                                                <span class="text-xs font-semibold text-gray-500"
                                                    x-text="'ফি #' + (index + 1)"></span>
                                                <button type="button" x-show="editData.items.length > 1"
                                                    @click="removeEditFeeRow(index)"
                                                    class="p-1 rounded-md text-red-500 hover:bg-red-50 transition-colors cursor-pointer"
                                                    title="ফি মুছুন">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor"
                                                        viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            stroke-width="2"
                                                            d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                    </svg>
                                                </button>
                                            </div>
                                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                                <div>
                                                    <label
                                                        class="block text-xs font-medium text-gray-500 mb-1">ফি-এর ধরন
                                                        <span class="text-red-500">*</span></label>
                                                    <input type="hidden" :name="`items[${index}][id]`" :value="row.id">
                                                    <input type="text" :name="`items[${index}][fee_type]`"
                                                        x-model="row.fee_type" @blur="validateEditFeeRow(index)"
                                                        list="feeTypeOptions"
                                                        class="w-full px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:ring-ris-primary/20 focus:border-ris-primary outline-none transition-colors"
                                                        :class="editRowError(index, 'fee_type') ? 'border-red-400' : 'border-gray-200'"
                                                        placeholder="যেমন: বেতন">
                                                    <template x-if="editRowError(index, 'fee_type')">
                                                        <p class="mt-1 text-xs text-red-600"
                                                            x-text="editRowError(index, 'fee_type')"></p>
                                                    </template>
                                                </div>
                                                <div>
                                                    <label
                                                        class="block text-xs font-medium text-gray-500 mb-1">পরিমাণ (৳)
                                                        <span class="text-red-500">*</span></label>
                                                    <input type="text" inputmode="decimal"
                                                        :name="`items[${index}][amount]`" x-model="row.amount"
                                                        @blur="validateEditFeeRow(index)"
                                                        class="w-full px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:ring-ris-primary/20 focus:border-ris-primary outline-none transition-colors"
                                                        :class="editRowError(index, 'amount') ? 'border-red-400' : 'border-gray-200'"
                                                        placeholder="যেমন: ২০০০">
                                                    <template x-if="editRowError(index, 'amount')">
                                                        <p class="mt-1 text-xs text-red-600"
                                                            x-text="editRowError(index, 'amount')"></p>
                                                    </template>
                                                </div>
                                                <div>
                                                    <label
                                                        class="block text-xs font-medium text-gray-500 mb-1">বিবরণ</label>
                                                    <input type="text" :name="`items[${index}][description]`"
                                                        x-model="row.description"
                                                        class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:ring-2 focus:ring-ris-primary/20 focus:border-ris-primary outline-none transition-colors"
                                                        placeholder="যেমন: মাসিক বেতন">
                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                    <template x-if="editErrors.items">
                                        <p class="text-xs text-red-600" x-text="editErrors.items"></p>
                                    </template>
                                </div>
                            </div>
                        </div>
                        <div class="flex justify-end gap-3 pt-2">
                            <button type="button" @click="showEditModal = false"
                                class="px-5 py-2.5 bg-gray-100 text-gray-600 text-sm font-medium rounded-lg hover:bg-gray-200 transition-colors cursor-pointer">বাতিল</button>
                            <button type="submit" :disabled="formSubmitting"
                                class="px-6 py-2.5 bg-ris-primary text-white text-sm font-medium rounded-lg hover:bg-ris-dark transition-colors shadow-sm inline-flex items-center gap-2 disabled:opacity-60 disabled:cursor-not-allowed disabled:shadow-none cursor-pointer">
                                <template x-if="formSubmitting">
                                    <svg class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                    </svg>
                                </template>
                                <span x-text="formSubmitting ? 'আপডেট হচ্ছে...' : 'হালনাগাদ করুন'">হালনাগাদ করুন</span>
                            </button>
                        </div>
                    </form>
                </template>
            </div>
        </div>

    </div>

@endsection

@section('scripts')
        <script nonce="{{ $cspNonce }}">
            function feeStructuresApp() {
                return {
                    showCreateModal: false,
                    showEditModal: false,
                    editData: null,
                    editLoading: false,
                    toasts: [],

                    createForm: {
                        class_id: '',
                        academic_year_id: '{{ $currentSessionYear->id }}',
                        items: [{ fee_type: '', amount: '', description: '' }]
                    },
                    createErrors: {},
                    createAttempted: false,

                    editErrors: {},
                    editAttempted: false,

                    formSubmitting: false,

                    showToast(type, message) {
                        this.toasts.push({ type, message });
                        setTimeout(() => {
                            this.toasts.shift();
                        }, 3000);
                    },

                    openCreateModal() {
                        this.createForm = {
                            class_id: '',
                            academic_year_id: '{{ $currentSessionYear->id }}',
                            items: [{ fee_type: '', amount: '', description: '' }]
                        };
                        this.createErrors = {};
                        this.createAttempted = false;
                        this.showCreateModal = true;
                    },

                    emptyFeeRow() {
                        return { fee_type: '', amount: '', description: '' };
                    },

                    addFeeRow() {
                        this.createForm.items.push(this.emptyFeeRow());
                    },

                    removeFeeRow(index) {
                        this.createForm.items.splice(index, 1);
                        this.createErrors = Object.fromEntries(
                            Object.entries(this.createErrors)
                                .filter(([key]) => !key.startsWith('items.'))
                        );
                        if (this.createAttempted) this.validateFeeRows();
                    },

                    feeRowError(index, field) {
                        return this.createErrors[`items.${index}.${field}`] || '';
                    },

                    addEditFeeRow() {
                        this.editData.items.push(this.emptyFeeRow());
                    },

                    removeEditFeeRow(index) {
                        this.editData.items.splice(index, 1);
                        this.editErrors = Object.fromEntries(
                            Object.entries(this.editErrors)
                                .filter(([key]) => !key.startsWith('items.'))
                        );
                        if (this.editAttempted) this.validateEditFeeRows();
                    },

                    editRowError(index, field) {
                        return this.editErrors[`items.${index}.${field}`] || '';
                    },

                    validateEditFeeRow(index) {
                        const row = this.editData.items[index];
                        row.amount = this.toAsciiDigits(row.amount);
                        let valid = true;

                        if (!row.fee_type) {
                            this.editErrors[`items.${index}.fee_type`] = 'ফি-এর ধরন আবশ্যক।';
                            valid = false;
                        } else {
                            delete this.editErrors[`items.${index}.fee_type`];
                        }

                        if (row.amount === '' || row.amount === null || parseFloat(row.amount) < 0
                            || isNaN(parseFloat(row.amount))) {
                            this.editErrors[`items.${index}.amount`] = 'সঠিক পরিমাণ দিন।';
                            valid = false;
                        } else {
                            delete this.editErrors[`items.${index}.amount`];
                        }

                        return valid;
                    },

                    validateEditFeeRows() {
                        let valid = true;
                        this.editData.items.forEach((row, index) => {
                            if (!this.validateEditFeeRow(index)) valid = false;
                        });
                        return valid;
                    },

                    toAsciiDigits(value) {
                        const bangla = '০১২৩৪৫৬৭৮৯';
                        const arabic = '٠١٢٣٤٥٦٧٨٩';
                        return String(value ?? '')
                            .replace(/[০-৯]/g, digit => bangla.indexOf(digit))
                            .replace(/[٠-٩]/g, digit => arabic.indexOf(digit))
                            .replace(/[,\s]/g, '');
                    },

                    validateFeeRow(index) {
                        const row = this.createForm.items[index];
                        row.amount = this.toAsciiDigits(row.amount);
                        let valid = true;

                        if (!row.fee_type) {
                            this.createErrors[`items.${index}.fee_type`] = 'ফি-এর ধরন আবশ্যক।';
                            valid = false;
                        } else {
                            delete this.createErrors[`items.${index}.fee_type`];
                        }

                        if (row.amount === '' || row.amount === null || parseFloat(row.amount) < 0
                            || isNaN(parseFloat(row.amount))) {
                            this.createErrors[`items.${index}.amount`] = 'সঠিক পরিমাণ দিন।';
                            valid = false;
                        } else {
                            delete this.createErrors[`items.${index}.amount`];
                        }

                        return valid;
                    },

                    validateFeeRows() {
                        let valid = true;
                        this.createForm.items.forEach((row, index) => {
                            if (!this.validateFeeRow(index)) valid = false;
                        });
                        return valid;
                    },

                    async openEditModal(id) {
                        this.showEditModal = true;
                        this.editLoading = true;
                        this.editData = null;
                        this.editErrors = {};
                        this.editAttempted = false;
                        try {
                            const res = await fetch(`{{ url('admin/fees/structures') }}/${id}/edit`);
                            this.editData = await res.json();
                        } catch (e) {
                            this.showEditModal = false;
                            this.showToast('error', 'তথ্য লোড করতে সমস্যা হয়েছে।');
                        } finally {
                            this.editLoading = false;
                        }
                    },

                    validateField(field, data, errors) {
                        delete errors[field];
                        const val = data[field];

                        if (['class_id', 'academic_year_id', 'fee_type'].includes(field) && (!val || val === '')) {
                            const messages = {
                                class_id: 'শ্রেণি নির্বাচন আবশ্যক।',
                                academic_year_id: 'শিক্ষাবর্ষ নির্বাচন আবশ্যক।',
                                fee_type: 'ফি-এর ধরন আবশ্যক।'
                            };
                            errors[field] = messages[field];
                            return false;
                        }

                        if (field === 'amount') {
                            data.amount = this.toAsciiDigits(data.amount);
                            if (data.amount === '' || data.amount === null || data.amount === undefined
                                || parseFloat(data.amount) <= 0 || isNaN(parseFloat(data.amount))) {
                                errors[field] = 'সঠিক পরিমাণ দিন।';
                                return false;
                            }
                        }

                        return true;
                    },

                    validateCreateField(field) {
                        return this.validateField(field, this.createForm, this.createErrors);
                    },

                    validateEditField(field) {
                        return this.validateField(field, this.editData, this.editErrors);
                    },

                    validateCreateForm(el) {
                        this.createAttempted = true;
                        this.createErrors = {};
                        let valid = true;
                        ['class_id', 'academic_year_id'].forEach(f => {
                            if (!this.validateCreateField(f)) valid = false;
                        });
                        if (!this.validateFeeRows()) valid = false;
                        if (valid) this.submitForm(el, 'create');
                    },

                    validateEditForm(el) {
                        this.editAttempted = true;
                        this.editErrors = {};
                        let valid = true;
                        ['class_id', 'academic_year_id'].forEach(f => {
                            if (!this.validateEditField(f)) valid = false;
                        });
                        if (!this.validateEditFeeRows()) valid = false;
                        if (valid) this.submitForm(el, 'edit');
                    },

                    async submitForm(el, mode) {
                        if (this.formSubmitting) return;
                        this.formSubmitting = true;
                        try {
                            const { ok, status, data } = await RisAdmin.submitForm(el);
                            if (status === 422 && data.errors) {
                                if (mode === 'edit') this.editErrors = { ...this.editErrors, ...data.errors };
                                else this.createErrors = { ...this.createErrors, ...data.errors };
                                return;
                            }
                            if (!ok) {
                                this.showToast('error', data.message || 'সমস্যা হয়েছে। আবার চেষ্টা করুন।');
                                return;
                            }
                            if (mode === 'edit') this.showEditModal = false;
                            else this.showCreateModal = false;
                            this.showToast('success', data.message || 'সফলভাবে সংরক্ষণ হয়েছে।');
                            RisAdmin.refreshTable();
                        } catch (e) {
                            this.showToast('error', 'সমস্যা হয়েছে। আবার চেষ্টা করুন।');
                        } finally {
                            this.formSubmitting = false;
                        }
                    }
                };
            }
        </script>
    @endsection