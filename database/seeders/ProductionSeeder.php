<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * First data for a new live database: branches and staff only.
 * No demo customers, repairs or parts.
 * Safe to run more than once.
 */
class ProductionSeeder extends Seeder
{
    public function run(): void
    {
        $pw = 'Password123!';

        $branchList = [
            ['name' => 'Boulevard Going Magsaysay', 'address' => 'Boulevard Going Magsaysay, near Luz Kinilaw, Davao City', 'city' => 'Davao City', 'contact_number' => '09174102211'],
            ['name' => 'NCCC Main', 'address' => 'NCCC Mall, Ma-a Road, Davao City', 'city' => 'Davao City', 'contact_number' => '09185203344'],
            ['name' => 'Abreeza', 'address' => 'Abreeza Mall, J.P. Laurel Avenue, Davao City', 'city' => 'Davao City', 'contact_number' => '09186304455'],
        ];
        $branches = [];
        foreach ($branchList as $branch) {
            // withTrashed: a branch deleted in the app still holds its name (unique),
            // so look at all rows and keep the deleted one as the owner left it.
            $branches[$branch['name']] = Branch::withTrashed()->firstOrCreate(['name' => $branch['name']], $branch);
        }

        $staff = [
            ['Tatak', 'Rashid', 'rashid@rashtech.ph', 'owner', null],
            ['Santos', 'Mark', 'mark.santos@rashtech.ph', 'employee', 'Boulevard Going Magsaysay'],
            ['Villanueva', 'Jessa', 'jessa.v@rashtech.ph', 'employee', 'NCCC Main'],
            ['Dela Cruz', 'Joel', 'joel.dc@rashtech.ph', 'employee', 'Boulevard Going Magsaysay'],
        ];
        foreach ($staff as [$last, $first, $email, $role, $branch]) {
            // Same for a staff account deleted in the app: do not insert the same email again.
            User::withTrashed()->firstOrCreate(['email' => $email], [
                'last_name' => $last,
                'first_name' => $first,
                'username' => Str::before($email, '@'),
                'phone' => '09175550100',
                'password' => $pw,
                'role' => $role,
                'branch_id' => $branch ? $branches[$branch]->id : null,
                'status' => 'active',
            ]);
        }
    }
}
