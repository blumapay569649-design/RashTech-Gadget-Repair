<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Gadget;
use App\Models\PaymentReference;
use App\Models\RepairItem;
use App\Models\RepairPart;
use App\Models\RepairRecord;
use App\Models\RepairService;
use App\Models\ServicePrice;
use App\Models\SparePart;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\Transaction;
use App\Models\User;
use App\Models\WarrantyClaim;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Demo data that matches the approved UI/UX design.
 * Every demo account uses the password: Password123!
 * No Faker is used, so this also works on the live server.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $pw = 'Password123!';

        // Branches
        $blvd = Branch::create(['name' => 'Boulevard Going Magsaysay', 'address' => 'Boulevard Going Magsaysay, near Luz Kinilaw, Davao City', 'city' => 'Davao City', 'contact_number' => '09174102211']);
        $nccc = Branch::create(['name' => 'NCCC Main', 'address' => 'NCCC Mall, Ma-a Road, Davao City', 'city' => 'Davao City', 'contact_number' => '09185203344']);
        Branch::create(['name' => 'Abreeza', 'address' => 'Abreeza Mall, J.P. Laurel Avenue, Davao City', 'city' => 'Davao City', 'contact_number' => '09186304455']);

        // Staff accounts
        $mk = fn ($last, $first, $email, $role, $branch = null, $status = 'active') => User::create([
            'last_name' => $last, 'first_name' => $first, 'username' => Str::before($email, '@'), 'email' => $email,
            'phone' => '0917555'.random_int(1000, 9999), 'password' => $pw, 'role' => $role, 'branch_id' => $branch?->id, 'status' => $status,
        ]);
        $owner = $mk('Tatak', 'Rashid', 'rashid@rashtech.ph', 'owner');
        $mark = $mk('Santos', 'Mark', 'mark.santos@rashtech.ph', 'employee', $blvd);
        $jessa = $mk('Villanueva', 'Jessa', 'jessa.v@rashtech.ph', 'employee', $nccc);
        $joel = $mk('Dela Cruz', 'Joel', 'joel.dc@rashtech.ph', 'employee', $blvd);
        $mk('Reyes', 'Paolo', 'paolo.r@rashtech.ph', 'employee', $nccc, 'inactive');
        $mk('Ong', 'Carl', 'carl.ong@rashtech.ph', 'employee', $blvd)->delete();

        // Suppliers
        $sup = [];
        foreach ([
            ['DVO Cellparts', 'Lim, Arnold', '09173001122', 'orders@dvocellparts.ph', 'fb.com/dvocellparts', 'Davao City', 'active', false],
            ['Manila Gadget Supply', 'Cruz, Bianca', '09184412030', 'orders@mgsupply.ph', 'm.me/manilagadgetsupply', 'Manila', 'active', false],
            ['Bankerohan Phone Parts', 'Abad, Rommel', '09152229090', 'bankerohanparts@gmail.com', 'fb.com/bankerohanparts', 'Davao City', 'active', false],
            ['360 Parts Hub', 'Sy, Kevin', '09273603600', 'hello@360partshub.ph', 'Messenger: 360 Parts Hub', 'Manila', 'active', false],
            ['Cebu Mobile Parts', 'Ybanez, Lea', '09321184410', 'sales@cebumobileparts.ph', null, 'Cebu City', 'inactive', false],
            ['GadgetFix Wholesale', 'Tan, Marvin', '09195527781', 'sales@gadgetfix.ph', 'fb.com/gadgetfixph', 'Davao City', 'active', false],
            ['Quiapo Cellphone Parts', 'Garcia, Nestor', '09187652200', 'quiapoparts@yahoo.com', null, 'Manila', 'active', false],
            ['CDO Tech Supply', 'Uy, Rhea', '09058113344', 'cdotech@gmail.com', 'fb.com/cdotechsupply', 'Cagayan de Oro', 'inactive', true],
        ] as $s) {
            $sup[$s[0]] = Supplier::create(['supplier_name' => $s[0], 'contact_person' => $s[1], 'phone' => $s[2], 'email' => $s[3], 'messenger' => $s[4], 'location' => $s[5], 'status' => $s[6], 'archived_at' => $s[7] ? now()->subMonth() : null]);
        }

        // Services and the price list per gadget model (warranty in days: 30 / 90 / 180 / 365)
        $svc = [];
        foreach (['Screen / LCD replacement', 'Battery replacement', 'Charging port repair', 'Camera / lens replacement', 'Keyboard replacement', 'Motherboard repair', 'Water damage cleaning', 'Diagnosis'] as $name) {
            $svc[$name] = RepairService::create(['service_name' => $name, 'base_price' => $name === 'Diagnosis' ? 500 : 0, 'warranty_days' => 0, 'is_builtin' => $name === 'Diagnosis']);
        }
        foreach ([
            ['Screen / LCD replacement', 'Apple', 'iPhone 13 Pro', 6500, 365], ['Screen / LCD replacement', 'Apple', 'iPhone 11', 3800, 180],
            ['Screen / LCD replacement', 'Apple', 'iPhone XR', 3500, 180], ['Screen / LCD replacement', 'Apple', 'Watch Series 7', 4800, 180],
            ['Battery replacement', 'Apple', 'iPhone 11', 2800, 180], ['Battery replacement', 'Apple', 'iPhone 13 Pro', 3200, 365],
            ['Battery replacement', 'Samsung', 'Galaxy Tab S8', 3000, 180], ['Charging port repair', 'Samsung', 'Galaxy Tab S8', 1800, 90],
            ['Camera / lens replacement', 'Insta360', 'X3', 3200, 180], ['Keyboard replacement', 'Lenovo', 'IdeaPad 3', 3500, 90],
            ['Motherboard repair', 'Apple', 'iPhone 12', 8000, 365], ['Battery replacement', 'Insta360', 'GO 3', 1800, 90],
            ['Water damage cleaning', 'Apple', 'iPhone 11', 1500, 30], ['Charging port repair', 'Apple', 'iPhone 11', 1500, 90],
        ] as $p) {
            ServicePrice::create(['repair_service_id' => $svc[$p[0]]->id, 'brand' => $p[1], 'model' => $p[2], 'price' => $p[3], 'warranty_days' => $p[4]]);
        }

        // Spare parts (SP-0001..SP-0010), Boulevard branch; the last two are also at NCCC Main
        $parts = [];
        $list = [
            ['Insta360 X3 lens', 'Camera / lens', 'Insta360', 'X3', 'Manila Gadget Supply', 0, 2, 2200, $blvd],
            ['iPhone 13 Pro LCD (OLED)', 'Display', 'Apple', 'iPhone 13 Pro', 'DVO Cellparts', 1, 3, 5000, $blvd],
            ['iPhone 11 battery', 'Battery', 'Apple', 'iPhone 11', 'DVO Cellparts', 2, 5, 1500, $blvd],
            ['USB-C charging port', 'Charging port', null, null, 'Manila Gadget Supply', 3, 5, 600, $blvd],
            ['Galaxy Tab S8 battery', 'Battery', 'Samsung', 'Galaxy Tab S8', 'DVO Cellparts', 6, 3, 1800, $blvd],
            ['IdeaPad 3 keyboard', 'Keyboard', 'Lenovo', 'IdeaPad 3', 'Manila Gadget Supply', 4, 2, 2000, $blvd],
            ['Apple Watch S7 screen', 'Display', 'Apple', 'Watch Series 7', 'Bankerohan Phone Parts', 5, 2, 3200, $blvd],
            ['Screen adhesive', 'Consumables', null, null, 'Manila Gadget Supply', 25, 10, 150, $blvd],
            ['iPhone 13 Pro battery', 'Battery', 'Apple', 'iPhone 13 Pro', 'DVO Cellparts', 4, 2, 1900, $nccc],
            ['iPhone 12 mini battery', 'Battery', 'Apple', 'iPhone 12 mini', 'DVO Cellparts', 3, 2, 1500, $nccc],
        ];
        foreach ($list as $i => $r) {
            $parts[$r[0]] = SparePart::create(['ref_code' => 'SP-'.str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT), 'part_name' => $r[0], 'category' => $r[1], 'compatible_brand' => $r[2], 'compatible_model' => $r[3],
                'supplier_id' => $sup[$r[4]]->id, 'stock_quantity' => $r[5], 'low_stock_level' => $r[6], 'selling_price' => $r[7], 'unit_cost' => round($r[7] * 0.6), 'branch_id' => $r[8]->id]);
            StockMovement::create(['spare_part_id' => $parts[$r[0]]->id, 'supplier_id' => $sup[$r[4]]->id, 'user_id' => $owner->id, 'branch_id' => $r[8]->id, 'movement_type' => 'received', 'quantity' => $r[5] + 3, 'movement_date' => now()->subDays(40 - $i)->setTime(10, 0)]);
        }

        // Customers (customer since = created_at)
        $c = [];
        foreach ([
            ['Reyes', 'Ana', '09175550148', 'ana.reyes@gmail.com', 'Feb 2024'], ['Lee', 'Grace', '09171112233', 'grace.lee@gmail.com', 'Mar 2025'],
            ['Medina', 'Paul', '09182223344', 'paul.medina@gmail.com', 'Jun 2025'], ['Navarro', 'Joy', '09193334455', 'joy.navarro@gmail.com', 'Aug 2025'],
            ['Tan', 'Iris', '09204445566', 'iris.tan@yahoo.com', 'Sep 2025'], ['Garcia', 'Leo', '09215556677', 'leo.garcia@gmail.com', 'Oct 2025'],
            ['Gomez', 'Liza', '09226667788', 'liza.gomez@gmail.com', 'Nov 2025'], ['Bautista', 'Ryan', '09237778899', 'ryan.bautista@gmail.com', 'Jan 2026'],
            ['Castro', 'Rina', '09248889900', 'rina.castro@gmail.com', 'Feb 2026'], ['Cruz', 'Arnel', '09259990011', 'arnel.cruz@gmail.com', 'Mar 2026'],
            ['Diaz', 'Lara', '09261112244', 'lara.diaz@gmail.com', 'Apr 2026'], ['Flores', 'Dan', '09272223355', 'dan.flores@gmail.com', 'May 2026'],
            ['Lim', 'Bea', '09283334466', 'bea.lim@gmail.com', 'Jun 2026'], ['Ong', 'Mia', '09294445577', 'mia.ong@gmail.com', 'Jul 2026'],
            ['Ramos', 'Sofia', '09305556688', 'sofia.ramos@gmail.com', 'Aug 2026'], ['Torres', 'Mae', '09316667799', 'mae.torres@gmail.com', 'Oct 2026'],
            ['Uy', 'Cris', '09327778800', 'cris.uy@gmail.com', 'Nov 2026'], ['Dela Cruz', 'Juan', '09338889911', 'juan.delacruz@gmail.com', 'Dec 2026'],
        ] as $r) {
            $since = \Illuminate\Support\Carbon::parse('1 '.$r[4]);
            $since = $since->isFuture() ? now()->subDays(3) : $since;
            $user = User::create(['last_name' => $r[0], 'first_name' => $r[1], 'username' => Str::before($r[3], '@'), 'email' => $r[3], 'phone' => $r[2], 'password' => $pw, 'role' => 'customer']);
            $cust = new Customer(['user_id' => $user->id, 'last_name' => $r[0], 'first_name' => $r[1], 'contact_number' => $r[2], 'email' => $r[3]]);
            $cust->created_at = $since;
            $cust->save();
            $c[$r[0].', '.$r[1]] = $cust;
        }

        // Repairs: customer, type, brand, model, service, problem, branch, technician, status, paid, days ago, method, parts used
        $repairs = [
            ['Reyes, Ana', 'Action camera', 'Insta360', 'GO 3', 'Battery replacement', 'Does not charge anymore', $nccc, $jessa, 'completed', true, 420, 'cash', []],
            ['Reyes, Ana', 'Phone', 'Apple', 'iPhone 11', 'Battery replacement', 'Battery drains by noon', $blvd, $mark, 'completed', true, 270, 'gcash', ['iPhone 11 battery']],
            ['Reyes, Ana', 'Phone', 'Apple', 'iPhone 11', 'Water damage cleaning', 'Dropped in water, no sound', $blvd, $joel, 'completed', true, 75, 'gcash', []],
            ['Lee, Grace', 'Phone', 'Apple', 'iPhone 11', 'Screen / LCD replacement', 'Lines on the display', $blvd, $joel, 'completed', true, 60, 'cash', []],
            ['Medina, Paul', 'Tablet', 'Samsung', 'Galaxy Tab S8', 'Charging port repair', 'Loose charging cable', $blvd, $mark, 'completed', true, 33, 'cash', ['USB-C charging port']],
            ['Tan, Iris', 'Smartwatch', 'Apple', 'Watch Series 7', 'Screen / LCD replacement', 'Cracked screen', $blvd, $mark, 'completed', true, 20, 'gcash', ['Apple Watch S7 screen']],
            ['Garcia, Leo', 'Laptop', 'Lenovo', 'IdeaPad 3', 'Keyboard replacement', 'Several keys not working', $blvd, $joel, 'completed', true, 12, 'cash', ['IdeaPad 3 keyboard']],
            ['Gomez, Liza', 'Tablet', 'Samsung', 'Galaxy Tab S8', 'Battery replacement', 'Swollen battery', $blvd, $mark, 'completed', true, 6, 'gcash', ['Galaxy Tab S8 battery']],
            ['Bautista, Ryan', 'Phone', 'Apple', 'iPhone 13 Pro', 'Battery replacement', 'Shuts down at 30%', $nccc, $jessa, 'completed', true, 4, 'cash', ['iPhone 13 Pro battery']],
            ['Castro, Rina', 'Phone', 'Apple', 'iPhone XR', 'Screen / LCD replacement', 'Ghost touch', $blvd, $joel, 'completed', true, 1, 'cash', []],
            ['Cruz, Arnel', 'Phone', 'Apple', 'iPhone 11', 'Charging port repair', 'Charges slowly', $blvd, $mark, 'completed', true, 0, 'gcash', []],
            ['Diaz, Lara', 'Action camera', 'Insta360', 'X3', 'Camera / lens replacement', 'Scratched lens', $blvd, $mark, 'completed', false, 3, null, []],
            ['Flores, Dan', 'Phone', 'Apple', 'iPhone 12', 'Motherboard repair', 'No power after update', $blvd, $joel, 'completed', false, 2, null, []],
            ['Lim, Bea', 'Phone', 'Apple', 'iPhone 11', 'Diagnosis', 'Random restarts', $nccc, $jessa, 'completed', false, 1, null, []],
            ['Ong, Mia', 'Phone', 'Apple', 'iPhone 11', 'Battery replacement', 'Battery health 70%', $blvd, $joel, 'in_repair', false, 1, null, []],
            ['Ramos, Sofia', 'Laptop', 'Lenovo', 'IdeaPad 3', 'Keyboard replacement', 'Spilled coffee on keys', $nccc, $jessa, 'received', false, 0, null, []],
            ['Torres, Mae', 'Smartwatch', 'Apple', 'Watch Series 7', 'Diagnosis', 'Not turning on', $blvd, $mark, 'received', false, 0, null, []],
            ['Reyes, Ana', 'Phone', 'Apple', 'iPhone 13 Pro', 'Screen / LCD replacement', 'Cracked screen, display flickers after a drop.', $blvd, $mark, 'in_repair', false, 2, null, ['iPhone 13 Pro LCD (OLED)']],
        ];
        $n = 1030;
        $txnPerDay = [];
        $orPerYear = [];
        foreach ($repairs as $r) {
            $n++;
            $customer = $c[$r[0]];
            $received = now()->subDays($r[10])->setTime(9, 20)->addMinutes(($n % 5) * 30);
            $gadget = Gadget::firstOrCreate(['customer_id' => $customer->id, 'brand' => $r[2], 'model' => $r[3]], ['type' => $r[1]]);
            $service = $svc[$r[4]];
            $price = $service->priceFor($r[2], $r[3]) ?? ['price' => 0, 'warranty_days' => 0];
            $started = in_array($r[8], ['in_repair', 'completed']) ? $received->copy()->addMinutes(45) : null;
            $completed = $r[8] === 'completed' ? $received->copy()->addHours($r[10] > 1 ? 26 : 5) : null;
            $rec = RepairRecord::create([
                'repair_no' => 'RT-'.$n, 'customer_id' => $customer->id, 'branch_id' => $r[6]->id, 'user_id' => $r[7]->id, 'created_by' => $r[7]->id,
                'status' => $r[8], 'payment_status' => $r[9] ? 'paid' : 'unpaid', 'date_received' => $received,
                'estimated_completion' => $received->copy()->addDays(2)->toDateString(),
                'started_at' => $started, 'started_by' => $started ? $owner->id : null,
                'date_completed' => $completed, 'completed_by' => $completed ? $r[7]->id : null,
            ]);
            RepairItem::create(['repair_record_id' => $rec->id, 'gadget_id' => $gadget->id, 'repair_service_id' => $service->id, 'reported_problem' => $r[5], 'service_fee' => $price['price'], 'warranty_days' => $price['warranty_days']]);
            foreach ($r[12] as $pname) {
                $part = $parts[$pname];
                RepairPart::create(['repair_record_id' => $rec->id, 'spare_part_id' => $part->id, 'quantity' => 1, 'unit_price' => $part->selling_price, 'subtotal' => $part->selling_price, 'added_by' => $r[7]->id]);
                StockMovement::create(['spare_part_id' => $part->id, 'repair_record_id' => $rec->id, 'user_id' => $r[7]->id, 'branch_id' => $part->branch_id, 'movement_type' => 'used', 'quantity' => -1, 'movement_date' => $received->copy()->addHours(2)]);
            }
            $rec->load('items');
            $rec->recalculate();

            if ($r[9]) {
                $paidAt = $completed->copy()->addHours(2);
                $day = $paidAt->format('Ymd');
                $year = $paidAt->format('Y');
                $txnPerDay[$day] = ($txnPerDay[$day] ?? 0) + 1;
                $orPerYear[$year] = ($orPerYear[$year] ?? 0) + 1;
                $cash = $r[11] === 'cash' ? ceil($rec->total_amount / 500) * 500 : null;
                Transaction::create([
                    'transaction_no' => 'TXN-'.$day.'-'.str_pad((string) $txnPerDay[$day], 3, '0', STR_PAD_LEFT),
                    'receipt_no' => 'OR-'.$year.'-'.str_pad((string) $orPerYear[$year], 4, '0', STR_PAD_LEFT),
                    'repair_record_id' => $rec->id, 'customer_id' => $customer->id, 'branch_id' => $rec->branch_id, 'user_id' => $r[7]->id,
                    'amount' => $rec->total_amount, 'payment_method' => $r[11], 'cash_received' => $cash,
                    'change_amount' => $cash ? $cash - $rec->total_amount : null,
                    'gcash_reference' => $r[11] === 'gcash' ? '10'.str_pad((string) ($n * 7919), 11, '0', STR_PAD_LEFT) : null,
                    'payment_date' => $paidAt,
                ]);
                $days = (int) $rec->items->max('warranty_days');
                $rec->update(['released_at' => $paidAt, 'warranty_until' => $days ? $paidAt->copy()->addDays($days)->toDateString() : null]);
            }
        }

        // Customer requests from the portal
        $ana = $c['Reyes, Ana'];
        Booking::create(['booking_no' => 'BK-0005', 'customer_id' => $c['Medina, Paul']->id, 'branch_id' => $blvd->id, 'gadget_type' => 'Phone', 'brand' => 'Apple', 'model' => 'iPhone 11', 'problem' => 'Cracked screen', 'preferred_date' => now()->subDay()->toDateString(), 'time_slot' => 'Morning', 'status' => 'confirmed', 'handled_by' => $mark->id]);
        Booking::create(['booking_no' => 'BK-0006', 'customer_id' => $c['Navarro, Joy']->id, 'branch_id' => $nccc->id, 'gadget_type' => 'Laptop', 'brand' => 'Lenovo', 'model' => 'IdeaPad 3', 'problem' => 'No power', 'preferred_date' => now()->addDays(2)->toDateString(), 'time_slot' => 'Afternoon']);
        Booking::create(['booking_no' => 'BK-0007', 'customer_id' => $ana->id, 'branch_id' => $blvd->id, 'gadget_type' => 'Action camera', 'brand' => 'Insta360', 'model' => 'GO 3', 'problem' => 'Won’t charge', 'description' => 'The light doesn’t turn on when plugged in.', 'preferred_date' => now()->addDay()->toDateString(), 'time_slot' => 'Morning']);
        $graceRepair = RepairRecord::where('customer_id', $c['Lee, Grace']->id)->first();
        WarrantyClaim::create(['claim_no' => 'WC-0002', 'repair_record_id' => RepairRecord::where('customer_id', $c['Tan, Iris']->id)->first()->id, 'customer_id' => $c['Tan, Iris']->id, 'branch_id' => $blvd->id, 'issue' => 'Touch stopped working on one side.', 'status' => 'approved', 'handled_by' => $mark->id]);
        WarrantyClaim::create(['claim_no' => 'WC-0003', 'repair_record_id' => $graceRepair->id, 'customer_id' => $c['Lee, Grace']->id, 'branch_id' => $blvd->id, 'issue' => 'Lines came back on the display.']);
        PaymentReference::create(['repair_record_id' => RepairRecord::where('repair_no', 'RT-1042')->value('id'), 'customer_id' => $c['Diaz, Lara']->id, 'reference_no' => '1009876543210', 'amount' => RepairRecord::where('repair_no', 'RT-1042')->value('total_amount')]);
    }
}
