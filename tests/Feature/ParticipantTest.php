<?php

namespace Tests\Feature;

use App\Models\Participant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ParticipantTest extends TestCase
{
    use RefreshDatabase;

    public function test_participant_can_be_created(): void
    {
        $this->post(route('participants.store'), ['name' => 'Jana Nováková', 'email' => 'Jana@Example.com'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('participants', ['name' => 'Jana Nováková', 'email' => 'jana@example.com']);
    }

    public static function invalidEmails(): array
    {
        return [
            'bez zavináče' => ['jana.example.com'],
            'bez domény' => ['jana@'],
            'mezera' => ['jana novak@example.com'],
            'prázdný' => [''],
        ];
    }

    #[DataProvider('invalidEmails')]
    public function test_email_must_be_valid(string $email): void
    {
        $this->post(route('participants.store'), ['name' => 'Jana', 'email' => $email])
            ->assertSessionHasErrors('email');

        $this->assertDatabaseCount('participants', 0);
    }

    public function test_email_must_be_unique_case_insensitive(): void
    {
        Participant::factory()->create(['email' => 'jana@example.com']);

        $this->post(route('participants.store'), ['name' => 'Jiná Jana', 'email' => 'JANA@example.com'])
            ->assertSessionHasErrors('email');

        $this->assertDatabaseCount('participants', 1);
    }

    public function test_participant_can_be_updated_and_keep_own_email(): void
    {
        $p = Participant::factory()->create(['email' => 'jana@example.com']);

        $this->put(route('participants.update', $p), ['name' => 'Jana Svobodová', 'email' => 'jana@example.com'])
            ->assertSessionHasNoErrors();

        $this->assertSame('Jana Svobodová', $p->fresh()->name);
    }

    public function test_participant_pages_render_and_delete(): void
    {
        $p = Participant::factory()->create(['name' => 'Petr Svoboda']);

        $this->get(route('participants.index'))->assertOk()->assertSee('Petr Svoboda');
        $this->get(route('participants.show', $p))->assertOk();
        $this->get(route('participants.edit', $p))->assertOk();

        $this->delete(route('participants.destroy', $p))->assertRedirect(route('participants.index'));
        $this->assertModelMissing($p);
    }
}
