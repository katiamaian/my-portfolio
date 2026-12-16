<?php

namespace App\Http\Controllers;

use App\Support\SiteVideo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminVideoController extends Controller
{
    public function edit(): View
    {
        return view('admin.video.edit', [
            'record' => DB::table('site_videos')->orderByDesc('id')->first(),
            'activeVideo' => SiteVideo::current(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:120'],
            'video_file' => ['nullable', 'file', 'mimetypes:video/mp4,video/webm,video/quicktime', 'max:40960'],
            'video_url' => ['nullable', 'url:http,https', 'max:500'],
            'remove_video' => ['sometimes', 'boolean'],
        ], [
            'video_file.mimetypes' => 'Upload an MP4, WebM, or MOV video file.',
            'video_file.max' => 'The video file must not be larger than 40 MB.',
        ]);

        $current = DB::table('site_videos')->orderByDesc('id')->first();
        $removeVideo = $request->boolean('remove_video');
        $hasFile = $request->hasFile('video_file');
        $videoUrl = isset($validated['video_url']) ? trim($validated['video_url']) : null;
        if ($videoUrl === '') {
            $videoUrl = null;
        }

        if (! $removeVideo && ! $hasFile && $videoUrl === null && ($current === null || ! $current->video_path)) {
            throw ValidationException::withMessages([
                'video_file' => 'Upload a video file or enter a video URL.',
            ]);
        }

        $videoPath = $current->video_path ?? null;

        if ($removeVideo) {
            $this->deleteUploadedVideo($videoPath);
            $videoPath = null;
            $videoUrl = null;
        }

        if ($hasFile) {
            $directory = public_path('uploads/videos');
            if (! is_dir($directory) && ! mkdir($directory, 0755, true) && ! is_dir($directory)) {
                throw new \RuntimeException('The video upload directory could not be created.');
            }

            $file = $request->file('video_file');
            $filename = $file->hashName();
            $file->move($directory, $filename);

            $this->deleteUploadedVideo($videoPath);
            $videoPath = 'uploads/videos/'.$filename;
            $videoUrl = null;
        } elseif ($videoUrl !== null && $videoPath !== null && ! $removeVideo) {
            // Switching to an external URL replaces the previously uploaded local file.
            $this->deleteUploadedVideo($videoPath);
            $videoPath = null;
        }

        $now = now();
        $payload = [
            'title' => isset($validated['title']) && trim($validated['title']) !== '' ? trim($validated['title']) : null,
            'video_path' => $videoPath,
            'video_url' => $videoUrl,
            'updated_by' => $request->user()->id,
            'updated_at' => $now,
        ];

        if ($current === null) {
            DB::table('site_videos')->insert(array_merge($payload, ['created_at' => $now]));
        } else {
            DB::table('site_videos')->where('id', $current->id)->update($payload);
        }

        $message = $removeVideo
            ? 'Landing page promo video removed.'
            : 'Landing page promo video updated.';

        return redirect()
            ->route('admin.video.edit')
            ->with('status', $message);
    }

    private function deleteUploadedVideo(?string $relativePath): void
    {
        if (! \is_string($relativePath) || $relativePath === '') {
            return;
        }

        $fullPath = public_path($relativePath);
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }
}
