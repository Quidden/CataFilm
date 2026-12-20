<?php

namespace App\Http\Controllers;

use App\Models\Genre;
use App\Models\User;
use App\Models\UserMovieList;
use App\Services\Analytics\UserMovieStatsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request, string $username, UserMovieStatsService $statsService): View
    {
        $user = User::where('username', $username)->first();
        abort_if($user === null, 404);

        $isOwner = Auth::check() && Auth::id() === $user->getKey();

        $movieEntries = $user->movieLists()
            ->with('movie.genres')
            ->latest('updated_at')
            ->get();

        $tabCounts = [
            'planned' => $movieEntries->where('status', UserMovieList::STATUS_PLAN_TO_WATCH)->count(),
            'watching' => $movieEntries->where('status', UserMovieList::STATUS_WATCHING)->count(),
            'completed' => $movieEntries->where('status', UserMovieList::STATUS_COMPLETED)->count(),
            'dropped' => $movieEntries->where('status', UserMovieList::STATUS_DROPPED)->count(),
        ];

        $availableGenres = Genre::whereHas('movies.listEntries', fn ($query) =>
            $query->where('user_id', $user->getKey())
        )
            ->orderBy('name')
            ->get();

        $rawSort = (string) $request->query('sort', 'recent');
        $movieSort = in_array($rawSort, ['recent', 'rating'], true) ? $rawSort : 'recent';

        $rawGenreId = filter_var($request->query('genre'), FILTER_VALIDATE_INT);
        $selectedGenreId = ($rawGenreId !== false && $availableGenres->contains('id', $rawGenreId))
            ? $rawGenreId
            : null;

        $filteredQuery = UserMovieList::query()
            ->where('user_id', $user->getKey())
            ->with('movie.genres');

        if ($selectedGenreId !== null) {
            $filteredQuery->byGenre($selectedGenreId);
        }

        if ($movieSort === 'rating') {
            $filteredQuery->highestRated();
        } else {
            $filteredQuery->latest('updated_at');
        }

        $filteredEntries = $filteredQuery->get();

        $groupedMovies = [
            'planned' => $filteredEntries->where('status', UserMovieList::STATUS_PLAN_TO_WATCH)->values(),
            'watching' => $filteredEntries->where('status', UserMovieList::STATUS_WATCHING)->values(),
            'completed' => $filteredEntries->where('status', UserMovieList::STATUS_COMPLETED)->values(),
            'dropped' => $filteredEntries->where('status', UserMovieList::STATUS_DROPPED)->values(),
        ];

        $reviews = $user->reviews()
            ->with('movie')
            ->orderByLatestFirst()
            ->get();

        $movieRatings = $movieEntries
            ->whereNotNull('rating')
            ->pluck('rating', 'movie_id');

        $latestRatings = $movieEntries
            ->filter(fn ($entry) => $entry->rating !== null && $entry->movie !== null)
            ->take(6)
            ->values();

        $latestReviews = $reviews
            ->filter(fn ($review) => $review->movie !== null)
            ->take(3)
            ->values();

        $collections = $user->customCollections()
            ->with('movies')
            ->latest()
            ->get();

        $stats = [
            'totalMovies' => $movieEntries->count(),
            'completedCount' => $tabCounts['completed'],
            'totalWatchMinutes' => $statsService->totalWatchMinutes($user->getKey()),
            'averageRating' => $statsService->averageRating($user->getKey()),
            'ratingHistogram' => $statsService->ratingHistogram($user->getKey()),
            'topGenresByCount' => $statsService->topGenres($user->getKey(), 5, 'count'),
            'topGenresByRating' => $statsService->topGenres($user->getKey(), 5, 'rating'),
        ];

        $allowedTabs = ['profile', 'planned', 'watching', 'completed', 'dropped', 'reviews', 'collections'];
        $rawTab = (string) $request->query('tab', 'profile');
        $activeTab = in_array($rawTab, $allowedTabs, true) ? $rawTab : 'profile';

        $rawCollectionId = filter_var($request->query('collection'), FILTER_VALIDATE_INT);
        $activeCollectionId = ($rawCollectionId !== false && $collections->contains('id', $rawCollectionId))
            ? $rawCollectionId
            : null;
        if ($activeCollectionId !== null) {
            $activeTab = 'collections';
        }

        return view('profile', compact(
            'user',
            'isOwner',
            'groupedMovies',
            'tabCounts',
            'availableGenres',
            'movieSort',
            'selectedGenreId',
            'reviews',
            'movieRatings',
            'latestRatings',
            'latestReviews',
            'collections',
            'stats',
            'activeTab',
            'activeCollectionId'
        ));
    }

    public function updateBio(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'bio' => ['nullable', 'string', 'max:1000'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $user->update([
            'bio' => isset($data['bio']) ? trim($data['bio']) : null,
        ]);

        return redirect()
            ->route('profile', $user->username)
            ->with('status', 'Bio updated.');
    }

    public function updateAvatar(Request $request): RedirectResponse
    {
        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:2048'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $file = $request->file('avatar');

        $uploadDir = public_path('uploads/avatars');
        if (!File::isDirectory($uploadDir)) {
            File::makeDirectory($uploadDir, 0755, true);
        }

        $extension = $file->getClientOriginalExtension() ?: 'png';
        $filename = sprintf('avatar_%d_%s.%s', $user->getKey(), Str::random(10), strtolower($extension));
        $file->move($uploadDir, $filename);

        if (is_string($user->image) && str_starts_with($user->image, '/uploads/avatars/')) {
            $oldPath = public_path(ltrim($user->image, '/'));
            if (File::exists($oldPath)) {
                File::delete($oldPath);
            }
        }

        $user->update([
            'image' => '/uploads/avatars/' . $filename,
        ]);

        return redirect()
            ->route('profile', $user->username)
            ->with('status', 'Avatar updated.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['bail', 'required', 'string'],
            'new_password' => ['bail', 'required', 'string', 'min:8', 'confirmed'],
        ]);

        /** @var User $user */
        $user = $request->user();

        if (!Hash::check($data['current_password'], $user->password)) {
            return back()
                ->withErrors(['current_password' => 'Current password is incorrect.']);
        }

        $user->password = $data['new_password'];
        $user->save();

        return redirect()
            ->route('profile', $user->username)
            ->with('status', 'Password changed successfully.');
    }
}
