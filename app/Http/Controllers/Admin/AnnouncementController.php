<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Services\AnnouncementImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function index(Request $request): View
    {
        $statusFilter = $request->string('status')->toString();
        $now = now();

        $query = Announcement::query()
            ->withCount('dismissals')
            ->with('creator:id,name')
            ->orderByDesc('is_active')
            ->orderByDesc('priority')
            ->orderByDesc('id');

        if ($statusFilter === 'active') {
            $query->currentlyActive($now);
        } elseif ($statusFilter === 'scheduled') {
            $query->where('is_active', true)->where('starts_at', '>', $now);
        } elseif ($statusFilter === 'ended') {
            $query->where('is_active', true)->where('ends_at', '<', $now);
        } elseif ($statusFilter === 'inactive') {
            $query->where('is_active', false);
        }

        $announcements = $query->paginate(12)->withQueryString();

        return view('admin.announcements.index', [
            'announcements' => $announcements,
            'statusFilter' => $statusFilter,
            'roleOptions' => Announcement::ROLE_OPTIONS,
            'frequencies' => Announcement::FREQUENCIES,
            'types' => Announcement::TYPES,
            'conditions' => Announcement::CONDITIONS,
        ]);
    }

    public function create(): View
    {
        return view('admin.announcements.form', [
            'announcement' => new Announcement([
                'type' => 'info',
                'frequency' => 'once',
                'condition_type' => 'none',
                'target_roles' => ['all'],
                'priority' => 0,
                'is_active' => true,
            ]),
            'roleOptions' => Announcement::ROLE_OPTIONS,
            'frequencies' => Announcement::FREQUENCIES,
            'types' => Announcement::TYPES,
            'conditions' => Announcement::CONDITIONS,
        ]);
    }

    public function store(Request $request, AnnouncementImageService $imageService): RedirectResponse
    {
        $validated = $this->validateAnnouncement($request);

        if ($request->hasFile('image')) {
            $validated['image_path'] = $imageService->storeOptimized($request->file('image'));
        }

        $validated['created_by'] = $request->user()?->id;

        Announcement::create($validated);

        return redirect()
            ->route('admin.announcements.index')
            ->with('success', 'Pop-up informasi berhasil dibuat dan siap ditampilkan sesuai jadwal.');
    }

    public function edit(Announcement $announcement): View
    {
        return view('admin.announcements.form', [
            'announcement' => $announcement,
            'roleOptions' => Announcement::ROLE_OPTIONS,
            'frequencies' => Announcement::FREQUENCIES,
            'types' => Announcement::TYPES,
            'conditions' => Announcement::CONDITIONS,
        ]);
    }

    public function update(Request $request, Announcement $announcement, AnnouncementImageService $imageService): RedirectResponse
    {
        $validated = $this->validateAnnouncement($request);

        if ($request->boolean('remove_image') && $announcement->image_path) {
            $imageService->delete($announcement->image_path);
            $validated['image_path'] = null;
        }

        if ($request->hasFile('image')) {
            $imageService->delete($announcement->image_path);
            $validated['image_path'] = $imageService->storeOptimized($request->file('image'));
        }

        $announcement->update($validated);

        return redirect()
            ->route('admin.announcements.index')
            ->with('success', 'Pop-up informasi berhasil diperbarui.');
    }

    public function toggleActive(Announcement $announcement): RedirectResponse
    {
        $announcement->update([
            'is_active' => ! $announcement->is_active,
        ]);

        return back()->with('success', $announcement->is_active
            ? "Pop-up \"{$announcement->title}\" diaktifkan."
            : "Pop-up \"{$announcement->title}\" dinonaktifkan.");
    }

    public function destroy(Announcement $announcement, AnnouncementImageService $imageService): RedirectResponse
    {
        $imageService->delete($announcement->image_path);
        $announcement->delete();

        return redirect()
            ->route('admin.announcements.index')
            ->with('success', 'Pop-up informasi berhasil dihapus.');
    }

    private function validateAnnouncement(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'badge_label' => ['nullable', 'string', 'max:60'],
            'type' => ['required', Rule::in(array_keys(Announcement::TYPES))],
            'body' => ['required', 'string', 'max:10000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
            'cta_label' => ['nullable', 'string', 'max:80'],
            'cta_url' => ['nullable', 'string', 'max:500'],
            'target_roles' => ['required', 'array', 'min:1'],
            'target_roles.*' => [Rule::in(array_keys(Announcement::ROLE_OPTIONS))],
            'frequency' => ['required', Rule::in(array_keys(Announcement::FREQUENCIES))],
            'condition_type' => ['nullable', Rule::in(array_keys(Announcement::CONDITIONS))],
            'priority' => ['nullable', 'integer', 'min:-100', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ]);

        $roles = array_values(array_unique($data['target_roles']));
        if (in_array('all', $roles, true)) {
            $roles = ['all'];
        }

        $ctaUrl = isset($data['cta_url']) ? trim((string) $data['cta_url']) : null;
        if ($ctaUrl === '') {
            $ctaUrl = null;
        }

        return [
            'title' => trim($data['title']),
            'badge_label' => isset($data['badge_label']) && trim($data['badge_label']) !== '' ? trim($data['badge_label']) : null,
            'type' => $data['type'],
            'body' => $data['body'],
            'cta_label' => isset($data['cta_label']) && trim($data['cta_label']) !== '' ? trim($data['cta_label']) : null,
            'cta_url' => $ctaUrl,
            'target_roles' => $roles,
            'frequency' => $data['frequency'],
            'condition_type' => $data['condition_type'] ?? 'none',
            'priority' => (int) ($data['priority'] ?? 0),
            'is_active' => $request->boolean('is_active'),
            'starts_at' => $data['starts_at'] ?? null,
            'ends_at' => $data['ends_at'] ?? null,
        ];
    }
}
