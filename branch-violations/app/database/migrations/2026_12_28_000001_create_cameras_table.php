<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('cameras', function (Blueprint $t) {
            $t->id();
            $t->foreignId('branch_id')->constrained();
            $t->foreignId('company_id')->constrained(); // denormalised like violations, so org scope needs no joins
            $t->foreignId('region_id')->constrained();
            $t->string('name', 100); // matches detections.camera and users.cameras
            $t->string('kind', 8)->default('hls'); // hls | video | image (MJPEG or a snapshot URL that is re-fetched)
            $t->string('stream_url', 500)->nullable(); // null = not connected yet, shown as offline
            $t->boolean('active')->default(true);
            $t->timestamps();
            $t->unique(['branch_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cameras');
    }
};
