<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class UpdateParentInfosTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('parent_infos', function (Blueprint $table) {
            // Drop personal fields that should be in users
            $table->dropColumn([
                'first_name',
                'middle_name',
                'last_name',
                'suffix',
                'telephone',
                'cellphone',
                'email'
            ]);

            // Change gender and civil_status to string if they are enum
            $table->string('gender')->change();
            $table->string('civil_status')->change();

            // Add address fields if not present
            if (!Schema::hasColumn('parent_infos', 'house_no_street')) {
                $table->string('house_no_street')->nullable()->after('occupation');
            }
            if (!Schema::hasColumn('parent_infos', 'barangay')) {
                $table->string('barangay')->nullable()->after('house_no_street');
            }
            if (!Schema::hasColumn('parent_infos', 'city_municipality')) {
                $table->string('city_municipality')->nullable()->after('barangay');
            }
            if (!Schema::hasColumn('parent_infos', 'province')) {
                $table->string('province')->nullable()->after('city_municipality');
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
            // Revert changes
            $table->dropColumn([
                'house_no_street',
                'barangay',
                'city_municipality',
                'province',
                'address'
            ]);

            // Add back personal fields
            $table->string('first_name')->after('user_id');
            $table->string('middle_name')->nullable()->after('first_name');
            $table->string('last_name')->after('middle_name');
            $table->string('suffix')->nullable()->after('last_name');
            $table->enum('gender', ['Male', 'Female', 'Other'])->change();
            $table->enum('civil_status', ['Single', 'Married', 'Widowed', 'Divorced'])->change();
            $table->string('telephone')->nullable()->after('province');
            $table->string('cellphone')->after('telephone');
            $table->string('email')->after('cellphone');
        });
    }
}
