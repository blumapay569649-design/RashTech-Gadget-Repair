<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Remove spaces, dashes and brackets from saved contact numbers so they stay in one piece. */
    public function up(): void
    {
        $columns = [
            'users' => 'phone',
            'customers' => 'contact_number',
            'branches' => 'contact_number',
            'suppliers' => 'phone',
        ];

        foreach ($columns as $table => $column) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            DB::table($table)->whereNotNull($column)->orderBy('id')->chunkById(200, function ($rows) use ($table, $column) {
                foreach ($rows as $row) {
                    $clean = $this->clean((string) $row->{$column});
                    if ($clean !== $row->{$column}) {
                        DB::table($table)->where('id', $row->id)->update([$column => $clean]);
                    }
                }
            });
        }
    }

    private function clean(string $value): string
    {
        $plus = str_starts_with(trim($value), '+') ? '+' : '';

        return $plus.preg_replace('/\D/', '', $value);
    }

    public function down(): void
    {
        // The old spacing is not restored.
    }
};
