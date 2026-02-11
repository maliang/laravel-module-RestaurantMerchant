<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 餐饮商户员工表
        Schema::create('restaurant_merchant_users', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('merchant_id')->comment('所属商户');
            $table->string('username');
            $table->string('password');
            $table->string('nickname')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('avatar')->nullable();
            $table->boolean('is_owner')->default(false)->comment('是否店主');
            $table->boolean('status')->default(true);
            $table->timestamps();

            $table->foreign('merchant_id')->references('id')->on('commerce_merchants')->onDelete('cascade');
            $table->unique(['merchant_id', 'username']); // 同一商户下用户名唯一
        });

        // 餐饮商户角色表（每商户独立）
        Schema::create('restaurant_merchant_roles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('merchant_id')->comment('所属商户');
            $table->string('name');
            $table->string('display_name')->nullable();
            $table->json('permissions')->nullable()->comment('权限列表');
            $table->timestamps();

            $table->foreign('merchant_id')->references('id')->on('commerce_merchants')->onDelete('cascade');
            $table->unique(['merchant_id', 'name']); // 同一商户下角色名唯一
        });

        // 员工-角色关联表
        Schema::create('restaurant_merchant_user_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('role_id');
            $table->primary(['user_id', 'role_id']);

            $table->foreign('user_id')->references('id')->on('restaurant_merchant_users')->onDelete('cascade');
            $table->foreign('role_id')->references('id')->on('restaurant_merchant_roles')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('restaurant_merchant_user_roles');
        Schema::dropIfExists('restaurant_merchant_roles');
        Schema::dropIfExists('restaurant_merchant_users');
    }
};
