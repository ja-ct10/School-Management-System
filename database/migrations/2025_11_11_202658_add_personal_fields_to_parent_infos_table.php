<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPersonalFieldsToParentInfosTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('parent_infos', function (Blueprint $table) {
            $table->string('first_name')->after('user_id');
            $table->string('middle_name')->nullable()->after('first_name');
            $table->string('last_name')->after('middle_name');
            $table->string('suffix')->nullable()->after('last_name');
            $table->enum('gender', ['Male', 'Female', 'Other'])->after('suffix');
            $table->enum('civil_status', ['Single', 'Married', 'Widowed', 'Divorced'])->after('gender');
            $table->string('house_no')->nullable()->after('civil_status');
            $table->string('street_name')->nullable()->after('house_no');
            $table->string('barangay')->nullable()->after('street_name');
            $table->string('city')->after('barangay');
            $table->string('province')->after('city');
            $table->string('telephone')->nullable()->after('province');
            $table->string('cellphone')->after('telephone');
            $table->string('email')->after('cellphone');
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
            $table->dropColumn([
                'first_name',
                'middle_name',
                'last_name',
                'suffix',
                'gender',
                'civil_status',
                'house_no',
                'street_name',
                'barangay',
                'city',
                'province',
                'telephone',
                'cellphone',
                'email'
            ]);
        });
    }
}
