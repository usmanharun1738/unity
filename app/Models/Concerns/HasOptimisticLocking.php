<?php

namespace App\Models\Concerns;

use App\Exceptions\StaleModelException;
use Illuminate\Database\Eloquent\Builder;

trait HasOptimisticLocking
{
    public static function bootHasOptimisticLocking(): void
    {
        static::creating(function ($model): void {
            if ($model->getAttribute('version') === null) {
                $model->setAttribute('version', 1);
            }
        });
    }

    /**
     * Perform an atomic version-checked update to prevent silent concurrent overwrites.
     *
     * @throws StaleModelException
     */
    protected function performUpdate(Builder $query): bool
    {
        if ($this->fireModelEvent('updating') === false) {
            return false;
        }

        if ($this->usesTimestamps()) {
            $this->updateTimestamps();
        }

        $dirty = $this->getDirty();

        if ($dirty === []) {
            return true;
        }

        $expectedVersion = (int) ($this->getOriginal('version') ?? $this->getAttribute('version') ?? 1);
        $this->setAttribute('version', $expectedVersion + 1);
        $dirty = $this->getDirty();

        $affected = $this->setKeysForSaveQuery($query)
            ->where($this->qualifyColumn('version'), $expectedVersion)
            ->update($dirty);

        if ($affected === 0) {
            $this->setAttribute('version', $expectedVersion);

            throw new StaleModelException(static::class, $this->getKey(), $expectedVersion);
        }

        $this->syncChanges();
        $this->fireModelEvent('updated', false);

        return true;
    }
}
