<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class DropBirthdateFromParentInfosTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Column 'birthdate' was never added, so no need to drop
        // Schema::table('parent_infos', function (Blueprint $table) {
        //     $table->dropColumn('birthdate');
        // });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('parent_infos', function (Blueprint $table) {
            $table->date('birthdate')->nullable()->after('suffix');
        });
    }
}
