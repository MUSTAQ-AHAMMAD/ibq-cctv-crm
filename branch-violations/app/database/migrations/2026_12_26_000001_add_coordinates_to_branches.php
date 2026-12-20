<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('branches', function (Blueprint $t) {
            $t->decimal('lat', 9, 6)->nullable(); // branches without coordinates are listed under the map, not plotted
            $t->decimal('lng', 9, 6)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('branches', fn (Blueprint $t) => $t->dropColumn(['lat', 'lng']));
    }
};
