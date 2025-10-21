<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateEnrollmentFeesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('enrollment_fees', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('fee_id'); // connect to get only the Name.. other computation is not based here
            $table->unsignedBigInteger('enrollment_id');
            $table->decimal('amount', 8, 2);
            $table->tinyInteger('is_installment')->default(0);
            $table->decimal('downpayment', 8, 2)->nullable();
            $table->decimal('monthly', 8, 2)->nullable();
            $table->integer('months')->nullable();
            $table->date('due_at'); // due on the fullpayment amount or downpayment
            $table->integer('due_every')->nullable(); // 1st ; 2nd ; 3rd etc of the month...... for installments

            $table->uuid('uuid')->unique();
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->tinyInteger('is_active')->default(1);
            $table->tinyInteger('is_deleted')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('enrollment_fees');
    }
}
