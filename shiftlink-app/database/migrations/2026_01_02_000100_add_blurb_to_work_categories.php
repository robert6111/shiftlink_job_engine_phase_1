<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The public Industries page needs a longer description than the short one
 * used on category tiles, so both are stored on the category record rather
 * than hard-coded in a view.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('work_categories', function (Blueprint $table) {
            $table->string('blurb', 800)->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('work_categories', function (Blueprint $table) {
            $table->dropColumn('blurb');
        });
    }
};
