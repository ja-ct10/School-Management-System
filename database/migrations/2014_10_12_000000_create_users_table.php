<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateUsersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();

            $table->string('name');
            $table->string('first_name');
            $table->string('middle_name')->nullable();
            $table->string('last_name');
            $table->string('tel_no')->nullable();
            $table->string('cp_no')->nullable();
            $table->string('email')->unique()->nullable();
            $table->string('username')->unique();

            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');

            $table->integer("Profile")->default(0); // 0 Admin ; 1 Parent ; 2 Student
            $table->integer("Parents")->default(0);
            $table->integer("Users")->default(0);
            $table->integer("Students")->default(0);
            $table->integer("Enrollments")->default(0);
            $table->integer("Fees")->default(0);
            $table->integer("Payments")->default(0);
            $table->integer("Super_Admin")->default(0);

            $table->uuid('uuid')->unique();
            $table->tinyInteger('is_active')->default(0);
            $table->tinyInteger('is_deleted')->default(0);
            $table->rememberToken();
            $table->integer('created_by');
            $table->integer('updated_by')->nullable();
            $table->timestamps();
            $table->index('is_active');
            $table->index('is_deleted');
            $table->index('uuid');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('users');
    }
}
