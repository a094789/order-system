<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sso_requests', function (Blueprint $table) {
            $table->id();
            $table->string('account', 100)->unique(); // 一人一筆，重複送出也不會多出來
            $table->string('name');
            $table->string('unit')->nullable();
            $table->string('reason');
            $table->string('status', 20)->default('pending')->index(); // pending、approved、rejected
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sso_requests');
    }
};
