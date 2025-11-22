<?php

use Illuminate\Database\Migrations\Migration; 
use Illuminate\Database\Schema\Blueprint;      
use Illuminate\Support\Facades\Schema;

class AddColumnStatusRemarksProofOfPaymentsToPaymentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('proof_of_payment')->after('mop_id')->default('Pending');
            $table->string('status')->after('proof_of_payment')->default('Pending');
            $table->text('remarks')->after('status')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('proof_of_payment')->after('mop_id')->default('Pending');
            $table->string('status')->after('proof_of_payment')->default('Pending');
            $table->text('remarks')->after('status')->nullable();
        });
    }
}