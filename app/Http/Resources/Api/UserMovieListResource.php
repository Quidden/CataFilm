<?php

namespace App\Http\Resources\Api;
use Illuminate\Http\Resources\Json\JsonResource;

class UserMovieListResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'movie_id' => $this->movie_id,
            'movie' => [
                'id' => $this->movie->id,
                'title' => $this->movie->title,
                'poster_path' => $this->movie->poster_path,
                'genres' => new GenresCollection($this->movie->genres),
            ],
            'status' => $this->status,
            'rating' => $this->rating,
            'rewatch_count' => $this->rewatch_count,
            'watched_at' => $this->watched_at?->toDateString(),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
