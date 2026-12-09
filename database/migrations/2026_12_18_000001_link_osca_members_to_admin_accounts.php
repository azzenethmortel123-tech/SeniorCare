<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * OSCA members get a fixed position (OSCA Head, Federation President, Assistant Secretary, Job Order) that decides
 * which account role they may have, and every office admin account points to the member it belongs to.
 * An Encoder account may also switch to System Admin (or back) with its password: admins.switch_role.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('osca_members') && !Schema::hasColumn('osca_members', 'position_key')) {
            Schema::table('osca_members', function (Blueprint $table) {
                $table->string('position_key', 40)->nullable()->after('position')->index();
            });
        }
        if (Schema::hasTable('admins') && !Schema::hasColumn('admins', 'osca_member_id')) {
            Schema::table('admins', function (Blueprint $table) {
                $table->unsignedBigInteger('osca_member_id')->nullable()->index();
            });
        }

        if (Schema::hasTable('admins') && !Schema::hasColumn('admins', 'switch_role')) {
            Schema::table('admins', function (Blueprint $table) {
                $table->string('switch_role', 40)->nullable();
            });
        }

        // Members already saved with one of the account positions get that position.
        if (Schema::hasTable('osca_members')) {
            $matches = [
                'osca_head' => ['osca head'],
                'federation_president' => ['federation president'],
                'assistant_secretary' => ['assistant secretary'],
                'job_order' => ['job order'],
            ];
            DB::table('osca_members')->whereNull('position_key')->where('group_key', '!=', 'barangay')
                ->get(['id', 'position'])
                ->each(function ($member) use ($matches) {
                    $text = strtolower((string) $member->position);
                    foreach ($matches as $key => $words) {
                        foreach ($words as $word) {
                            if (str_contains($text, $word)) {
                                DB::table('osca_members')->where('id', $member->id)->update(['position_key' => $key]);

                                return;
                            }
                        }
                    }
                });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('admins', 'switch_role')) {
            Schema::table('admins', fn (Blueprint $table) => $table->dropColumn('switch_role'));
        }
        if (Schema::hasColumn('admins', 'osca_member_id')) {
            Schema::table('admins', function (Blueprint $table) {
                $table->dropIndex(['osca_member_id']);
                $table->dropColumn('osca_member_id');
            });
        }
        if (Schema::hasColumn('osca_members', 'position_key')) {
            Schema::table('osca_members', function (Blueprint $table) {
                $table->dropIndex(['position_key']);
                $table->dropColumn('position_key');
            });
        }
    }
};
