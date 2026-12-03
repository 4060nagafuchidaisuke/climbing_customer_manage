<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// プランの「取り消し」（入力ミス）を記録する
//   cancelled_at：乗り換えなどで、もう使えない（お金は受け取っているので売上に入る）
//   voided_at   ：入力ミスで取り消した（お金は受け取っていないので売上から外す）
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('member_plans', function (Blueprint $table) {
            $table->dateTime('voided_at')->nullable()->after('cancelled_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('member_plans', function (Blueprint $table) {
            $table->dropColumn('voided_at');
        });
    }
};
