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
        Schema::table('parent_infos', function (Blueprint $table) {
            if (Schema::hasColumn('parent_infos', 'city')) {
                $table->dropColumn('city');
            }
            if (!Schema::hasColumn('parent_infos', 'house_no_street')) {
                $table->string('house_no_street')->nullable()->after('occupation');
            }
            if (!Schema::hasColumn('parent_infos', 'city_municipality')) {
                $table->string('city_municipality')->nullable()->after('barangay');
            }
            if (!Schema::hasColumn('parent_infos', 'address')) {
                $table->text('address')->nullable()->after('province');
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('parent_infos', function (Blueprint $table) {
            if (Schema::hasColumn('parent_infos', 'house_no_street')) {
                $table->dropColumn('house_no_street');
            }
            if (Schema::hasColumn('parent_infos', 'city_municipality')) {
                $table->dropColumn('city_municipality');
            }
            if (Schema::hasColumn('parent_infos', 'address')) {
                $table->dropColumn('address');
            }
            if (!Schema::hasColumn('parent_infos', 'city')) {
                $table->string('city');
            }
        });
    }
};
