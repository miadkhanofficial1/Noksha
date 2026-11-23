<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('wallet_transactions')) {
            Schema::table('wallet_transactions', function (Blueprint $table) {
                if (!Schema::hasColumn('wallet_transactions', 'payment_method')) {
                    $table->string('payment_method', 50)->nullable()->after('reference_id');
                }
                if (!Schema::hasColumn('wallet_transactions', 'trx_id')) {
                    $table->string('trx_id', 100)->nullable()->after('payment_method')->index();
                }
                if (!Schema::hasColumn('wallet_transactions', 'sender_number')) {
                    $table->string('sender_number', 50)->nullable()->after('trx_id');
                }
            });

            // Backfill existing manual deposit transactions from description strings
            $existingDeposits = DB::table('wallet_transactions')
                ->where('type', 'deposit')
                ->whereNull('trx_id')
                ->get();

            foreach ($existingDeposits as $row) {
                $updates = [];
                if (!empty($row->description)) {
                    if (preg_match('/TrxID:\s*([A-Za-z0-9\-]+)/i', $row->description, $m)) {
                        $updates['trx_id'] = strtoupper(trim($m[1]));
                    }
                    if (preg_match('/Sender:\s*([0-9\+\-]+)/i', $row->description, $m)) {
                        $updates['sender_number'] = trim($m[1]);
                    }
                    if (preg_match('/via\s+(bKash|Nagad|Rocket|Bank Card|Card)/i', $row->description, $m)) {
                        $updates['payment_method'] = trim($m[1]);
                    }
                }
                if (!empty($updates)) {
                    DB::table('wallet_transactions')->where('id', $row->id)->update($updates);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('wallet_transactions')) {
            Schema::table('wallet_transactions', function (Blueprint $table) {
                if (Schema::hasColumn('wallet_transactions', 'sender_number')) {
                    $table->dropColumn('sender_number');
                }
                if (Schema::hasColumn('wallet_transactions', 'trx_id')) {
                    $table->dropColumn('trx_id');
                }
                if (Schema::hasColumn('wallet_transactions', 'payment_method')) {
                    $table->dropColumn('payment_method');
                }
            });
        }
    }
};
