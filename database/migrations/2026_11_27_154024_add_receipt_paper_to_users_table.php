<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The paper each fee collector prints receipts on ("a5", "a4" or "thermal"), chosen on a receipt's print
     * page; null means the school's default from fee settings (docs/08-FEES.md, E2).
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('receipt_paper', 10)->nullable()->after('locale');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('receipt_paper');
        });
    }
};
