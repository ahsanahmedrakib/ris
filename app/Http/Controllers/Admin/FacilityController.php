<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Support\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class FacilityController extends Controller
{
    public function index(Request $request): View
    {
        $query = Facility::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, [10, 25, 50, 100], true)) {
            $perPage = 10;
        }

        $facilities = $query->orderBy('sort_order')->orderBy('title')->paginate($perPage)->withQueryString();

        return view('admin.facilities.index', ['facilities' => $facilities]);
    }

    public function create(): RedirectResponse
    {
        return redirect()->route('admin.facilities.index');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->rules(), $this->messages());

        try {
            Facility::create([
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'image' => Media::storeImage($request->file('image'), 'facilities'),
                'sort_order' => $validated['sort_order'] ?? 0,
                'is_active' => $validated['is_active'] ?? true,
            ]);

            return redirect()->route('admin.facilities.index')
                ->with('success', 'সুবিধা সফলভাবে যোগ করা হয়েছে।');
        } catch (\Exception $e) {
            return back()->withInput()
                ->with('error', 'সুবিধা যোগ করতে সমস্যা হয়েছে। '.$e->getMessage());
        }
    }

    public function show(int $id): JsonResponse
    {
        $facility = Facility::findOrFail($id);

        return response()->json($this->payload($facility) + [
            'created_at' => $facility->created_at->format('d/m/Y h:i A'),
        ]);
    }

    public function edit(int $id): JsonResponse
    {
        return response()->json($this->payload(Facility::findOrFail($id)));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $facility = Facility::findOrFail($id);

        $validated = $request->validate($this->rules(false), $this->messages());

        try {
            if ($request->hasFile('image')) {
                if ($facility->image) {
                    Storage::disk('public')->delete($facility->image);
                }

                $validated['image'] = Media::storeImage($request->file('image'), 'facilities');
            }

            if ($request->boolean('remove_image')) {
                if ($facility->image) {
                    Storage::disk('public')->delete($facility->image);
                }
                $validated['image'] = null;
            }

            $validated['is_active'] = $validated['is_active'] ?? $facility->is_active;
            $facility->update($validated);

            return redirect()->route('admin.facilities.index')
                ->with('success', 'সুবিধা সফলভাবে আপডেট হয়েছে।');
        } catch (\Exception $e) {
            return back()->withInput()
                ->with('error', 'সুবিধা আপডেট করতে সমস্যা হয়েছে। '.$e->getMessage());
        }
    }

    public function toggleActive(int $id): JsonResponse
    {
        $facility = Facility::findOrFail($id);
        $facility->is_active = ! $facility->is_active;
        $facility->save();

        return response()->json([
            'id' => $facility->id,
            'is_active' => $facility->is_active,
            'status_label' => $facility->is_active ? 'সক্রিয়' : 'নিষ্ক্রিয়',
        ]);
    }

    public function destroy(int $id): RedirectResponse
    {
        Facility::findOrFail($id)->delete();

        return redirect()->route('admin.facilities.index')
            ->with('success', 'সুবিধা সফলভাবে মুছে ফেলা হয়েছে।');
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(bool $requireImage = true): array
    {
        return [
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'image' => ($requireImage ? 'required' : 'nullable').'|image|mimes:jpeg,jpg,png,webp|max:5120',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function messages(): array
    {
        return [
            'title.required' => 'শিরোনাম আবশ্যক।',
            'image.required' => 'ছবি আবশ্যক।',
            'image.image' => 'সঠিক ছবি আপলোড করুন।',
            'image.mimes' => 'ছবির ফরম্যাট jpeg, jpg, png বা webp হতে হবে।',
            'image.max' => 'ছবির আকার ৫ এমবির বেশি হতে পারবে না।',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Facility $facility): array
    {
        return [
            'id' => $facility->id,
            'title' => $facility->title,
            'description' => $facility->description,
            'image' => $facility->image ? Media::images()->url($facility->image) : null,
            'sort_order' => (string) $facility->sort_order,
            'is_active' => $facility->is_active,
            'status_label' => $facility->is_active ? 'সক্রিয়' : 'নিষ্ক্রিয়',
        ];
    }
}
