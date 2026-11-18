<?php

namespace Database\Seeders;

use App\Enums\EnrollmentStatus;
use App\Models\Course;
use App\Models\Participant;
use App\Services\EnrollmentService;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Ukázková data – kurzy, účastníci a přihlášky v různých stavech. */
    public function run(EnrollmentService $service): void
    {
        $courses = collect([
            ['name' => 'Základy PHP', 'code' => 'PHP-101', 'capacity' => 3, 'starts_at' => now()->addDays(7)->setTime(9, 0)],
            ['name' => 'Laravel pro pokročilé', 'code' => 'LAR-201', 'capacity' => 10, 'starts_at' => now()->addDays(21)->setTime(13, 0)],
            ['name' => 'SQL a návrh databází', 'code' => 'SQL-110', 'capacity' => 8, 'starts_at' => now()->addMonths(2)->setTime(10, 0)],
            ['name' => 'Git v týmu', 'code' => 'GIT-050', 'capacity' => 2, 'starts_at' => now()->subDays(10)->setTime(16, 0)],
        ])->map(fn ($c) => Course::create($c));

        $participants = collect([
            ['name' => 'Jana Nováková', 'email' => 'jana.novakova@example.com'],
            ['name' => 'Petr Svoboda', 'email' => 'petr.svoboda@example.com'],
            ['name' => 'Lucie Dvořáková', 'email' => 'lucie.dvorakova@example.com'],
            ['name' => 'Tomáš Černý', 'email' => 'tomas.cerny@example.com'],
            ['name' => 'Eva Procházková', 'email' => 'eva.prochazkova@example.com'],
            ['name' => 'Martin Kučera', 'email' => 'martin.kucera@example.com'],
        ])->map(fn ($p) => Participant::create($p));

        [$php, $laravel, $sql, $git] = $courses->all();

        // PHP-101: plně obsazený kurz
        foreach ($participants->take(3) as $p) {
            $service->enroll($php, $p);
        }

        // LAR-201: jedna přihláška zrušená
        foreach ($participants->slice(2, 3) as $p) {
            $service->enroll($laravel, $p);
        }
        $service->cancel($laravel->enrollments()->first());

        // GIT-050: proběhlý kurz s dokončenými přihláškami
        foreach ($participants->slice(4, 2) as $p) {
            $service->complete($service->enroll($git, $p));
        }

        // SQL-110 zůstává prázdný
    }
}
