<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // 有值＝用學校 SSO 登入的帳號；空白＝本地帳號。兩種帳號各自獨立，不合併
            $table->string('sso_account', 100)->nullable()->unique()->after('email');
            $table->string('sso_unit')->nullable()->after('sso_account');
        });

        Schema::create('sso_exceptions', function (Blueprint $table) {
            $table->id();
            $table->string('account', 100)->unique();
            $table->string('note')->nullable();
            $table->date('expires_on')->nullable(); // 當天仍可登入；空白＝不限期
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sso_exceptions');
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['sso_account']);
            $table->dropColumn(['sso_account', 'sso_unit']);
        });
    }
};
