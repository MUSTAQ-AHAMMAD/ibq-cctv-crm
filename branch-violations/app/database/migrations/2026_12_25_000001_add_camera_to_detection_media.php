<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('detection_media', fn (Blueprint $t) => $t->string('camera', 100)->nullable()->after('detection_id')); // the angle this file came from
    }

    public function down(): void
    {
        Schema::table('detection_media', fn (Blueprint $t) => $t->dropColumn('camera'));
    }
};
