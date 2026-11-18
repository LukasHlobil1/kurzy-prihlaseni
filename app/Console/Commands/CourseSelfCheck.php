<?php

namespace App\Console\Commands;

use App\Models\Course;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Automatická kontrola: vytvoří kurz a ověří, že je opravdu uložen v databázi.
 * Vše běží v transakci, která se na konci vrátí – v databázi nic nezůstane.
 *
 *   php artisan courses:self-check
 */
class CourseSelfCheck extends Command
{
    protected $signature = 'courses:self-check';

    protected $description = 'Vytvoří testovací kurz a ověří jeho uložení v databázi';

    public function handle(): int
    {
        $code = 'CHECK-'.Str::upper(Str::random(8));
        $data = [
            'name' => 'Automatická kontrola',
            'code' => $code,
            'capacity' => 12,
            'starts_at' => now()->addWeek()->startOfMinute(),
        ];

        DB::beginTransaction();

        try {
            $created = Course::create($data);
            $this->line("Vytvořen kurz #{$created->id} s kódem {$code}.");

            // Načteme kurz znovu přímo z databáze (ne z paměti) a porovnáme hodnoty.
            $stored = Course::query()->where('code', $code)->first();

            $checks = [
                'kurz nalezen v databázi' => $stored !== null,
                'název souhlasí' => $stored?->name === $data['name'],
                'kapacita souhlasí' => $stored?->capacity === $data['capacity'],
                'termín souhlasí' => $stored?->starts_at?->equalTo($data['starts_at']) === true,
                'kód je jedinečný' => Course::where('code', $code)->count() === 1,
            ];

            foreach ($checks as $label => $ok) {
                $ok ? $this->info("  ✔ $label") : $this->error("  ✘ $label");
            }

            $passed = ! in_array(false, $checks, true);
        } catch (Throwable $e) {
            $this->error('Kontrola selhala výjimkou: '.$e->getMessage());
            $passed = false;
        } finally {
            DB::rollBack();
        }

        if ($passed) {
            $this->info('OK – kurz byl úspěšně vytvořen a uložen (testovací data odstraněna).');

            return self::SUCCESS;
        }

        $this->error('CHYBA – kurz se nepodařilo správně uložit.');

        return self::FAILURE;
    }
}
