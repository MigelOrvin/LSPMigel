<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class AnnouncementController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => 'nullable|string|max:255',
            'status' => 'nullable|in:all,draft,published'
        ]);

        $search = trim($validated['search'] ?? '');
        $status = $validated['status'] ?? 'all';

        $totalAnnouncements = Announcement::count();

        $publishedAnnouncements = Announcement::published()
            ->count();

        $draftAnnouncements = Announcement::where(
            'status', 'draft'
        )->count();

        $announcements = Announcement::with('author')

            ->when($search !== '', function ($query) use ($search) {

                $query->where(function ($query) use ($search) {

                    $query->where(
                        'title',
                        'like',
                        '%' . $search . '%'
                    )->orWhere(
                        'content',
                        'like',
                        '%' . $search . '%'
                    );

                });
            })

            ->when($status !== 'all', function ($query) use ($status) {

                $query->where('status', $status);

            })

            ->latest()
            ->orderByDesc('id')
            ->paginate(6)
            ->withQueryString();

        return view('admin.announcements.index', compact(
            'announcements',
            'search',
            'status',
            'totalAnnouncements',
            'publishedAnnouncements',
            'draftAnnouncements'
        ));
    }

    public function create()
    {
        return view('admin.announcements.form', [
            'announcement' => new Announcement()
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validateAnnouncement($request);

        $imagePath = null;
        $videoPath = null;

        try {

            if ($request->hasFile('image')) {

                $imagePath = $this->storeMedia(
                    $request,
                    'image',
                    'announcements/images'
                );
            }

            if ($request->hasFile('video')) {

                $videoPath = $this->storeMedia(
                    $request,
                    'video',
                    'announcements/videos'
                );
            }

            Announcement::create([
                'user_id' => $request->user()->id,
                'title' => $validated['title'],
                'content' => $validated['content'],
                'image' => $imagePath,
                'video' => $videoPath,
                'status' => $validated['status'],
                'published_at' =>
                    $validated['status'] === 'published'
                        ? now()
                        : null
            ]);

        } catch (Throwable $exception) {

            $this->deleteMedia($imagePath);
            $this->deleteMedia($videoPath);

            throw $exception;
        }

        return redirect()
            ->route('admin.announcements.index')
            ->with('success', 'Pengumuman berhasil dibuat.');
    }

    public function show(Announcement $announcement)
    {
        $announcement->load('author');

        return view('announcements.show', [
            'announcement' => $announcement,
            'isAdmin' => true
        ]);
    }

    public function edit(Announcement $announcement)
    {
        return view(
            'admin.announcements.form',
            compact('announcement')
        );
    }

    public function update(
        Request $request,
        Announcement $announcement
    ) {

        $validated = $this->validateAnnouncement($request);

        $oldImage = $announcement->image;
        $oldVideo = $announcement->video;

        $newImage = $oldImage;
        $newVideo = $oldVideo;

        $uploadedImage = null;
        $uploadedVideo = null;

        try {

            // Update image
            if ($request->hasFile('image')) {

                $uploadedImage = $this->storeMedia(
                    $request,
                    'image',
                    'announcements/images'
                );

                $newImage = $uploadedImage;

            } elseif ($request->boolean('remove_image')) {

                $newImage = null;
            }

            // Update video
            if ($request->hasFile('video')) {

                $uploadedVideo = $this->storeMedia(
                    $request,
                    'video',
                    'announcements/videos'
                );

                $newVideo = $uploadedVideo;

            } elseif ($request->boolean('remove_video')) {

                $newVideo = null;
            }

            $publishedAt = $validated['status'] === 'published'
                ? ($announcement->published_at ?? now())
                : null;

            $announcement->update([
                'title' => $validated['title'],
                'content' => $validated['content'],
                'image' => $newImage,
                'video' => $newVideo,
                'status' => $validated['status'],
                'published_at' => $publishedAt
            ]);

        } catch (Throwable $exception) {

            $this->deleteMedia($uploadedImage);
            $this->deleteMedia($uploadedVideo);

            throw $exception;
        }

        // Delete old media after successful update
        if ($oldImage && $oldImage !== $newImage) {

            $this->deleteMedia($oldImage);
        }

        if ($oldVideo && $oldVideo !== $newVideo) {

            $this->deleteMedia($oldVideo);
        }

        return redirect()
            ->route('admin.announcements.index')
            ->with('success', 'Pengumuman berhasil diperbarui.');
    }

    public function destroy(Announcement $announcement)
    {
        $image = $announcement->image;
        $video = $announcement->video;

        $announcement->delete();

        $this->deleteMedia($image);
        $this->deleteMedia($video);

        return redirect()
            ->route('admin.announcements.index')
            ->with('success', 'Pengumuman berhasil dihapus.');
    }

    private function validateAnnouncement(
        Request $request
    ): array {

        return $request->validate([

            'title' => 'required|string|max:150',

            'content' => 'required|string|max:10000',

            'status' => 'required|in:draft,published',

            'image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048'
            ],

            'video' => [
                'nullable',
                'file',
                'mimes:mp4',
                'max:20480'
            ],

            'remove_image' => 'nullable|boolean',

            'remove_video' => 'nullable|boolean'

        ], [

            'title.required' =>
                'Judul pengumuman wajib diisi.',

            'title.max' =>
                'Judul maksimal 150 karakter.',

            'content.required' =>
                'Isi pengumuman wajib diisi.',

            'content.max' =>
                'Isi pengumuman maksimal 10.000 karakter.',

            'status.required' =>
                'Status publikasi wajib dipilih.',

            'image.image' =>
                'File harus berupa gambar.',

            'image.mimes' =>
                'Format gambar harus JPG, PNG, atau WEBP.',

            'image.max' =>
                'Ukuran gambar maksimal 2 MB.',

            'image.uploaded' =>
                'Gambar gagal diunggah.',

            'video.file' =>
                'File video tidak valid.',

            'video.mimes' =>
                'Format video harus MP4.',

            'video.max' =>
                'Ukuran video maksimal 20 MB.',

            'video.uploaded' =>
                'Video gagal diunggah. Periksa batas upload server.'

        ]);
    }

    private function storeMedia(
        Request $request,
        string $field,
        string $directory
    ): string {

        $path = $request->file($field)->store(
            $directory,
            'public'
        );

        if (!$path) {

            throw new RuntimeException(
                'Gagal menyimpan file ' . $field
            );
        }

        return $path;
    }

    private function deleteMedia(?string $path): void
    {
        if (!$path) {
            return;
        }

        try {

            if (!Storage::disk('public')->delete($path)) {

                report(new RuntimeException(
                    'Gagal menghapus media: ' . $path
                ));
            }

        } catch (Throwable $exception) {

            report($exception);
        }
    }
}
