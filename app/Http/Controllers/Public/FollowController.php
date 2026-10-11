<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Event;
use App\Models\Mosque;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FollowController extends Controller
{
    /**
     * Toggle follow/unfollow a mosque for authenticated user.
     */
    public function toggle(Request $request, Mosque $mosque): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user, 401);

        $isFollowed = $user->followedMosques()->where('mosque_id', $mosque->id)->exists();

        if ($isFollowed) {
            $user->followedMosques()->detach($mosque->id);
            $following = false;
            $message = "Berhenti mengikuti {$mosque->name}.";
        } else {
            $user->followedMosques()->attach($mosque->id);
            $following = true;
            $message = "Berhasil mengikuti {$mosque->name}.";
        }

        if ($request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'following' => $following,
                'message' => $message,
                'followers_count' => $mosque->followers()->count(),
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Display unified feed for jamaah from followed mosques.
     */
    public function feed(Request $request): Response
    {
        $user = $request->user();
        $followedMosqueIds = $user ? $user->followedMosques()->pluck('mosques.id')->toArray() : [];

        // If no mosques followed, fallback to all active mosques
        if (empty($followedMosqueIds)) {
            $activeMosque = Mosque::where('is_active', true)->first();
            $targetMosqueIds = $activeMosque ? [$activeMosque->id] : [];
        } else {
            $targetMosqueIds = $followedMosqueIds;
        }

        $events = Event::query()
            ->with('mosque:id,name,slug')
            ->whereIn('mosque_id', $targetMosqueIds)
            ->where('status', 'published')
            ->where('is_public', true)
            ->where('start_at', '>=', now()->subDays(1))
            ->orderBy('start_at')
            ->take(10)
            ->get();

        $announcements = Announcement::query()
            ->with('mosque:id,name,slug')
            ->whereIn('mosque_id', $targetMosqueIds)
            ->where('status', 'published')
            ->where('is_public', true)
            ->latest('published_at')
            ->take(15)
            ->get();

        $followedMosques = $user ? $user->followedMosques()->select(['mosques.id', 'name', 'slug', 'address'])->get() : [];
        $recommendedMosques = Mosque::where('is_active', true)
            ->whereNotIn('id', $followedMosqueIds)
            ->take(5)
            ->get(['id', 'name', 'slug', 'address']);

        return Inertia::render('Public/Feed', [
            'events' => $events,
            'announcements' => $announcements,
            'followedMosques' => $followedMosques,
            'recommendedMosques' => $recommendedMosques,
        ]);
    }

    /**
     * Explore mosques directory.
     */
    public function explore(Request $request): Response
    {
        $user = $request->user();
        $followedMosqueIds = $user ? $user->followedMosques()->pluck('mosques.id')->toArray() : [];

        $query = Mosque::where('is_active', true);

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('address', 'like', "%{$search}%");
            });
        }

        $mosques = $query->withCount('followers')
            ->orderByDesc('followers_count')
            ->paginate(12)
            ->through(fn (Mosque $m) => [
                'id' => $m->id,
                'name' => $m->name,
                'slug' => $m->slug,
                'address' => $m->address,
                'phone' => $m->phone,
                'logo_url' => $m->logo_url,
                'followers_count' => $m->followers_count,
                'is_following' => in_array($m->id, $followedMosqueIds),
            ]);

        return Inertia::render('Public/Explore', [
            'mosques' => $mosques,
            'filters' => $request->only(['search']),
        ]);
    }
}
