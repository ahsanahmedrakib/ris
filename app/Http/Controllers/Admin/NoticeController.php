<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notice;
use App\Support\HtmlSanitizer;
use App\Support\Media;
use App\Support\XlsxExport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class NoticeController extends Controller
{
    public function index(Request $request): View
    {
        $notices = Notice::with('publisher')
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->category))
            ->when($request->filled('search'), function ($q) use ($request) {
                $q->where(function ($query) use ($request) {
                    $query->where('title', 'like', "%{$request->search}%")
                        ->orWhere('content', 'like', "%{$request->search}%");
                });
            })
            ->latest('published_at')
            ->paginate(10);

        return view('admin.notices.index', [
            'notices' => $notices,
            'categories' => Notice::CATEGORIES,
        ]);
    }

    public function create(): RedirectResponse
    {
        return redirect()->route('admin.notices.index');
    }

    public function store(Request $request): RedirectResponse
    {
        if ($request->missing('published_at')) {
            $request->merge(['published_at' => now()]);
        }

        $this->normalizeSlugInput($request);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('notices', 'slug')],
            'content' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:5120',
            'attachment' => 'nullable|file|mimes:pdf|max:10240',
            'type' => 'required|string|in:notice,event,holiday',
            'category' => 'nullable|string|in:admission,exam,holiday,general',
            'target_role' => 'nullable|string|in:admin,teacher,student,parent,all',
            'published_at' => 'nullable|date',
            'expires_at' => 'nullable|date|after_or_equal:published_at',
            'is_active' => 'boolean',
        ], [
            'title.required' => 'নোটিফিকেশনের শিরোনাম আবশ্যক।',
            'title.string' => 'শিরোনাম অবশ্যই একটি স্ট্রিং হতে হবে।',
            'type.required' => 'নোটিফিকেশনের ধরন আবশ্যক।',
            'type.in' => 'সঠিক নোটিফিকেশনের ধরন নির্বাচন করুন।',
            'category.in' => 'সঠিক নোটিফিকেশনের ক্যাটাগরি নির্বাচন করুন।',
            'slug.unique' => 'এই ঠিকানাটি (slug) ইতিমধ্যে ব্যবহার করা হয়েছে।',
            'expires_at.after_or_equal' => 'মেয়াদ শেষের তারিখ প্রকাশের তারিখের পরে হতে হবে।',
            'image.image' => 'সঠিক ছবি আপলোড করুন।',
            'image.mimes' => 'ছবির ফরম্যাট jpeg, jpg, png বা webp হতে হবে।',
            'image.max' => 'ছবির আকার ৫ এমবির বেশি হতে পারবে না।',
            'attachment.mimes' => 'সংযুক্তি অবশ্যই একটি PDF ফাইল হতে হবে।',
            'attachment.max' => 'PDF ফাইলের আকার ১০ এমবির বেশি হতে পারবে না।',
        ]);

        try {
            $validated['category'] = $validated['category'] ?? 'general';
            $validated['target_role'] = $validated['target_role'] ?? 'all';
            $validated['content'] = filled($validated['content'] ?? null)
                ? HtmlSanitizer::clean($validated['content'])
                : null;
            $validated['published_by'] = Auth::id();
            $validated['published_at'] = $validated['published_at'] ?? now();
            $validated['is_active'] = $validated['is_active'] ?? true;

            if ($request->hasFile('image')) {
                $validated['image'] = Media::storeImage($request->file('image'), 'notices');
            }

            if ($request->hasFile('attachment')) {
                $validated['attachment'] = Media::storeFile($request->file('attachment'), 'notices');
            }

            // The model assigns a serial address (notice-{id}), so an empty
            // field here means "whatever the model decides", not "no slug at all".
            if (blank($validated['slug'] ?? null)) {
                unset($validated['slug']);
            }

            Notice::create($validated);

            return redirect()->route('admin.notices.index')
                ->with('success', 'নোটিফিকেশন সফলভাবে প্রকাশিত হয়েছে।');
        } catch (\Exception $e) {
            return back()->withInput()
                ->with('error', 'নোটিফিকেশন প্রকাশ করতে সমস্যা হয়েছে। '.$e->getMessage());
        }
    }

    /**
     * The slug is optional and normalised before validation, so what is checked
     * for uniqueness is the address the visitor will actually land on rather
     * than whatever case and spacing was typed into the field. An empty field
     * becomes null rather than an empty string, because a unique index treats
     * one empty string as a value and the second blank field would be rejected.
     */
    protected function normalizeSlugInput(Request $request): void
    {
        if (! $request->has('slug')) {
            return;
        }

        $slug = Str::slug((string) $request->input('slug'));

        $request->merge(['slug' => $slug === '' ? null : $slug]);
    }

    public function show(int $id): JsonResponse
    {
        $notice = Notice::with('publisher')->findOrFail($id);

        return response()->json([
            'id' => $notice->id,
            'title' => $notice->title,
            'content' => $notice->content,
            'image' => $notice->imageUrl(),
            'attachment' => $notice->attachmentUrl(),
            'attachment_name' => $notice->attachment ? basename($notice->attachment) : null,
            'type' => $notice->type,
            'type_label' => $notice->type === 'event' ? 'অনুষ্ঠান' : ($notice->type === 'holiday' ? 'ছুটি' : 'নোটিশ'),
            'category' => $notice->category,
            'category_label' => Notice::CATEGORIES[$notice->category] ?? 'সাধারণ',
            'target_role' => $notice->target_role,
            'target_label' => $notice->target_role === 'all' ? 'সকল' : ($notice->target_role === 'teacher' ? 'শিক্ষক' : ($notice->target_role === 'parent' ? 'অভিভাবক' : ($notice->target_role === 'admin' ? 'অ্যাডমিন' : 'ছাত্র'))),
            'published_at' => $notice->published_at?->format('d/m/Y h:i A') ?? '-',
            'expires_at' => $notice->expires_at?->format('d/m/Y h:i A') ?? '-',
            'is_active' => $notice->is_active,
            'status_label' => $notice->is_active ? 'সক্রিয়' : 'নিষ্ক্রিয়',
            'publisher_name' => $notice->publisher?->name ?? '-',
            'created_at' => $notice->created_at?->format('d/m/Y h:i A'),
        ]);
    }

    public function edit(int $id): JsonResponse
    {
        $notice = Notice::findOrFail($id);

        return response()->json([
            'id' => $notice->id,
            'title' => $notice->title,
            'slug' => $notice->slug,
            'content' => $notice->content,
            'image' => $notice->imageUrl(),
            'attachment' => $notice->attachmentUrl(),
            'attachment_name' => $notice->attachment ? basename($notice->attachment) : null,
            'type' => $notice->type,
            'category' => $notice->category ?? 'general',
            'target_role' => $notice->target_role ?? 'all',
            'published_at' => $notice->published_at?->format('Y-m-d\TH:i'),
            'expires_at' => $notice->expires_at?->format('Y-m-d\TH:i'),
            'is_active' => (bool) $notice->is_active,
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $notice = Notice::findOrFail($id);

        $this->normalizeSlugInput($request);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('notices', 'slug')->ignore($notice->id)],
            'content' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:5120',
            'attachment' => 'nullable|file|mimes:pdf|max:10240',
            'remove_image' => 'nullable|boolean',
            'remove_attachment' => 'nullable|boolean',
            'type' => 'required|string|in:notice,event,holiday',
            'category' => 'nullable|string|in:admission,exam,holiday,general',
            'target_role' => 'nullable|string|in:admin,teacher,student,parent,all',
            'published_at' => 'nullable|date',
            'expires_at' => 'nullable|date|after_or_equal:published_at',
            'is_active' => 'boolean',
        ], [
            'title.required' => 'নোটিফিকেশনের শিরোনাম আবশ্যক।',
            'type.required' => 'নোটিফিকেশনের ধরন আবশ্যক।',
            'type.in' => 'সঠিক নোটিফিকেশনের ধরন নির্বাচন করুন।',
            'category.in' => 'সঠিক নোটিফিকেশনের ক্যাটাগরি নির্বাচন করুন।',
            'slug.unique' => 'এই ঠিকানাটি (slug) ইতিমধ্যে ব্যবহার করা হয়েছে।',
            'image.image' => 'সঠিক ছবি আপলোড করুন।',
            'image.mimes' => 'ছবির ফরম্যাট jpeg, jpg, png বা webp হতে হবে।',
            'image.max' => 'ছবির আকার ৫ এমবির বেশি হতে পারবে না।',
            'attachment.mimes' => 'সংযুক্তি অবশ্যই একটি PDF ফাইল হতে হবে।',
            'attachment.max' => 'PDF ফাইলের আকার ১০ এমবির বেশি হতে পারবে না।',
        ]);

        try {
            $validated['category'] = $validated['category'] ?? $notice->category ?? 'general';
            $validated['content'] = filled($validated['content'] ?? null)
                ? HtmlSanitizer::clean($validated['content'])
                : null;

            unset($validated['remove_image'], $validated['remove_attachment']);

            if ($request->hasFile('image')) {
                if ($notice->image) {
                    Storage::disk(Media::IMAGES)->delete($notice->image);
                }
                $validated['image'] = Media::storeImage($request->file('image'), 'notices');
            } elseif ($request->boolean('remove_image') && $notice->image) {
                Storage::disk(Media::IMAGES)->delete($notice->image);
                $validated['image'] = null;
            }

            if ($request->hasFile('attachment')) {
                if ($notice->attachment) {
                    Storage::disk(Media::FILES)->delete($notice->attachment);
                }
                $validated['attachment'] = Media::storeFile($request->file('attachment'), 'notices');
            } elseif ($request->boolean('remove_attachment') && $notice->attachment) {
                Storage::disk(Media::FILES)->delete($notice->attachment);
                $validated['attachment'] = null;
            }

            // A blank field leaves the published address alone. Retyping a title
            // must not invalidate a link that has already been shared.
            if (blank($validated['slug'] ?? null)) {
                unset($validated['slug']);
            }

            $notice->update($validated);

            return redirect()->route('admin.notices.index')
                ->with('success', 'নোটিফিকেশন সফলভাবে আপডেট হয়েছে।');
        } catch (\Exception $e) {
            return back()->withInput()
                ->with('error', 'নোটিফিকেশন আপডেট করতে সমস্যা হয়েছে। '.$e->getMessage());
        }
    }

    public function destroy(int $id): RedirectResponse
    {
        try {
            Notice::findOrFail($id)->delete();

            return redirect()->route('admin.notices.index')
                ->with('success', 'নোটিফিকেশন সফলভাবে মুছে ফেলা হয়েছে।');
        } catch (\Exception $e) {
            return back()
                ->with('error', 'নোটিফিকেশন মুছে ফেলতে সমস্যা হয়েছে। '.$e->getMessage());
        }
    }

    public function toggleActive(int $id): JsonResponse
    {
        $notice = Notice::findOrFail($id);
        $notice->is_active = ! $notice->is_active;
        $notice->save();

        return response()->json([
            'id' => $notice->id,
            'is_active' => $notice->is_active,
            'status_label' => $notice->is_active ? 'সক্রিয়' : 'নিষ্ক্রিয়',
        ]);
    }

    public function downloadAll(Request $request)
    {
        $notices = Notice::with('publisher')
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->category))
            ->when($request->filled('search'), function ($q) use ($request) {
                $q->where(function ($query) use ($request) {
                    $query->where('title', 'like', "%{$request->search}%")
                        ->orWhere('content', 'like', "%{$request->search}%");
                });
            })
            ->latest('published_at')
            ->get();

        $rows = $notices->map(fn ($notice, $index) => [
            $index + 1,
            $notice->title,
            Notice::CATEGORIES[$notice->category] ?? $notice->category ?? 'সাধারণ',
            $notice->type === 'event' ? 'অনুষ্ঠান' : ($notice->type === 'holiday' ? 'ছুটি' : 'নোটিশ'),
            $notice->target_role === 'all' ? 'সকল' : ($notice->target_role === 'teacher' ? 'শিক্ষক' : ($notice->target_role === 'parent' ? 'অভিভাবক' : 'ছাত্র')),
            strip_tags((string) $notice->content),
            $notice->published_at?->format('d/m/Y H:i') ?? '-',
            $notice->is_active ? 'সক্রিয়' : 'নিষ্ক্রিয়',
        ])->all();

        return XlsxExport::download(
            ['ক্রমিক', 'শিরোনাম', 'ক্যাটাগরি', 'ধরন', 'লক্ষ্য', 'বিবরণ', 'প্রকাশের তারিখ', 'স্ট্যাটাস'],
            $rows,
            'notices_'.now('Asia/Dhaka')->format('Y-m-d_H-i').'.xlsx',
        );
    }
}
