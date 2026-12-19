<?php

namespace App\Annotations\Api;

use OpenApi\Annotations as OA;

/**
 * @OA\Info(
 *     title="CataFilm API",
 *     version="1.0.0",
 *     description="API documentation for the CataFilm movie catalog and authentication endpoints."
 * )
 *
 * @OA\Server(
 *     url="http://localhost:8000",
 *     description="API server"
 * )
 *
 * @OA\Tag(
 *     name="Auth",
 *     description="Account registration and Sanctum bearer token authentication."
 * )
 *
 * @OA\SecurityScheme(
 *     securityScheme="bearerAuth",
 *     type="http",
 *     scheme="bearer",
 *     description="Sign in using /api/login, then paste the returned auth_token into Authorize. Swagger adds the Bearer prefix automatically."
 * )
 *
 * @OA\Schema(
 *     schema="User",
 *     type="object",
 *     required={"id", "username", "email"},
 *     @OA\Property(property="id", type="integer", format="int64", readOnly=true, example=1),
 *     @OA\Property(property="username", type="string", maxLength=255, example="film_fan"),
 *     @OA\Property(property="name", type="string", nullable=true, example=null),
 *     @OA\Property(property="email", type="string", format="email", maxLength=255, example="user@example.com"),
 *     @OA\Property(property="email_verified_at", type="string", format="date-time", nullable=true, readOnly=true, example=null),
 *     @OA\Property(property="bio", type="string", nullable=true, example="I keep a diary of the films I watch."),
 *     @OA\Property(property="image", type="string", nullable=true, example=null),
 *     @OA\Property(property="created_at", type="string", format="date-time", nullable=true, readOnly=true, example="2026-12-12T18:00:00.000000Z"),
 *     @OA\Property(property="updated_at", type="string", format="date-time", nullable=true, readOnly=true, example="2026-12-12T18:00:00.000000Z")
 * )
 *
 * @OA\Schema(
 *     schema="ValidationError",
 *     type="object",
 *     required={"message"},
 *     @OA\Property(property="message", type="string", example="The email has already been taken."),
 *     @OA\Property(
 *         property="errors",
 *         type="object",
 *         description="Field-specific validation errors, when available.",
 *         @OA\AdditionalProperties(type="array", @OA\Items(type="string"))
 *     )
 * )
 *
 * @OA\Response(
 *     response="ValidationError",
 *     description="Invalid input, password confirmation mismatch, or invalid current password.",
 *     @OA\JsonContent(ref="#/components/schemas/ValidationError")
 * )
 *
 * @OA\Response(
 *     response="Unauthenticated",
 *     description="A valid Sanctum bearer token is required.",
 *     @OA\JsonContent(
 *         type="object",
 *         required={"message"},
 *         @OA\Property(property="message", type="string", example="Unauthenticated.")
 *     )
 * )
 *
 * @OA\Schema(
 *     schema="Genre",
 *     type="object",
 *     @OA\Property(property="tmdbGenreId", type="integer", example=28),
 *     @OA\Property(property="name", type="string", example="Action")
 * )
 *
 * @OA\Schema(
 *     schema="Movie",
 *     type="object",
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="tmdbId", type="integer", example=550),
 *     @OA\Property(property="title", type="string", example="Fight Club"),
 *     @OA\Property(property="originalTitle", type="string", example="Fight Club"),
 *     @OA\Property(property="tagline", type="string", nullable=true, example="Mischief. Mayhem. Soap."),
 *     @OA\Property(property="overview", type="string", example="A ticking-time-bomb insomniac..."),
 *     @OA\Property(property="releaseDate", type="string", format="date", example="1999-10-15"),
 *     @OA\Property(property="runtimeMinutes", type="integer", example=139),
 *     @OA\Property(property="posterPath", type="string", example="/path/to/poster.jpg"),
 *     @OA\Property(property="backdropPath", type="string", nullable=true, example="/path/to/backdrop.jpg"),
 *     @OA\Property(property="voteAverage", type="number", format="float", example=8.4),
 *     @OA\Property(property="budget", type="integer", nullable=true, example=63000000),
 *     @OA\Property(property="revenue", type="integer", nullable=true, example=100853753),
 *     @OA\Property(property="status", type="string", nullable=true, example="Released"),
 *     @OA\Property(property="originalLanguage", type="string", nullable=true, example="en"),
 *     @OA\Property(
 *         property="productionCountries",
 *         type="array",
 *         nullable=true,
 *         @OA\Items(type="string"),
 *         example={"United States of America"}
 *     ),
 *     @OA\Property(
 *         property="genres",
 *         type="object",
 *         @OA\Property(
 *             property="genres",
 *             type="array",
 *             @OA\Items(ref="#/components/schemas/Genre")
 *         )
 *     ),
 *     @OA\Property(property="reviewsCount", type="integer", example=42)
 * )
 */
class OpenApi
{
}
