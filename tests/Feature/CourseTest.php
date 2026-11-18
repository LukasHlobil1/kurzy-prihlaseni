<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CourseTest extends TestCase
{
    use RefreshDatabase;

    private function validData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Základy PHP',
            'code' => 'PHP-101',
            'capacity' => 12,
            'starts_at' => '2026-12-01 09:00:00',
        ], $overrides);
    }

    /** AUTOMATICKÁ KONTROLA: vytvoření kurzu přes formulář a ověření jeho uložení. */
    public function test_course_is_created_and_stored_in_database(): void
    {
        $response = $this->post(route('courses.store'), $this->validData());

        $course = Course::where('code', 'PHP-101')->first();
        $this->assertNotNull($course, 'Kurz nebyl uložen do databáze.');
        $response->assertRedirect(route('courses.show', $course));
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('courses', [
            'name' => 'Základy PHP',
            'code' => 'PHP-101',
            'capacity' => 12,
        ]);
        $this->assertSame('2026-12-01 09:00', $course->fresh()->starts_at->format('Y-m-d H:i'));
        $this->assertDatabaseCount('courses', 1);
    }

    public function test_self_check_command_passes(): void
    {
        $this->artisan('courses:self-check')
            ->expectsOutputToContain('OK')
            ->assertSuccessful();

        // Kontrola po sobě nic nenechá.
        $this->assertDatabaseCount('courses', 0);
    }

    public function test_course_code_is_normalized_to_uppercase(): void
    {
        $this->post(route('courses.store'), $this->validData(['code' => '  php-101 ']));

        $this->assertDatabaseHas('courses', ['code' => 'PHP-101']);
    }

    public function test_course_code_must_be_unique(): void
    {
        Course::factory()->create(['code' => 'PHP-101']);

        $this->post(route('courses.store'), $this->validData(['code' => 'php-101']))
            ->assertSessionHasErrors('code');

        $this->assertDatabaseCount('courses', 1);
    }

    public function test_course_can_keep_its_own_code_on_update(): void
    {
        $course = Course::factory()->create(['code' => 'PHP-101']);

        $this->put(route('courses.update', $course), $this->validData(['name' => 'Nový název']))
            ->assertSessionHasNoErrors();

        $this->assertSame('Nový název', $course->fresh()->name);
    }

    public static function invalidCapacities(): array
    {
        return [
            'nula' => [0],
            'záporná' => [-5],
            'desetinná' => [2.5],
            'text' => ['abc'],
            'prázdná' => [''],
        ];
    }

    #[DataProvider('invalidCapacities')]
    public function test_capacity_must_be_positive_integer(mixed $capacity): void
    {
        $this->post(route('courses.store'), $this->validData(['capacity' => $capacity]))
            ->assertSessionHasErrors('capacity');

        $this->assertDatabaseCount('courses', 0);
    }

    public function test_capacity_cannot_drop_below_occupied_seats(): void
    {
        $course = Course::factory()->create(['capacity' => 5]);
        Enrollment::factory()->count(3)->for($course)->create();

        $this->put(route('courses.update', $course), $this->validData(['code' => $course->code, 'capacity' => 2]))
            ->assertSessionHasErrors('capacity');

        $this->assertSame(5, $course->fresh()->capacity);
    }

    public function test_required_fields(): void
    {
        $this->post(route('courses.store'), [])
            ->assertSessionHasErrors(['name', 'code', 'capacity', 'starts_at']);
    }

    public function test_index_show_edit_pages_render(): void
    {
        $course = Course::factory()->create(['name' => 'Laravel kurz']);

        $this->get(route('courses.index'))->assertOk()->assertSee('Laravel kurz');
        $this->get(route('courses.show', $course))->assertOk()->assertSee('Obsazenost');
        $this->get(route('courses.create'))->assertOk();
        $this->get(route('courses.edit', $course))->assertOk();
    }

    public function test_course_can_be_deleted_with_its_enrollments(): void
    {
        $course = Course::factory()->create();
        Enrollment::factory()->for($course)->create();

        $this->delete(route('courses.destroy', $course))->assertRedirect(route('courses.index'));

        $this->assertModelMissing($course);
        $this->assertDatabaseCount('enrollments', 0);
    }
}
