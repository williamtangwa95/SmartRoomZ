<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hotel')) {
            Schema::create('hotel', function (Blueprint $table) {
                $table->increments('hotelID');
                $table->string('hotelRegNo', 40)->nullable();
                $table->string('name', 40)->nullable();
                $table->string('address', 100)->nullable();
                $table->string('phone', 40)->nullable();
                $table->string('email', 60)->nullable();
                $table->string('website', 255)->default('');
                $table->integer('stars')->nullable();
                $table->time('checkintime')->nullable();
                $table->time('checkouttime')->nullable();
                $table->string('OperationHours', 255)->default('24/7');
            });
        }

        if (! Schema::hasTable('role')) {
            Schema::create('role', function (Blueprint $table) {
                $table->increments('roleID');
                $table->string('rolename', 40)->nullable();
            });
        }

        if (! Schema::hasTable('staff')) {
            Schema::create('staff', function (Blueprint $table) {
                $table->increments('staffID');
                $table->string('firstname', 40)->nullable();
                $table->string('lastname', 40)->nullable();
                $table->string('gender', 20)->default('Male');
                $table->string('position', 40)->nullable();
                $table->decimal('salary', 10, 2)->nullable();
                $table->date('dateofbirth')->nullable();
                $table->string('phonenumber', 40)->nullable();
                $table->string('status', 255)->default('Active');
                $table->string('email', 60)->nullable();
                $table->date('hiredate')->nullable();
                $table->string('password', 255)->nullable();
                $table->string('profilepicture', 500)->default('NULL');
                $table->unsignedInteger('roleID')->nullable();
                $table->unsignedInteger('hotelID')->default(1);

                $table->foreign('roleID')->references('roleID')->on('role');
                $table->foreign('hotelID')->references('hotelID')->on('hotel');
            });
        }

        if (! Schema::hasTable('roomtype')) {
            Schema::create('roomtype', function (Blueprint $table) {
                $table->increments('roomtypeID');
                $table->string('name', 40)->nullable();
                $table->string('description', 255)->nullable();
                $table->string('pricepernight', 40)->nullable();
                $table->string('pricepernightForeigner', 255)->default('0');
                $table->integer('capacity')->nullable();
            });
        }

        if (! Schema::hasTable('room')) {
            Schema::create('room', function (Blueprint $table) {
                $table->increments('roomID');
                $table->string('roomnumber', 40)->nullable();
                $table->string('status', 20)->nullable()->default('Active');
                $table->unsignedInteger('hotelID')->default(1);
                $table->unsignedInteger('roomtypeID');

                $table->foreign('hotelID')->references('hotelID')->on('hotel');
                $table->foreign('roomtypeID')->references('roomtypeID')->on('roomtype');
            });
        }

        if (! Schema::hasTable('guest')) {
            Schema::create('guest', function (Blueprint $table) {
                $table->increments('guestID');
                $table->string('firstname', 40)->nullable();
                $table->string('lastname', 40)->nullable();
                $table->date('dateofbirth')->nullable();
                $table->string('title', 255)->default('');
                $table->string('country', 255)->default('');
                $table->string('address', 255)->nullable();
                $table->string('phone', 40)->nullable();
                $table->string('email', 60)->nullable();
                $table->dateTime('guestDate');
                $table->integer('adult_count')->default(1);
                $table->integer('children_count')->default(0);
                $table->string('gender', 20)->nullable();
            });
        }

        if (! Schema::hasTable('booking')) {
            Schema::create('booking', function (Blueprint $table) {
                $table->increments('bookingID');
                $table->dateTime('checkindate')->nullable();
                $table->dateTime('checkoutdate')->nullable();
                $table->integer('bookingdays');
                $table->decimal('totalprice', 10, 2)->nullable();
                $table->string('bookingstatus', 20)->nullable()->default('pending');
                $table->unsignedInteger('roomID');
                $table->unsignedInteger('guestID')->nullable();

                $table->foreign('roomID')->references('roomID')->on('room');
                $table->foreign('guestID')->references('guestID')->on('guest');
            });
        }

        if (! Schema::hasTable('payment')) {
            Schema::create('payment', function (Blueprint $table) {
                $table->increments('paymentID');
                $table->decimal('amount', 10, 2)->nullable();
                $table->dateTime('paymentDate')->nullable();
                $table->string('paymentMethod', 40)->nullable();
                $table->string('paymentstatus', 20)->default('Waiting');
                $table->unsignedInteger('bookingID');
                $table->unsignedInteger('staffID');

                $table->foreign('bookingID')->references('bookingID')->on('booking');
                $table->foreign('staffID')->references('staffID')->on('staff');
            });
        }

        if (! Schema::hasTable('advance')) {
            Schema::create('advance', function (Blueprint $table) {
                $table->increments('advID');
                $table->string('adv_Amount', 255);
                $table->string('Adv_Remain', 255);
                $table->dateTime('Adv_Date');
                $table->string('Adv_PayMethod', 255);
                $table->string('Adv_Remarks', 255);
                $table->string('Adv_Status', 20)->default('Advance');
                $table->unsignedInteger('paymentID');

                $table->foreign('paymentID')->references('paymentID')->on('payment');
            });
        }

        if (! Schema::hasTable('cashreceive')) {
            Schema::create('cashreceive', function (Blueprint $table) {
                $table->increments('r_id');
                $table->string('amount', 255);
                $table->unsignedInteger('staff_ID');
                $table->dateTime('received_date');
                $table->string('comments', 500)->default('Null');
                $table->string('status', 30)->default('Not approved');
            });
        }

        if (! Schema::hasTable('subscription')) {
            Schema::create('subscription', function (Blueprint $table) {
                $table->increments('id');
                $table->string('email', 255);
                $table->date('date_created');
                $table->time('time_created');
            });
        }

        if (! Schema::hasTable('contact')) {
            Schema::create('contact', function (Blueprint $table) {
                $table->increments('id');
                $table->string('fullname', 100)->nullable();
                $table->string('phoneno', 50)->nullable();
                $table->text('email')->nullable();
                $table->date('cdate')->nullable();
                $table->string('approval', 30)->nullable()->default('Not Allowed');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('advance');
        Schema::dropIfExists('payment');
        Schema::dropIfExists('booking');
        Schema::dropIfExists('guest');
        Schema::dropIfExists('room');
        Schema::dropIfExists('roomtype');
        Schema::dropIfExists('cashreceive');
        Schema::dropIfExists('staff');
        Schema::dropIfExists('role');
        Schema::dropIfExists('hotel');
        Schema::dropIfExists('subscription');
        Schema::dropIfExists('contact');
    }
};
