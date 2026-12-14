@extends('layouts.public')

@section('title', 'Promo Video')
@section('body_class', 'admin-workflow-page')

@section('content')
<main class="admin-content admin-workflow-content">
    <header class="admin-page-heading">
        <span class="admin-eyebrow">LANDING PAGE MEDIA</span>
        <h1>Hero <em>promo video</em></h1>
        <p>Upload a resort video or paste a YouTube, Facebook, Vimeo, or direct MP4 link. When active, guests see a "Watch Video" button on the home page.</p>
    </header>

    @if (session('status'))
        <p class="admin-request-flash is-success" role="status">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <p class="admin-request-flash is-error" role="alert">{{ $errors->first() }}</p>
    @endif

    @if ($activeVideo)
        <section class="admin-dashboard-card admin-panel admin-video-preview-card" aria-label="Current promo video preview">
            <div class="admin-panel-header">
                <div>
                    <span class="admin-panel-eyebrow">CURRENTLY LIVE</span>
                    <h2>{{ $activeVideo->title }}</h2>
                </div>
                <span class="admin-badge">{{ $activeVideo->kind === 'embed' ? 'Video link' : 'Uploaded video' }}</span>
            </div>

            @if ($activeVideo->kind === 'embed')
                <div class="admin-video-frame">
                    <iframe
                        src="{{ str_replace(['autoplay=1', 'autoplay=true'], ['autoplay=0', 'autoplay=false'], $activeVideo->src) }}"
                        title="{{ $activeVideo->title }}"
                        referrerpolicy="strict-origin-when-cross-origin"
                        allow="encrypted-media; picture-in-picture"
                        allowfullscreen
                    ></iframe>
                </div>
                <p class="admin-form-hint">If an embedded video shows unavailable, the post may be private or its owner disabled embedding—use a public link or upload an MP4 file below.</p>
            @else
                <video class="admin-video-player" controls preload="metadata">
                    <source src="{{ $activeVideo->src }}">
                    Your browser does not support video playback.
                </video>
            @endif
        </section>
    @endif

    <form class="admin-workflow-form" method="POST" enctype="multipart/form-data" action="{{ route('admin.video.update') }}">
        @csrf
        @method('PUT')

        <div class="admin-form-grid">
            <div class="admin-form-field admin-form-wide">
                <label for="title">Video title (optional)</label>
                <input id="title" name="title" value="{{ old('title', $record?->title) }}" maxlength="120" placeholder="e.g. Mitchell's Park Resort Tour">
                @error('title') <small>{{ $message }}</small> @enderror
            </div>

            <div class="admin-form-field admin-form-wide">
                <label for="video_file">Upload video file (MP4, WebM, or MOV; up to 40 MB)</label>
                <input id="video_file" type="file" name="video_file" accept="video/mp4,video/webm,video/quicktime">
                @if ($record?->video_path)
                    <p class="admin-form-hint">Current file: {{ $record->video_path }}</p>
                @endif
                @error('video_file') <small>{{ $message }}</small> @enderror
            </div>

            <div class="admin-form-field admin-form-wide">
                <label for="video_url">Or paste a video URL (YouTube, Facebook, Vimeo, or direct MP4)</label>
                <input id="video_url" type="url" name="video_url" value="{{ old('video_url', $record?->video_url) }}" maxlength="500" placeholder="https://www.facebook.com/.../videos/... or https://www.youtube.com/watch?v=...">
                <p class="admin-form-hint">Uploading a video file overrides any pasted URL, and pasting a URL replaces an uploaded file. Facebook links must be from a Public video or reel (or upload an MP4 file directly).</p>
                @error('video_url') <small>{{ $message }}</small> @enderror
            </div>

            @if ($activeVideo)
                <div class="admin-form-field admin-form-wide">
                    <label class="admin-checkbox-label">
                        <input type="checkbox" name="remove_video" value="1">
                        Remove promo video (hides "Watch Video" on the home page)
                    </label>
                </div>
            @endif
        </div>

        <div class="admin-form-actions">
            <button class="admin-primary-link" type="submit">Save promo video</button>
            <a class="admin-secondary-link" href="{{ route('admin.dashboard') }}">Back to dashboard</a>
        </div>
    </form>
</main>
@endsection
