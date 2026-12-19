<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('movies', function (Blueprint $table) {
            $table->string('tagline')->nullable()->after('overview');
            $table->string('backdrop_path')->nullable()->after('poster_path');
            $table->unsignedBigInteger('budget')->nullable()->after('tmdb_vote_average');
            $table->unsignedBigInteger('revenue')->nullable()->after('budget');
            $table->string('status')->nullable()->after('revenue');
            $table->string('original_language', 10)->nullable()->after('status');
            $table->json('production_countries')->nullable()->after('original_language');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('movies', function (Blueprint $table) {
            $table->dropColumn([
                'tagline',
                'backdrop_path',
                'budget',
                'revenue',
                'status',
                'original_language',
                'production_countries',
            ]);
        });
    }
};
