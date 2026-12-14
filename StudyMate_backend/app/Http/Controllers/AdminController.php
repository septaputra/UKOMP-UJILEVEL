<?php

namespace App\Http\Controllers;

use App\Models\News;
use App\Models\Video;
use App\Models\VideoSubject;
use App\Models\Banner;
use App\Models\Bimbel;
use App\Models\User;
use App\Models\ActivityLog;
use App\Services\ArticleMetadataService;
use App\Services\YouTubeMetadataService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdminController extends Controller
{
    protected function seedIfNeeded(Request $request)
    {
        $request->session()->forget('banners');

        $bimbels = $request->session()->get('bimbels', []);
        $purgedBimbels = array_values(array_filter(
            is_array($bimbels) ? $bimbels : [],
            function (array $item): bool {
                $name = mb_strtolower(trim((string) ($item['nama'] ?? $item['name'] ?? '')), 'UTF-8');

                return !in_array($name, ['ganesha operation', 'les pak ahmad'], true);
            }
        ));

        if ($purgedBimbels !== $bimbels) {
            $request->session()->put('bimbels', $purgedBimbels);
        }

        if (!(bool) $request->session()->get('bimbel_restore_complete', false)) {
            $request->session()->put('bimbel_restore_complete', true);
        }
        if (!$request->session()->has('bimbels')) {
            $request->session()->put('bimbels', []);
        }

        if (!$request->session()->has('users')) {
            $users = [
                ['id'=>1,'nama'=>'Admin','email'=>'admin@example.com','role'=>'admin','foto'=>'https://i.pravatar.cc/120?img=12','status'=>'aktif','provider'=>'email','joined'=>'2025-12-10'],
                ['id'=>2,'nama'=>'Siswa A','email'=>'siswa.a@example.com','role'=>'student','foto'=>'https://i.pravatar.cc/120?img=32','status'=>'aktif','provider'=>'google','joined'=>'2026-01-03'],
                ['id'=>3,'nama'=>'Guru B','email'=>'guru.b@example.com','role'=>'teacher','foto'=>'https://i.pravatar.cc/120?img=45','status'=>'aktif','provider'=>'email','joined'=>'2026-01-20'],
            ];
            $request->session()->put('users', $users);
        }

        $users = $request->session()->get('users', []);
        foreach ($users as &$user) {
            $user = array_intersect_key($user, array_flip([
                'id',
                'nama',
                'email',
                'role',
                'foto',
                'status',
                'provider',
                'joined',
            ]));

            if (($user['status'] ?? null) !== 'aktif') {
                $user['status'] = 'aktif';
            }
        }
        unset($user);
        $request->session()->put('users', $users);

        if (!$request->session()->has('app')) {
            $request->session()->put('app', ['name'=>'StudyMate','version'=>'0.1.0','dark'=>false]);
        }
    }

    public function loginForm(Request $request)
    {
        $isLogged = $request->session()->get('dummy_admin_authenticated') || $request->session()->get('is_logged');

        if ($isLogged) {
            return redirect('/dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ], [
            'email.required' => __('auth.email_required'),
            'email.email' => __('auth.email_invalid'),
            'password.required' => __('auth.password_required'),
        ]);

        $email = trim((string) $request->input('email'));
        $password = trim((string) $request->input('password'));

        if ($email === '' || $password === '') {
            return redirect('/login')->withErrors([
                'email' => __('auth.credentials_invalid'),
            ]);
        }

        $locale = $request->session()->get('locale', 'id');
        $bimbels = $request->session()->get('bimbels', []);
        $bimbelRestoreComplete = $request->session()->get('bimbel_restore_complete', false);
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->put('locale', $locale);
        $request->session()->put('bimbels', $bimbels);
        $request->session()->put('bimbel_restore_complete', $bimbelRestoreComplete);
        $request->session()->put('dummy_admin_authenticated', true);
        $request->session()->put('dummy_admin_email', $email);
        $request->session()->put('admin_name', 'Admin');

        $this->recordActivity('Admin berhasil login.');
        $this->seedIfNeeded($request);

        return redirect('/dashboard');
    }

    public function logout(Request $request)
    {
        if ($request->session()->get('dummy_admin_authenticated') || $request->session()->get('is_logged')) {
            $this->recordActivity('Admin berhasil logout.');
        }

        $locale = $request->session()->get('locale', 'id');
        $bimbels = $request->session()->get('bimbels', []);
        $bimbelRestoreComplete = $request->session()->get('bimbel_restore_complete', false);
        $request->session()->forget([
            'dummy_admin_authenticated',
            'dummy_admin_email',
            'admin_name',
            'is_logged',
            'admin_name',
            'admin_email',
        ]);
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->put('locale', $locale);
        $request->session()->put('bimbels', $bimbels);
        $request->session()->put('bimbel_restore_complete', $bimbelRestoreComplete);

        return redirect('/login');
    }

    public function dashboard(Request $request)
    {
        $this->seedIfNeeded($request);
        $activities = ActivityLog::query()
            ->latest('created_at')
            ->limit(4)
            ->get();
        $activityCount = ActivityLog::count();

        $weekStart = now()->startOfWeek(\Illuminate\Support\Carbon::MONDAY);
        $weekEnd = $weekStart->copy()->addWeek();
        $dailyActivityCounts = DB::table('activity_logs')
            ->selectRaw('DATE(created_at) as activity_date, COUNT(*) as activity_count')
            ->where('created_at', '>=', $weekStart)
            ->where('created_at', '<', $weekEnd)
            ->groupBy('activity_date')
            ->pluck('activity_count', 'activity_date');

        $chartDataByDay = [
            'Mon' => 0,
            'Tue' => 0,
            'Wed' => 0,
            'Thu' => 0,
            'Fri' => 0,
            'Sat' => 0,
            'Sun' => 0,
        ];

        foreach ($dailyActivityCounts as $date => $count) {
            $day = \Illuminate\Support\Carbon::parse($date)->format('D');
            if (array_key_exists($day, $chartDataByDay)) {
                $chartDataByDay[$day] = (int) $count;
            }
        }

        $stats = [
            'total_user' => User::query()->whereNull('deleted_at')->count(),
            'user_aktif' => User::query()->whereNull('deleted_at')->where('status', 'active')->count(),
            'banner' => Schema::hasTable('banners') ? Banner::where('status', 'published')->count() : 0,
            'berita' => $this->newsCount(),
            'video' => Schema::hasTable('videos') ? Video::count() : 0,
            'tempat_bimbel' => Schema::hasTable('bimbels') ? Bimbel::count() : 0,
        ];

        $chartData = array_values($chartDataByDay);

        return view('dashboard.index', compact('activities', 'activityCount', 'stats', 'chartData'));
    }

    public function allActivityLogs()
    {
        $activities = ActivityLog::query()
            ->latest('created_at')
            ->get();

        return response()->json([
            'count' => $activities->count(),
            'html' => view('dashboard._activity-list', compact('activities'))->render(),
        ]);
    }

    private function recordActivity(string $description): ActivityLog
    {
        return ActivityLog::create(['description' => mb_substr($description, 0, 255)]);
    }

    // Users
    public function users(Request $request)
    {
        $this->seedIfNeeded($request);
        $users = collect($request->session()->get('users', []))
            ->map(function (array $user) {
                $user['joined_formatted'] = \Illuminate\Support\Carbon::parse($user['joined'])
                    ->locale(app()->getLocale())
                    ->translatedFormat(app()->getLocale() === 'id' ? 'd F Y' : 'F j, Y');

                return $user;
            })
            ->all();

        return view('users.index', compact('users'));
    }

    private function normalizeBannerTarget(Request $request, string $type, ?int $targetId, ?string $targetUrl): array
    {
        $type = $type ?: 'none';
        $targetId = $targetId !== null && $targetId > 0 ? $targetId : null;
        $targetUrl = is_string($targetUrl) ? trim($targetUrl) : null;

        if ($type === 'none') {
            return ['target_type' => 'none', 'target_id' => null, 'target_url' => null];
        }

        if ($type === 'internal') {
            $routes = ['dashboard', 'schedule', 'notes', 'pomodoro', 'user', 'progress', 'news_list', 'learning_videos', 'tutoring_list'];
            if (!$targetUrl || !in_array($targetUrl, $routes, true)) {
                throw new \RuntimeException(__('banners.internal_target_missing'));
            }
            return ['target_type' => 'internal', 'target_id' => null, 'target_url' => $targetUrl];
        }

        if ($type === 'news') {
            if (!$targetId || !News::whereKey($targetId)->where('status', 'published')->exists()) {
                throw new \RuntimeException(__('banners.news_target_missing'));
            }
            return ['target_type' => 'news', 'target_id' => $targetId, 'target_url' => null];
        }

        if ($type === 'video') {
            if (!$targetId || !Video::whereKey($targetId)->where('status', 'published')->exists()) {
                throw new \RuntimeException(__('banners.video_target_missing'));
            }
            return ['target_type' => 'video', 'target_id' => $targetId, 'target_url' => null];
        }

        if ($type === 'bimbel') {
            $bimbelExists = Bimbel::query()
                ->whereKey($targetId)
                ->where('status', 'published')
                ->exists();

            if (!$targetId || !$bimbelExists) {
                throw new \RuntimeException(__('banners.tutoring_target_missing'));
            }
            return ['target_type' => 'bimbel', 'target_id' => $targetId, 'target_url' => null];
        }

        if ($type === 'external') {
            $parts = parse_url($targetUrl ?: '');
            $scheme = strtolower((string) ($parts['scheme'] ?? ''));
            $host = (string) ($parts['host'] ?? '');
            if (!in_array($scheme, ['http', 'https'], true) || $host === '' || filter_var($targetUrl, FILTER_VALIDATE_URL) === false) {
                throw new \RuntimeException(__('banners.external_target_invalid'));
            }
            return ['target_type' => 'external', 'target_id' => null, 'target_url' => $targetUrl];
        }

        throw new \RuntimeException(__('banners.target_type_invalid'));
    }

    public function bannersAdd(Request $request)
    {
        $data = $request->validate([
            'judul' => 'required|string|max:255',
            'image' => 'required|image|mimes:jpg,jpeg,png|max:2048',
            'posisi' => 'required|in:Home Hero,Popup',
            'status' => 'required|in:aktif,draft',
            'urutan' => 'required|integer|min:1',
            'target_type' => 'nullable|in:none,internal,news,video,bimbel,external',
            'target_id' => 'nullable|integer',
            'target_url' => 'nullable|string|max:2048',
        ], [
            'judul.required' => __('validation.required', ['attribute' => __('banners.banner_title')]),
            'image.required' => __('validation.required', ['attribute' => __('banners.image')]),
            'posisi.required' => __('validation.required', ['attribute' => __('banners.position')]),
            'status.required' => __('validation.required', ['attribute' => __('common.status')]),
            'urutan.required' => __('validation.required', ['attribute' => __('banners.order')]),
        ]);

        try {
            $target = $this->normalizeBannerTarget(
                $request,
                $data['target_type'] ?? 'none',
                $data['target_id'] ?? null,
                $data['target_url'] ?? null
            );
        } catch (\RuntimeException $exception) {
            return back()->withErrors(['target_type' => $exception->getMessage()])->withInput();
        }

        try {
            $imagePath = $request->file('image')->store('banners', 'public');
            if (!$imagePath) {
                Log::error('Banner image storage failed', ['operation' => 'create']);
                return back()->withErrors(['image' => __('banners.image_store_failed')])->withInput();
            }

            DB::transaction(function () use ($data, $target, $imagePath): void {
                $banner = Banner::create([
                    'title' => trim($data['judul']),
                    'image_path' => $imagePath,
                    'position' => $data['posisi'],
                    'status' => $data['status'] === 'aktif' ? 'published' : 'draft',
                    'display_order' => (int) $data['urutan'],
                    'target_type' => $target['target_type'],
                    'target_id' => $target['target_id'],
                    'target_url' => $target['target_url'],
                ]);
                $this->recordActivity('Banner "'.$banner->title.'" berhasil ditambahkan.');
            });
        } catch (\Throwable $exception) {
            if (isset($imagePath)) {
                if (!Storage::disk('public')->delete($imagePath)) {
                    Log::warning('Failed to remove banner image after creation rollback', ['operation' => 'create']);
                }
            }
            Log::error('Banner creation failed', ['exception' => $exception]);
            return back()->withErrors(['image' => __('banners.save_failed')])->withInput();
        }

        return redirect()->route('banners', ['notification' => __('banners.created')])->with('success', __('banners.created'));
    }

    public function bannersEdit(Request $request)
    {
        $data = $request->validate([
            'id' => 'required|integer',
            'judul' => 'required|string|max:255',
            'image' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'remove_image' => 'sometimes|boolean',
            'posisi' => 'required|in:Home Hero,Popup',
            'status' => 'required|in:aktif,draft',
            'urutan' => 'required|integer|min:1',
            'target_type' => 'nullable|in:none,internal,news,video,bimbel,external',
            'target_id' => 'nullable|integer',
            'target_url' => 'nullable|string|max:2048',
        ]);

        try {
            $target = $this->normalizeBannerTarget(
                $request,
                $data['target_type'] ?? 'none',
                $data['target_id'] ?? null,
                $data['target_url'] ?? null
            );
        } catch (\RuntimeException $exception) {
            return back()->withErrors(['target_type' => $exception->getMessage()])->withInput();
        }

        $banner = Banner::findOrFail($data['id']);
        $oldImagePath = $banner->image_path;
        $newImagePath = null;
        $removeExistingImage = $request->boolean('remove_image');

        try {
            if ($request->hasFile('image')) {
                $newImagePath = $request->file('image')->store('banners', 'public');
                if (!$newImagePath) {
                    Log::error('Banner image storage failed', ['operation' => 'update', 'banner_id' => $banner->id]);
                    return back()->withErrors(['image' => __('banners.image_store_failed')])->withInput();
                }
            }

            $statusChanged = $banner->status !== ($data['status'] === 'aktif' ? 'published' : 'draft');
            DB::transaction(function () use ($banner, $data, $target, $newImagePath, $removeExistingImage, $statusChanged): void {
                $banner->update([
                    'title' => trim($data['judul']),
                    'image_path' => $newImagePath ?: ($removeExistingImage ? '' : $banner->image_path),
                    'position' => $data['posisi'],
                    'status' => $data['status'] === 'aktif' ? 'published' : 'draft',
                    'display_order' => (int) $data['urutan'],
                    'target_type' => $target['target_type'],
                    'target_id' => $target['target_id'],
                    'target_url' => $target['target_url'],
                ]);
                $description = $statusChanged
                    ? 'Status Banner "'.$banner->title.'" diubah menjadi '.($banner->status === 'published' ? 'Aktif' : 'Draft').'.'
                    : 'Banner "'.$banner->title.'" berhasil diperbarui.';
                $this->recordActivity($description);
            });
        } catch (\Throwable $exception) {
            if ($newImagePath) {
                if (!Storage::disk('public')->delete($newImagePath)) {
                    Log::warning('Failed to remove banner image after update rollback', ['banner_id' => $banner->id]);
                }
            }
            Log::error('Banner update failed', ['banner_id' => $banner->id, 'exception' => $exception]);
            return back()->withErrors(['image' => __('banners.update_failed')])->withInput();
        }

        if (($newImagePath || $removeExistingImage) && str_starts_with($oldImagePath, 'banners/')) {
            if (!Storage::disk('public')->delete($oldImagePath)) {
                Log::warning('Failed to remove replaced banner image', ['banner_id' => $banner->id]);
            }
        }

        return redirect()->route('banners', ['notification' => __('banners.updated')])->with('success', __('banners.updated'));
    }

    public function bannersDelete(Request $request)
    {
        $request->validate(['id' => 'required|integer']);
        $banner = Banner::findOrFail($request->integer('id'));
        DB::transaction(function () use ($banner): void {
            $banner->delete();
            $this->recordActivity('Banner "'.$banner->title.'" berhasil dihapus.');
        });
        return redirect()->route('banners', ['notification' => __('banners.deleted')])->with('success', __('banners.deleted'));
    }

    public function beritaAdd(Request $request, ArticleMetadataService $metadata)
    {
        $data = $request->validate([
            'status' => 'required|in:published,draft',
            'source_url' => 'required|url|max:2048',
            'article_title' => 'required|string|max:255',
            'thumbnail_url' => 'nullable|string|max:2048',
        ], [
            'status.required' => __('validation.required', ['attribute' => __('news.status')]),
            'article_title.required' => 'Judul asli berita wajib diisi.',
        ]);

        try {
            $sourceUrl = $metadata->normalizeUrl($data['source_url']);
            $hash = hash('sha256', $sourceUrl);
            if (News::where('source_url_hash', $hash)->exists()) {
                return back()->withErrors(['source_url' => __('news.duplicate')])->withInput();
            }
            $sourceName = parse_url($sourceUrl, PHP_URL_HOST);
            DB::transaction(function () use ($data, $sourceUrl, $hash, $sourceName): void {
                $news = News::create(array_merge($data, [
                    'title' => trim($data['article_title']),
                    'article_title' => trim($data['article_title']),
                    'source_url' => $sourceUrl,
                    'source_url_hash' => $hash,
                    'source_name' => $sourceName ?: null,
                    'thumbnail_url' => !empty($data['thumbnail_url']) ? $data['thumbnail_url'] : ArticleMetadataService::DEFAULT_THUMBNAIL,
                ]));
                $this->recordActivity('Berita "'.$news->article_title.'" berhasil ditambahkan.');
            });
        } catch (\RuntimeException $exception) {
            return back()->withErrors(['source_url' => $exception->getMessage()])->withInput();
        } catch (QueryException $exception) {
            if ($exception->getCode() === '23000') {
                return back()->withErrors(['source_url' => __('news.duplicate')])->withInput();
            }
            throw $exception;
        }

        return redirect()->route('berita', ['notification' => __('news.created')])->with('success', __('news.created'));
    }

    public function beritaEdit(Request $request, ArticleMetadataService $metadata)
    {
        $data = $request->validate([
            'id' => 'required|integer',
            'status' => 'required|in:published,draft',
            'source_url' => 'required|url|max:2048',
            'article_title' => 'required|string|max:255',
            'thumbnail_url' => 'nullable|string|max:2048',
        ]);

        $news = News::findOrFail($data['id']);
        try {
            $sourceUrl = $metadata->normalizeUrl($data['source_url']);
        } catch (\RuntimeException $exception) {
            return back()->withErrors(['source_url' => $exception->getMessage()])->withInput();
        }
        $hash = hash('sha256', $sourceUrl);
        if (News::where('source_url_hash', $hash)->where('id', '<>', $news->id)->exists()) {
            return back()->withErrors(['source_url' => __('news.duplicate')])->withInput();
        }

        $changes = [
            'title' => trim($data['article_title']),
            'article_title' => trim($data['article_title']),
            'status' => $data['status'],
            'source_url' => $sourceUrl,
            'source_url_hash' => $hash,
        ];
        if (!empty($data['thumbnail_url'])) {
            $changes['thumbnail_url'] = $data['thumbnail_url'];
        } elseif ($hash !== $news->source_url_hash) {
            $changes['thumbnail_url'] = ArticleMetadataService::DEFAULT_THUMBNAIL;
        }
        DB::transaction(function () use ($news, $changes): void {
            $news->update($changes);
            $this->recordActivity('Berita "'.$news->article_title.'" berhasil diperbarui.');
        });
        return redirect()->route('berita', ['notification' => __('news.updated')])->with('success', __('news.updated'));
    }

    public function beritaDelete(Request $request)
    {
        $request->validate(['id' => 'required|integer']);
        $news = News::findOrFail($request->integer('id'));
        DB::transaction(function () use ($news): void {
            $news->delete();
            $this->recordActivity('Berita "'.$news->article_title.'" berhasil dihapus.');
        });
        return redirect()->route('berita', ['notification' => __('news.deleted')])->with('success', __('news.deleted'));
    }

    public function beritaPreview(Request $request, ArticleMetadataService $metadata)
    {
        $data = $request->validate(['source_url' => 'required|url|max:2048']);

        try {
            $preview = $metadata->fetch($data['source_url']);
            if (!$preview['success']) {
                return response()->json([
                    'success' => false,
                    'title' => '',
                    'thumbnail_url' => $preview['thumbnail_url'] ?? ArticleMetadataService::DEFAULT_THUMBNAIL,
                    'message' => __('news.title_load_failed'),
                ], 200);
            }

            return response()->json($preview);
        } catch (\RuntimeException $exception) {
            return response()->json([
                'success' => false,
                'title' => '',
                'thumbnail_url' => ArticleMetadataService::DEFAULT_THUMBNAIL,
                'message' => __('news.metadata_failed'),
            ], 422);
        }
    }

    public function videosAdd(Request $request, YouTubeMetadataService $youtube)
    {
        $data = $request->validate([
            'judul' => 'required|string|max:255',
            'jenjang' => 'required|in:SD,SMP,SMA,SMK,Kuliah',
            'mapel' => 'required|string|max:100',
            'youtube' => 'required|string|max:2048',
            'youtube_title' => 'required|string|max:255',
            'status' => 'required|in:draft,published',
        ], [
            'judul.required' => __('validation.required', ['attribute' => __('videos.headline')]),
            'jenjang.required' => __('validation.required', ['attribute' => __('videos.level')]),
            'mapel.required' => __('validation.required', ['attribute' => __('videos.subject')]),
        ]);

        try {
            $normalized = $youtube->normalizeUrl($data['youtube']);
            $videoId = $youtube->videoId($normalized);
            if (Video::where('youtube_video_id', $videoId)->exists()) {
                return back()->withErrors(['youtube' => __('videos.duplicate_video')])->withInput();
            }
            DB::transaction(function () use ($data, $normalized, $videoId) {
                $video = Video::create([
                    'title' => trim($data['judul']),
                    'youtube_title' => trim($data['youtube_title']),
                    'youtube_url' => $normalized,
                    'youtube_video_id' => $videoId,
                    'education_level' => $data['jenjang'] === 'Kuliah' ? 'Universitas' : $data['jenjang'],
                    'thumbnail_url' => 'https://i.ytimg.com/vi/' . $videoId . '/hqdefault.jpg',
                    'status' => $data['status'],
                    'availability_status' => 'available',
                ]);
                VideoSubject::create([
                    'video_id' => $video->id,
                    'subject' => trim($data['mapel']),
                    'subject_normalized' => mb_strtolower(trim($data['mapel'])),
                ]);
                $this->recordActivity('Materi video "'.$video->title.'" berhasil ditambahkan.');
            });
        } catch (\RuntimeException $exception) {
            return back()->withErrors(['youtube' => __('videos.url_error')])->withInput();
        }

        return redirect()->route('videos', ['notification' => __('videos.created')])->with('success', __('videos.created'));
    }

    public function videosEdit(Request $request, YouTubeMetadataService $youtube)
    {
        $data = $request->validate([
            'id' => 'required|integer',
            'judul' => 'required|string|max:255',
            'jenjang' => 'required|in:SD,SMP,SMA,SMK,Kuliah',
            'mapel' => 'required|string|max:100',
            'youtube' => 'required|string|max:2048',
            'youtube_title' => 'required|string|max:255',
            'status' => 'required|in:draft,published',
        ]);

        $video = Video::with('subject')->findOrFail($data['id']);
        try {
            $normalized = $youtube->normalizeUrl($data['youtube']);
            $videoId = $youtube->videoId($normalized);
            if ($videoId !== $video->youtube_video_id && Video::where('youtube_video_id', $videoId)->where('id', '<>', $video->id)->exists()) {
                return back()->withErrors(['youtube' => __('videos.duplicate_video')])->withInput();
            }
            DB::transaction(function () use ($data, $video, $normalized, $videoId) {
                $video->update([
                    'title' => trim($data['judul']),
                    'youtube_title' => trim($data['youtube_title']),
                    'status' => $data['status'],
                    'education_level' => $data['jenjang'] === 'Kuliah' ? 'Universitas' : $data['jenjang'],
                    ...($videoId !== $video->youtube_video_id ? [
                        'youtube_url' => $normalized,
                        'youtube_video_id' => $videoId,
                        'thumbnail_url' => 'https://i.ytimg.com/vi/' . $videoId . '/hqdefault.jpg',
                        'availability_status' => 'available',
                    ] : []),
                ]);
                $video->subject()->updateOrCreate(
                    ['video_id' => $video->id],
                    ['subject' => trim($data['mapel']), 'subject_normalized' => mb_strtolower(trim($data['mapel']))]
                );
                $this->recordActivity('Materi video "'.$video->title.'" berhasil diperbarui.');
            });
        } catch (\RuntimeException $exception) {
            return back()->withErrors(['youtube' => __('videos.url_error')])->withInput();
        }
        return redirect()->route('videos', ['notification' => __('videos.updated')])->with('success', __('videos.updated'));
    }

    public function videosDelete(Request $request)
    {
        $request->validate(['id' => 'required|integer']);
        $video = Video::findOrFail($request->integer('id'));
        DB::transaction(function () use ($video): void {
            $video->delete();
            $this->recordActivity('Materi video "'.$video->title.'" berhasil dihapus.');
        });
        return redirect()->route('videos', ['notification' => __('videos.deleted')])->with('success', __('videos.deleted'));
    }

    public function videosPreview(Request $request, YouTubeMetadataService $youtube)
    {
        $data = $request->validate(['youtube' => 'required|string|max:2048']);
        try {
            $normalized = $youtube->normalizeUrl($data['youtube']);
            $videoId = $youtube->videoId($normalized);
            $title = $youtube->fetchTitle($normalized);
            return response()->json([
                'success' => $title !== null,
                'video_id' => $videoId,
                'title' => $title ?: '',
                'youtube_title' => $title ?: '',
                'youtube_video_id' => $videoId,
                'thumbnail_url' => 'https://i.ytimg.com/vi/' . $videoId . '/hqdefault.jpg',
                'youtube_url' => $normalized,
                'message' => $title !== null
                    ? __('videos.title_loaded')
                    : __('videos.title_load_failed'),
            ]);
        } catch (\RuntimeException $exception) {
            $thumbnailUrl = YouTubeMetadataService::DEFAULT_THUMBNAIL;
            try {
                $normalized = $youtube->normalizeUrl($data['youtube']);
                $videoId = $youtube->videoId($normalized);
                $thumbnailUrl = 'https://i.ytimg.com/vi/' . $videoId . '/hqdefault.jpg';
            } catch (\RuntimeException) {
            }
            return response()->json([
                'success' => false,
                'title' => '',
                'youtube_title' => '',
                'thumbnail_url' => $thumbnailUrl,
                'message' => __('videos.title_load_failed'),
            ], 200);
        }
    }

    public function bimbelAdd(Request $request)
    {
        $data = $this->validateBimbelData($request);
        $this->assertUniqueBimbelIdentity($data);

        $bimbel = DB::transaction(function () use ($data): Bimbel {
            $bimbel = new Bimbel();
            $bimbel->id = $this->nextAvailableBimbelId();
            $this->fillBimbel($bimbel, $data);
            $bimbel->save();
            $this->syncBimbelEducationLevels($bimbel, $data['jenjang']);

            return $bimbel;
        });
        $this->recordActivity('Tempat bimbel "'.$bimbel->name.'" berhasil ditambahkan.');

        return redirect()->route('bimbel', ['notification' => __('tutoring.created')])->with('success', __('tutoring.created'));
    }

    public function bimbelEdit(Request $request)
    {
        $bimbel = Bimbel::findOrFail($request->integer('id'));
        $data = $this->validateBimbelData($request);
        $this->assertUniqueBimbelIdentity($data, $bimbel);

        DB::transaction(function () use ($bimbel, $data): void {
            $this->fillBimbel($bimbel, $data);
            $bimbel->save();
            $this->syncBimbelEducationLevels($bimbel, $data['jenjang']);
        });

        $this->recordActivity('Tempat bimbel "'.$bimbel->name.'" berhasil diperbarui.');
        return redirect()->route('bimbel', ['notification' => __('tutoring.updated')])->with('success', __('tutoring.updated'));
    }

    public function bimbelDelete(Request $request)
    {
        $request->validate(['id' => 'required|integer']);
        $bimbel = Bimbel::findOrFail($request->integer('id'));
        $name = $bimbel->name;
        $bimbel->delete();
        $this->recordActivity('Tempat bimbel "'.$name.'" berhasil dihapus.');
        return redirect()->route('bimbel', ['notification' => __('tutoring.deleted')])->with('success', __('tutoring.deleted'));
    }

    private function validateBimbelData(Request $request): array
    {
        $data = $request->validate([
            'nama' => 'required|string|max:255',
            'alamat' => 'required|string|max:255',
            'kota' => 'required|string|max:100',
            'provinsi' => 'required|string|max:100',
            'deskripsi' => 'required|string',
            'kontak' => ['required', 'string', 'max:30', 'regex:/\\d/'],
            'category' => 'required|in:offline,online,hybrid',
            'status' => 'required|in:draft,published',
            'maps' => 'nullable|url',
            'website' => 'nullable|url|max:255',
            'logo_path' => ['nullable', 'string', 'max:3000000', function (string $attribute, mixed $value, \Closure $fail): void {
                if ($value === null || $value === '') return;
                if (preg_match('/^https?:\\/\\//i', $value) === 1) {
                    if (strlen($value) > 255) $fail('URL logo terlalu panjang.');
                    return;
                }
                if (preg_match('/^data:image\\/((jpeg)|(jpg)|(png));base64,/i', $value) !== 1) {
                    $fail('Format gambar logo hanya mendukung JPG, JPEG, atau PNG.');
                }
            }],
            'poster_path' => ['required', 'string', 'max:3000000', function (string $attribute, mixed $value, \Closure $fail): void {
                if (preg_match('/^https?:\\/\\//i', $value) === 1) {
                    if (strlen($value) > 255) $fail('URL poster terlalu panjang.');
                    return;
                }
                if (preg_match('/^data:image\\/((jpeg)|(jpg)|(png));base64,/i', $value) !== 1) {
                    $fail('Format gambar poster hanya mendukung JPG, JPEG, atau PNG.');
                }
            }],
            'jenjang' => 'required|in:SD,SMP,SMA,SMK,Kuliah,SD-SMP,SMP-SMA,SD-SMA',
            'minimum_price' => 'nullable|integer|min:0',
            'maximum_price' => 'nullable|integer|min:0',
        ], [
            'nama.required' => __('validation.required', ['attribute' => __('tutoring.institution_name')]),
            'alamat.required' => __('validation.required', ['attribute' => __('tutoring.address')]),
            'kota.required' => __('validation.required', ['attribute' => __('tutoring.city')]),
            'provinsi.required' => __('validation.required', ['attribute' => __('tutoring.province')]),
            'deskripsi.required' => __('validation.required', ['attribute' => __('tutoring.description_label')]),
            'kontak.required' => __('validation.required', ['attribute' => __('tutoring.contact')]),
            'category.required' => __('validation.required', ['attribute' => __('tutoring.modality')]),
            'jenjang.required' => __('validation.required', ['attribute' => __('tutoring.level')]),
            'status.required' => __('validation.required', ['attribute' => __('tutoring.status')]),
        ]);

        if (
            isset($data['minimum_price'], $data['maximum_price'])
            && $data['maximum_price'] < $data['minimum_price']
        ) {
            throw ValidationException::withMessages([
                'maximum_price' => 'Biaya maksimum harus lebih besar atau sama dengan biaya minimum.',
            ]);
        }

        return $data;
    }

    private function assertUniqueBimbelIdentity(array $data, ?Bimbel $bimbel = null): void
    {
        $name = Str::of($data['nama'])->lower()->squish()->toString();
        $phone = preg_replace('/\\D+/', '', $data['kontak']);
        $duplicate = DB::table('bimbels')
            ->where('name_normalized', $name)
            ->where('phone_normalized', $phone)
            ->when($bimbel !== null, fn ($query) => $query->where('id', '!=', $bimbel->id))
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'kontak' => 'Tempat bimbel dengan nama dan nomor kontak tersebut sudah tersedia.',
            ]);
        }
    }

    private function nextAvailableBimbelId(): int
    {
        $id = (int) Bimbel::withTrashed()->max('id') + 1;
        $hasBannerTargets = Schema::hasTable('banners') && Schema::hasColumn('banners', 'target_type');
        while (
            $hasBannerTargets
            && Banner::query()->where('target_type', 'bimbel')->where('target_id', $id)->exists()
        ) {
            $id++;
        }

        return $id;
    }

    private function fillBimbel(Bimbel $bimbel, array $data): void
    {
        $bimbel->fill([
            'name' => trim($data['nama']),
            'name_normalized' => Str::of($data['nama'])->lower()->squish()->toString(),
            'phone' => trim($data['kontak']),
            'phone_normalized' => preg_replace('/\\D+/', '', $data['kontak']),
            'category' => $data['category'],
            'description' => trim($data['deskripsi']),
            'logo_path' => $this->storeBimbelImage($data['logo_path'] ?? null, 'logos'),
            'poster_path' => $this->storeBimbelImage($data['poster_path'], 'posters'),
            'province' => trim($data['provinsi']),
            'city' => trim($data['kota']),
            'address' => trim($data['alamat']),
            'website_url' => $data['website'] ?? null,
            'google_maps_url' => $data['maps'] ?? null,
            'minimum_price' => $data['minimum_price'] ?? null,
            'maximum_price' => $data['maximum_price'] ?? null,
            'status' => $data['status'],
        ]);
    }

    private function syncBimbelEducationLevels(Bimbel $bimbel, string $levelSelection): void
    {
        $levels = $this->expandBimbelEducationLevelSelection($levelSelection);

        $bimbel->educationLevels()->delete();
        foreach (array_unique($levels) as $level) {
            $bimbel->educationLevels()->create(['education_level' => $level]);
        }
    }

    private function expandBimbelEducationLevelSelection(string $levelSelection): array
    {
        return match ($levelSelection) {
            'SD-SMP' => ['SD', 'SMP'],
            'SMP-SMA' => ['SMP', 'SMA'],
            'SD-SMA' => ['SD', 'SMP', 'SMA'],
            'Kuliah' => ['Universitas'],
            default => [$levelSelection],
        };
    }

    private function storeBimbelImage(?string $value, string $type): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        if (preg_match('/^https?:\\/\\//i', $value) === 1) {
            $path = parse_url($value, PHP_URL_PATH) ?: '';
            if (str_starts_with($path, '/storage/')) {
                return substr($path, strlen('/storage/'));
            }

            return $value;
        }

        if (preg_match('/^data:image\\/(jpeg|jpg|png);base64,([A-Za-z0-9+\\/=]+)$/i', $value, $matches) !== 1) {
            throw ValidationException::withMessages([
                $type === 'logos' ? 'logo_path' : 'poster_path' => 'Format gambar tidak valid.',
            ]);
        }

        $contents = base64_decode($matches[2], true);
        $image = $contents === false ? false : getimagesizefromstring($contents);
        if ($contents === false || strlen($contents) > 2 * 1024 * 1024 || $image === false) {
            throw ValidationException::withMessages([
                $type === 'logos' ? 'logo_path' : 'poster_path' => 'Gambar tidak valid atau melebihi 2 MB.',
            ]);
        }

        if (!in_array($image['mime'] ?? '', ['image/jpeg', 'image/png'], true)) {
            throw ValidationException::withMessages([
                $type === 'logos' ? 'logo_path' : 'poster_path' => 'Format gambar hanya mendukung JPG, JPEG, atau PNG.',
            ]);
        }

        $extension = ($image['mime'] ?? '') === 'image/jpeg' ? 'jpg' : 'png';
        $path = 'bimbels/'.$type.'/'.Str::uuid().'.'.$extension;
        if (!Storage::disk('public')->put($path, $contents)) {
            throw new \RuntimeException('Gambar bimbel gagal disimpan ke disk publik.');
        }

        return $path;
    }

    public function bimbelRegencies(string $provinceCode)
    {
        $response = Http::acceptJson()
            ->timeout(10)
            ->get('https://wilayah.id/api/regencies/' . $provinceCode . '.json');

        if (!$response->successful() || !is_array($response->json('data'))) {
            return response()->json(['message' => __('tutoring.region_load_error')], 502);
        }

        return response()->json(['data' => $response->json('data')]);
    }

    public function banners(Request $request)
    {
        $this->seedIfNeeded($request);
        if (!Schema::hasTable('banners')) {
            return view('banner.index', [
                'items' => collect(),
                'totalCount' => 0,
                'newsOptions' => collect(),
                'videoOptions' => collect(),
                'bimbelOptions' => $this->bimbelOptions($request),
            ]);
        }
        $query = Banner::query()->orderBy('display_order')->orderBy('id');

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where('title', 'like', '%' . $search . '%');
        }
        if ($request->filled('status')) {
            $status = $request->string('status')->toString();
            $query->where('status', $status === 'aktif' ? 'published' : 'draft');
        }
        if ($request->filled('posisi')) {
            $position = $request->string('posisi')->toString();
            if (in_array($position, ['Home Hero', 'Popup'], true)) {
                $query->where('position', $position);
            }
        }

        $items = $query->get()->map(fn (Banner $banner): array => [
            'id' => $banner->id,
            'judul' => $banner->title,
            'image' => str_starts_with($banner->image_path, 'banners/')
                ? '/storage/'.$banner->image_path
                : $banner->image_path,
            'posisi' => $banner->position,
            'status' => $banner->status === 'published' ? 'aktif' : 'draft',
            'urutan' => $banner->display_order,
            'target_type' => $banner->target_type ?: 'none',
            'target_id' => $banner->target_id,
            'target_url' => $banner->target_url,
        ]);

        if ($request->boolean('live') || $request->ajax()) {
            return response()->json([
                'html' => view('banner._cards', ['items' => $items])->render(),
                'count' => $items->count(),
                'total' => Banner::count(),
            ]);
        }

        return view('banner.index', [
            'items' => $items,
            'totalCount' => Banner::count(),
            'newsOptions' => Schema::hasTable('news') ? News::where('status', 'published')->orderBy('article_title')->get(['id', 'article_title', 'title']) : collect(),
            'videoOptions' => Schema::hasTable('videos') ? Video::where('status', 'published')->orderBy('youtube_title')->get(['id', 'title', 'youtube_title']) : collect(),
            'bimbelOptions' => $this->bimbelOptions($request),
        ]);
    }

    private function bimbelOptions(Request $request): \Illuminate\Support\Collection
    {
        return Bimbel::query()
            ->where('status', 'published')
            ->orderBy('name')
            ->get(['id', 'name'])
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    }

    public function berita(Request $request)
    {
        if (!Schema::hasTable('news')) {
            return view('berita.index', [
                'items' => collect(),
                'totalCount' => 0,
                'categories' => ['Pendidikan', 'Teknologi', 'Kurikulum', 'Beasiswa', 'Tips Belajar', 'UTBK dan SNBT', 'Umum'],
            ]);
        }

        $query = News::query()->latest('id');
        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($builder) use ($search) {
                $builder->where('title', 'like', '%' . $search . '%')
                    ->orWhere('article_title', 'like', '%' . $search . '%');
            });
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        return view('berita.index', [
            'items' => $query->get(),
            'totalCount' => News::count(),
        ]);
    }

    private function newsCount(): int
    {
        return Schema::hasTable('news') ? News::count() : 0;
    }

    public function videos(Request $request)
    {
        if (!Schema::hasTable('videos')) {
            return view('video.index', ['items' => collect(), 'totalCount' => 0, 'levels' => ['SD', 'SMP', 'SMA', 'SMK', 'Kuliah'], 'subjects' => collect()]);
        }
        $query = Video::with('subject')->latest('videos.id');
        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($builder) use ($search) {
                $builder->where('videos.title', 'like', '%' . $search . '%')
                    ->orWhere('videos.youtube_title', 'like', '%' . $search . '%');
            });
        }
        if ($request->filled('jenjang')) {
            $query->where('education_level', $request->string('jenjang')->toString() === 'Kuliah' ? 'Universitas' : $request->string('jenjang')->toString());
        }
        if ($request->filled('status')) {
            $query->where('videos.status', $request->string('status')->toString());
        }
        $items = $query->get();
        return view('video.index', [
            'items' => $items,
            'totalCount' => Video::count(),
            'levels' => ['SD', 'SMP', 'SMA', 'SMK', 'Kuliah'],
            'subjects' => VideoSubject::query()->select('subject')->distinct()->orderBy('subject')->pluck('subject'),
        ]);
    }

    public function bimbel(Request $request)
    {
        $this->seedIfNeeded($request);
        $allItems = Bimbel::query()
            ->with('educationLevels')
            ->orderBy('name')
            ->get()
            ->map(fn (Bimbel $bimbel): array => $this->bimbelAdminItem($bimbel));
        $legacyItems = collect($request->session()->get('bimbels', []))
            ->map(fn (array $item): array => [
                'id' => $item['id'] ?? null,
                'nama' => $item['nama'] ?? $item['name'] ?? __('tutoring.unnamed_legacy'),
                'alamat' => $item['alamat'] ?? $item['address'] ?? '',
                'kota' => $item['kota'] ?? $item['city'] ?? '',
                'provinsi' => $item['provinsi'] ?? $item['province'] ?? '',
                'deskripsi' => $item['deskripsi'] ?? $item['description'] ?? '',
                'kontak' => $item['kontak'] ?? $item['phone'] ?? '',
                'jenjang' => $item['jenjang'] ?? '',
                'maps' => $item['maps'] ?? $item['google_maps_url'] ?? '',
                'website' => $item['website'] ?? $item['website_url'] ?? '',
                'has_legacy_image' => !empty($item['logo_path']) || !empty($item['poster_path']) ||
                    !empty($item['logo']) || !empty($item['poster']),
            ])
            ->values();
        $search = trim($request->string('search')->toString());
        $jenjang = $request->string('jenjang')->toString();
        $provinsi = $request->string('provinsi')->toString();
        $kota = $request->string('kota')->toString();

        $searchTerms = array_values(array_filter(preg_split('/\s+/u', mb_strtolower($search, 'UTF-8')) ?: []));
        $selectedLevels = $jenjang === '' ? [] : $this->expandBimbelEducationLevelSelection($jenjang);
        sort($selectedLevels);
        $items = $allItems->filter(function (array $item) use ($searchTerms, $jenjang, $selectedLevels, $provinsi, $kota): bool {
            $searchable = implode(' ', [
                $item['nama'] ?? '',
                $item['alamat'] ?? '',
                $item['deskripsi'] ?? '',
                $item['provinsi'] ?? '',
                $item['kota'] ?? '',
                $item['jenjang'] ?? '',
                $item['kontak'] ?? '',
                $item['category'] ?? '',
            ]);
            $searchable = mb_strtolower($searchable, 'UTF-8');
            $searchMatches = collect($searchTerms)->every(fn (string $term): bool => str_contains($searchable, $term));
            $itemLevels = array_map(
                fn (string $level): string => $level === 'Kuliah' ? 'Universitas' : $level,
                $item['education_levels'] ?? []
            );
            sort($itemLevels);

            return ($searchMatches)
                && (!$jenjang || $itemLevels === $selectedLevels)
                && (!$provinsi || ($item['provinsi'] ?? '') === $provinsi)
                && (!$kota || ($item['kota'] ?? '') === $kota);
        })->values();

        if ($request->boolean('live') || $request->ajax()) {
            $html = view('bimbel._cards', [
                'items' => $items,
                'isLiveSearch' => true,
                'hasActiveFilters' => $search !== '' || $jenjang !== '' || $provinsi !== '' || $kota !== '',
            ])->render();

            return response()->json([
                'html' => $html,
                'count' => $items->count(),
                'total' => $allItems->count(),
            ]);
        }

        return view('bimbel.index', [
            'items' => $items,
            'totalCount' => $allItems->count(),
            'legacyItems' => $legacyItems,
            'levels' => ['SD', 'SMP', 'SMA', 'SMK', 'Kuliah', 'SD-SMP', 'SMP-SMA', 'SD-SMA'],
            'provinces' => array_column(config('indonesian_regions.provinces'), 'name'),
        ]);
    }

    private function bimbelAdminItem(Bimbel $bimbel): array
    {
        $levels = $bimbel->educationLevels
            ->pluck('education_level')
            ->map(fn (string $level): string => $level === 'Universitas' ? 'Kuliah' : $level)
            ->values()
            ->all();

        return [
            'id' => $bimbel->id,
            'nama' => $bimbel->name,
            'alamat' => $bimbel->address,
            'kota' => $bimbel->city,
            'provinsi' => $bimbel->province,
            'deskripsi' => $bimbel->description,
            'kontak' => $bimbel->phone,
            'category' => $bimbel->category,
            'jenjang' => implode('-', $levels),
            'education_levels' => $levels,
            'maps' => $bimbel->google_maps_url,
            'website' => $bimbel->website_url,
            'logo_path' => $this->bimbelAdminImageUrl($bimbel->logo_path),
            'poster_path' => $this->bimbelAdminImageUrl($bimbel->poster_path),
            'minimum_price' => $bimbel->minimum_price,
            'maximum_price' => $bimbel->maximum_price,
            'status' => $bimbel->status,
        ];
    }

    private function bimbelAdminImageUrl(?string $path): ?string
    {
        if ($path === null || trim($path) === '') {
            return null;
        }

        if (preg_match('/^https?:\\/\\//i', $path) === 1) {
            return $path;
        }

        return url('/storage/'.ltrim($path, '/'));
    }

    // Settings
    public function settings(Request $request)
    {
        $this->seedIfNeeded($request);
        $app = $request->session()->get('app', []);
        return view('settings.index', compact('app'));
    }

    public function toggleDark(Request $request)
    {
        $app = $request->session()->get('app', ['dark'=>false]);
        $app['dark'] = !$app['dark'];
        $request->session()->put('app', $app);
        return redirect()->back();
    }

    public function resetData(Request $request)
    {
        $request->session()->forget(['users','app','banners','berita','videos']);
        $request->session()->put('bimbel_restore_complete', true);
        $this->seedIfNeeded($request);
        return redirect()->back()->with('success', __('settings.reset_success'));
    }
}
