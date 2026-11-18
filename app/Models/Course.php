<?php

namespace App\Models;

use App\Enums\EnrollmentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $code
 * @property int $capacity
 * @property Carbon $starts_at
 */
class Course extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'code', 'capacity', 'starts_at'];

    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'starts_at' => 'datetime',
        ];
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /** Přihlášky, které obsazují místo (enrolled + completed). */
    public function activeEnrollments(): HasMany
    {
        return $this->enrollments()->whereIn('status', EnrollmentStatus::occupyingValues());
    }

    public function participants(): BelongsToMany
    {
        return $this->belongsToMany(Participant::class, 'enrollments')
            ->withPivot(['id', 'status', 'enrolled_at'])
            ->withTimestamps();
    }

    public function occupiedSeats(): int
    {
        return $this->active_enrollments_count ?? $this->activeEnrollments()->count();
    }

    public function freeSeats(): int
    {
        return max(0, $this->capacity - $this->occupiedSeats());
    }

    public function isFull(): bool
    {
        return $this->freeSeats() === 0;
    }

    public function occupancyPercent(): int
    {
        return $this->capacity > 0
            ? (int) min(100, round($this->occupiedSeats() / $this->capacity * 100))
            : 0;
    }

    /** Načte počet obsazených míst jedním dotazem (active_enrollments_count). */
    public function scopeWithOccupancy(Builder $query): Builder
    {
        return $query->withCount('activeEnrollments');
    }

    /** Filtr podle termínu – od / do (včetně celého dne). */
    public function scopeStartingBetween(Builder $query, ?string $from, ?string $to): Builder
    {
        return $query
            ->when($from, fn (Builder $q) => $q->where('starts_at', '>=', Carbon::parse($from)->startOfDay()))
            ->when($to, fn (Builder $q) => $q->where('starts_at', '<=', Carbon::parse($to)->endOfDay()));
    }

    /** Pouze kurzy, které mají alespoň jedno volné místo. */
    public function scopeWithFreeSeats(Builder $query): Builder
    {
        $statuses = EnrollmentStatus::occupyingValues();
        $placeholders = implode(',', array_fill(0, count($statuses), '?'));

        return $query->whereRaw(
            "capacity > (select count(*) from enrollments where enrollments.course_id = courses.id and enrollments.status in ($placeholders))",
            $statuses
        );
    }
}
