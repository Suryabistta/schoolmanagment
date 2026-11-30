<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Library fines (docs/08-FEES.md, I): the one-off charge a late book return posts names the book issue it
 * came from. Such a charge is never paid automatically from the student's advance; it waits for the counter,
 * and removing it clears the fine on the issue.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fee_invoices', function (Blueprint $table) {
            $table->foreignId('book_issue_id')->nullable()->after('created_by')->constrained('book_issues')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('fee_invoices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('book_issue_id');
        });
    }
};
