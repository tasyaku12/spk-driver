<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void {
        if (!Schema::hasColumn('users', 'no_hp')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('no_hp', 25)->nullable()->unique()->after('email');
            });
        }

        // Sinkronisasi nomor HP driver ke users dan update email @blitz.test ke @gmail.com
        try {
            $drivers = DB::table('drivers')->get();
            foreach ($drivers as $d) {
                if (!empty($d->no_hp)) {
                    DB::table('users')->where('driver_id', $d->id)->whereNull('no_hp')->update(['no_hp' => $d->no_hp]);
                }
            }

            // Admin default no_hp jika masih kosong
            DB::table('users')->where('role', 'admin')->whereNull('no_hp')->update(['no_hp' => '081200000001']);

            // Update blitz.test to gmail.com
            $users = DB::table('users')->get();
            foreach ($users as $u) {
                if (str_ends_with($u->email, '@blitz.test')) {
                    $newEmail = str_replace('@blitz.test', '@gmail.com', $u->email);
                    if ($u->email === 'admin@blitz.test') {
                        $newEmail = 'admin.blitz@gmail.com';
                    }
                    DB::table('users')->where('id', $u->id)->update(['email' => $newEmail]);
                }
            }

            // Hapus C3 lama jika ada
            DB::table('criterias')->where('kode', 'C3')->delete();
        } catch (\Throwable $e) {
            // Ignore data sync error
        }
    }

    public function down(): void {
        if (Schema::hasColumn('users', 'no_hp')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('no_hp');
            });
        }
    }
};
