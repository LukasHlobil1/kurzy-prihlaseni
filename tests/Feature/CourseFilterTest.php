<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourseFilterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $full = Course::factory()->create(['name' => 'Plny kurz', 'code' => 'FULL-1', 'capacity' => 1, 'starts_at' => '2026-12-05 10:00']);
        Enrollment::factory()->for($full)->create();

        $partly = Course::factory()->create(['name' => 'Castecne obsazeny', 'code' => 'PART-1', 'capacity' => 3, 'starts_at' => '2026-12-20 10:00']);
        Enrollment::factory()->for($partly)->create();
        Enrollment::factory()->cancelled()->for($partly)->create();

        Course::factory()->create(['name' => 'Lednovy kurz', 'code' => 'JAN-1', 'capacity' => 5, 'starts_at' => '2027-01-15 10:00']);

        // Plný kurz, kde je jedna přihláška zrušená a druhá dokončená → stále plný.
        $done = Course::factory()->create(['name' => 'Dokonceny kurz', 'code' => 'DONE-1', 'capacity' => 1, 'starts_at' => '2026-12-10 10:00']);
        Enrollment::factory()->completed()->for($done)->create();
        Enrollment::factory()->cancelled()->for($done)->create();
    }

    public function test_filter_by_date_range(): void
    {
        $this->get(route('courses.index', ['from' => '2026-12-01', 'to' => '2026-12-31']))
            ->assertOk()
            ->assertSee('Plny kurz')
            ->assertSee('Castecne obsazeny')
            ->assertDontSee('Lednovy kurz');
    }

    public function test_to_date_includes_whole_day(): void
    {
        $this->get(route('courses.index', ['to' => '2026-12-05']))
            ->assertSee('Plny kurz')
            ->assertDontSee('Castecne obsazeny');
    }

    public function test_filter_only_courses_with_free_seats(): void
    {
        $this->get(route('courses.index', ['available' => 1]))
            ->assertOk()
            ->assertDontSee('Plny kurz')
            ->assertDontSee('Dokonceny kurz')
            ->assertSee('Castecne obsazeny')   // zrušená přihláška místo neobsazuje
            ->assertSee('Lednovy kurz');
    }

    public function test_combined_filters(): void
    {
        $this->get(route('courses.index', ['from' => '2026-12-01', 'to' => '2026-12-31', 'available' => 1]))
            ->assertSee('Castecne obsazeny')
            ->assertDontSee('Plny kurz')
            ->assertDontSee('Lednovy kurz');
    }

    public function test_invalid_range_shows_error(): void
    {
        $this->get(route('courses.index', ['from' => '2026-12-31', 'to' => '2026-12-01']))
            ->assertSessionHasErrors('to');
    }

    public function test_scope_counts_free_seats(): void
    {
        $codes = Course::withFreeSeats()->pluck('code')->sort()->values()->all();
        $this->assertSame(['JAN-1', 'PART-1'], $codes);

        $part = Course::withOccupancy()->where('code', 'PART-1')->first();
        $this->assertSame(1, $part->occupiedSeats());
        $this->assertSame(2, $part->freeSeats());
    }
}
