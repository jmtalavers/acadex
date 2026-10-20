<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Announcements\NotifyCampusAnnouncement;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CampusAnnouncement;
use App\Models\CampusAnnouncementImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class CampusAnnouncementController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['all', 'live', 'scheduled', 'ended'])],
            'category' => ['nullable', 'string', 'max:40'],
        ]);
        $search = trim($filters['search'] ?? '');
        $status = $filters['status'] ?? 'all';
        $category = $filters['category'] ?? '';
        $query = CampusAnnouncement::query()->with('images')
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query->whereLike('title', '%'.$search.'%')->orWhereLike('body', '%'.$search.'%')))
            ->when($category !== '', fn ($query) => $query->where('category', $category))
            ->when($status === 'scheduled', fn ($query) => $query->where('published_at', '>', now()))
            ->when($status === 'live', fn ($query) => $query->where('published_at', '<=', now())->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now())))
            ->when($status === 'ended', fn ($query) => $query->whereNotNull('expires_at')->where('expires_at', '<=', now()));

        return Inertia::render('admin/announcements', [
            'announcements' => $query->orderByDesc('published_at')->orderByDesc('id')->paginate(12)->withQueryString()->through(fn (CampusAnnouncement $post): array => $this->present($post)),
            'filters' => ['search' => $search, 'status' => $status, 'category' => $category],
            'categories' => CampusAnnouncement::query()->distinct()->orderBy('category')->pluck('category')->values(),
        ]);
    }

    public function store(Request $request, NotifyCampusAnnouncement $notifier): RedirectResponse
    {
        $this->normalizeDateTimes($request);
        $data = $this->validatePost($request);
        $announcement = DB::transaction(function () use ($data, $request): CampusAnnouncement {
            $post = CampusAnnouncement::query()->create([
                'title' => trim($data['title']), 'body' => trim($data['body']),
                'category' => trim($data['category']),
                'published_at' => Carbon::parse($data['starts_at'], 'UTC'),
                'expires_at' => Carbon::parse($data['ends_at'], 'UTC'),
            ]);
            $this->storeImages($post, $request);
            AuditLog::record($request->user(), 'campus.announcement_published', 'announcement', 'School Administrator scheduled an Acadex-wide announcement.', ['announcement_id' => $post->id, 'starts_at' => $post->published_at, 'ends_at' => $post->expires_at]);

            return $post;
        });

        $notifier->handle($announcement);

        Inertia::flash('toast', ['type' => 'success', 'message' => $announcement->published_at->isFuture() ? 'Acadex announcement scheduled. It will appear at its start time.' : 'Acadex announcement published for all portal users.']);

        return back();
    }

    public function update(Request $request, CampusAnnouncement $announcement, NotifyCampusAnnouncement $notifier): RedirectResponse
    {
        $this->normalizeDateTimes($request);
        $data = $this->validatePost($request, creating: false);
        if ($announcement->images()->count() + count($request->file('images', [])) > 5) {
            throw ValidationException::withMessages(['images' => 'An announcement can have up to five photos.']);
        }

        $before = $announcement->only(['title', 'body', 'category', 'published_at', 'expires_at']);
        $start = Carbon::parse($data['starts_at'], 'UTC');
        $end = isset($data['ends_at']) && $data['ends_at'] !== '' ? Carbon::parse($data['ends_at'], 'UTC') : null;
        if ($announcement->published_at?->equalTo($start) !== true && $start->isPast()) {
            throw ValidationException::withMessages(['starts_at' => 'The start time must be now or later.']);
        }
        if ($end !== null && $announcement->expires_at?->equalTo($end) !== true && $end->isPast()) {
            throw ValidationException::withMessages(['ends_at' => 'The end time must be in the future.']);
        }
        $attributes = [
            'title' => trim($data['title']), 'body' => trim($data['body']),
            'category' => trim($data['category']), 'published_at' => $start, 'expires_at' => $end,
        ];
        if ($start->isFuture() && $announcement->published_at?->ne($start)) {
            $attributes['notification_sent_at'] = null;
        }
        $announcement->update([
            ...$attributes,
        ]);
        $this->storeImages($announcement, $request);
        AuditLog::record($request->user(), 'campus.announcement_updated', 'announcement', 'School Administrator updated an Acadex-wide announcement.', [
            'announcement_id' => $announcement->id, 'before' => $before,
            'after' => $announcement->only(['title', 'body', 'category', 'published_at', 'expires_at']),
        ]);
        $notifier->handle($announcement);

        return back()->with('success', 'Acadex announcement updated.');
    }

    public function destroy(Request $request, CampusAnnouncement $announcement): RedirectResponse
    {
        $imagePaths = $announcement->images()->pluck('path')->all();
        $deletedAnnouncement = $announcement->only(['id', 'title', 'category', 'published_at', 'expires_at']);

        DB::transaction(function () use ($request, $announcement, $imagePaths, $deletedAnnouncement): void {
            AuditLog::record($request->user(), 'campus.announcement_deleted', 'announcement', 'School Administrator deleted an Acadex-wide announcement.', [
                'announcement' => $deletedAnnouncement,
                'image_count' => count($imagePaths),
            ]);
            $announcement->delete();
        });

        Storage::disk('local')->delete($imagePaths);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Acadex announcement deleted.']);

        return back();
    }

    private function validatePost(Request $request, bool $creating = true): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'body' => ['required', 'string', 'min:3', 'max:10000'],
            'category' => ['required', 'string', 'max:40'],
            'starts_at' => ['required', 'date', ...($creating ? ['after_or_equal:now'] : [])],
            'ends_at' => [$creating ? 'required' : 'nullable', 'date', 'after:starts_at'],
            'images' => ['sometimes', 'array', 'max:5'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);
    }

    private function normalizeDateTimes(Request $request): void
    {
        foreach (['starts_at', 'ends_at'] as $field) {
            $value = $request->input($field);
            if (! is_string($value) || trim($value) === '') {
                continue;
            }

            try {
                $request->merge([$field => Carbon::parse($value, 'Asia/Manila')->utc()->format('Y-m-d H:i:s')]);
            } catch (Throwable) {
                // Leave malformed input for Laravel's date validation response.
            }
        }
    }

    private function storeImages(CampusAnnouncement $announcement, Request $request): void
    {
        $position = $announcement->images()->count();
        foreach ($request->file('images', []) as $index => $file) {
            $path = $file->store('campus-announcements/'.$announcement->id, 'local');
            $announcement->images()->create(['path' => $path, 'alt_text' => $announcement->title, 'position' => $position + $index]);
        }
    }

    /** @return array<string, mixed> */
    private function present(CampusAnnouncement $announcement): array
    {
        return [
            'id' => $announcement->id, 'title' => $announcement->title, 'body' => $announcement->body,
            'category' => $announcement->category, 'published_at' => $announcement->published_at?->timezone('Asia/Manila')->format('M j, Y · g:i A'),
            'starts_at' => $announcement->published_at?->timezone('Asia/Manila')->format('Y-m-d\TH:i'),
            'ends_at' => $announcement->expires_at?->timezone('Asia/Manila')->format('Y-m-d\TH:i'),
            'ends_at_label' => $announcement->expires_at?->timezone('Asia/Manila')->format('M j, Y · g:i A'),
            'scheduled' => $announcement->published_at?->isFuture() ?? false,
            'status' => $announcement->published_at?->isFuture() ? 'scheduled' : ($announcement->expires_at?->isPast() ? 'ended' : 'live'),
            'images' => $announcement->images->map(fn (CampusAnnouncementImage $image): array => ['id' => $image->id, 'url' => route('campus-announcement-images.show', $image), 'alt' => $image->alt_text ?? $announcement->title])->all(),
        ];
    }
}
