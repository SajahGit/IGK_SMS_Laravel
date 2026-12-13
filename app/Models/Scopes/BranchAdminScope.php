<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\DB;

/**
 * Hard branch isolation for Branch Admins only (other roles keep their
 * existing behaviour). Rows are limited to the admin's branch either through
 * their own branch_id column, or through a parent table that owns branch_id.
 * Rows whose owner cannot be resolved are hidden (fail closed).
 */
class BranchAdminScope implements Scope
{
    /**
     * @param  string|null  $foreignKey  child column pointing at the parent (null = own branch_id)
     * @param  string|null  $parentTable  table holding branch_id for the parent
     * @param  bool         $viaClassSubject  true for rows reached through class_subject.class_id -> classes
     */
    public function __construct(
        private ?string $foreignKey = null,
        private ?string $parentTable = null,
        private bool $viaClassSubject = false,
    ) {}

    public function apply(Builder $builder, Model $model): void
    {
        $user = auth()->user();
        if (! $user || ! $user->isBranchAdmin()) {
            return;
        }

        $branchId = $user->branch_id;
        if ($branchId === null) {
            $builder->whereRaw('1 = 0');

            return;
        }

        if ($this->viaClassSubject) {
            $builder->whereIn($model->qualifyColumn('class_subject_id'), DB::table('class_subject')
                ->whereIn('class_id', DB::table('classes')->where('branch_id', $branchId)->select('id'))
                ->select('id'));

            return;
        }

        if ($this->foreignKey === null) {
            $builder->where($model->qualifyColumn('branch_id'), $branchId);

            return;
        }

        $builder->whereIn($model->qualifyColumn($this->foreignKey), DB::table($this->parentTable)
            ->where('branch_id', $branchId)->select('id'));
    }
}
