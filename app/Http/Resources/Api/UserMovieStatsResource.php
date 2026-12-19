<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Resources\Json\JsonResource;

class UserMovieStatsResource extends JsonResource
{
    public static $wrap = 'stats';

    public function toArray($request)
    {
        return [
            'totalWatchMinutes' => $this->resource['totalWatchMinutes'],
            'averageRating' => $this->resource['averageRating'],
            'ratingHistogram' => $this->resource['ratingHistogram'],
            'topGenres' => $this->resource['topGenres'],
        ];
    }
}
