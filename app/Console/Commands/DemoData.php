<?php

namespace App\Console\Commands;

use App\Services\ServiceCatalog;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/**
 * Demo data for the system evaluation: 5 dummy seniors with accounts (password admin123).
 * The admins use their own accounts. Usernames start with "demo_senior" and OSCA IDs with
 * "DEMO-", so --remove deletes only these.
 * Dummy seniors have no phone or email, so no SMS or email is sent for them.
 */
class DemoData extends Command
{
    protected $signature = 'osca:demo-data {--remove : Delete the dummy seniors and their applications}';

    protected $description = 'Add (or remove) 5 dummy seniors for the system evaluation';

    private const PASSWORD = 'admin123';

    public function handle(): int
    {
        if ($this->option('remove')) {
            return $this->remove();
        }

        $barangay = DB::table('barangays')->orderBy('id')->first(['id', 'name']);
        if (!$barangay) {
            $this->error('No barangays yet. Run the barangay seeder first.');

            return self::FAILURE;
        }
        $password = Hash::make(self::PASSWORD);
        $now = now();

        // Five dummy seniors, all in the first barangay.
        $seniors = [
            ['demo_senior1', 'DEMO-0001', 'Juan', 'Santos', 'Dela Cruz', '1950-03-15', 'Male', 'Approved', 'Married'],
            ['demo_senior2', 'DEMO-0002', 'Maria', 'Lopez', 'Reyes', '1955-07-08', 'Female', 'Approved', 'Widowed'],
            ['demo_senior3', 'DEMO-0003', 'Pedro', 'Garcia', 'Santos', '1948-11-02', 'Male', 'Approved', 'Married'],
            ['demo_senior4', null, 'Rosa', 'Mendoza', 'Garcia', '1962-01-20', 'Female', 'Pending', 'Single'],
            ['demo_senior5', 'DEMO-0005', 'Jose', 'Ramos', 'Mendoza', '1958-05-30', 'Male', 'Approved', 'Married'],
        ];
        $ids = [];
        foreach ($seniors as [$username, $oscaId, $first, $middle, $last, $birthdate, $sex, $status, $civil]) {
            $row = [
                'has_osca_id' => $oscaId ? 1 : 0,
                'osca_id_no' => $oscaId,
                'osca_id_normalized' => $oscaId ? strtoupper(preg_replace('/[^a-z0-9]/i', '', $oscaId)) : null,
                'first_name' => $first,
                'middle_name' => $middle,
                'last_name' => $last,
                'birthdate' => $birthdate,
                'age' => Carbon::parse($birthdate)->age,
                'gender' => $sex,
                'civil_status' => $civil,
                'barangay_id' => $barangay->id,
                'address_line' => 'Demo address, ' . $barangay->name,
                'password' => $password,
                'status' => $status,
                'active' => 1,
                'is_deceased' => 0,
                'info_certified' => 1,
                'failed_login_attempts' => 0,
                'account_claim_status' => 'active',
                'updated_at' => $now,
            ];
            $row = array_filter($row, fn ($v, $column) => Schema::hasColumn('seniors', $column), ARRAY_FILTER_USE_BOTH);
            $existing = DB::table('seniors')->where('username', $username)->value('id');
            if ($existing) {
                DB::table('seniors')->where('id', $existing)->update($row);
                $ids[$username] = $existing;
            } else {
                $ids[$username] = DB::table('seniors')->insertGetId($row + ['username' => $username, 'created_at' => $now]);
            }
        }

        // A few applications so the Service Applications lists are not empty.
        $slug = array_key_first(ServiceCatalog::all());
        if ($slug && Schema::hasTable('service_applications')) {
            $service = ServiceCatalog::find($slug);
            foreach ([
                ['demo_senior1', 'Pending', null],
                ['demo_senior2', 'Claimed', null],
                ['demo_senior3', 'Rejected', 'Demo: the valid ID photo was not readable.'],
            ] as [$username, $step, $reason]) {
                $seniorId = $ids[$username];
                if (DB::table('service_applications')->where('senior_id', $seniorId)->where('service_slug', $slug)->exists()) {
                    continue;
                }
                DB::table('service_applications')->insert(array_filter([
                    'senior_id' => $seniorId,
                    'service_slug' => $slug,
                    'service_name' => $service['title'],
                    'status' => $step,
                    'step_status' => $step,
                    'reject_reason' => Schema::hasColumn('service_applications', 'reject_reason') ? $reason : null,
                    'applied_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ], fn ($v) => $v !== null));
            }
        }

        $this->info("Demo data ready: demo_senior1 to demo_senior5 (Barangay {$barangay->name}), password " . self::PASSWORD . '.');

        return self::SUCCESS;
    }

    private function remove(): int
    {
        $seniorIds = DB::table('seniors')->where('username', 'like', 'demo\_senior%')->pluck('id');
        if (Schema::hasTable('service_applications')) {
            DB::table('service_applications')->whereIn('senior_id', $seniorIds)->delete();
        }
        $seniors = DB::table('seniors')->whereIn('id', $seniorIds)->delete();

        $this->info("Removed {$seniors} demo senior(s).");
        $this->warn('Seniors the evaluators registered during the demo are not removed; archive them in the system if needed.');

        return self::SUCCESS;
    }
}
