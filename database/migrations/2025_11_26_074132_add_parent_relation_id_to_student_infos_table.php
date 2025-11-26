<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddParentRelationIdToStudentInfosTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
{
    Schema::table('student_infos', function (Blueprint $table) {
        $table->unsignedBigInteger('parent_relation_id')
              ->nullable()
              ->after('parent_user_id');
    });
}

public function down()
{
    Schema::table('student_infos', function (Blueprint $table) {
        $table->dropColumn('parent_relation_id');
    });
}
}
