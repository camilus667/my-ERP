<?php

namespace Aureus\PosModern\Filament\Overrides;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Webkul\PointOfSale\Filament\Admin\Clusters\Orders\Resources\OrderResource\Pages\ListOrders;

class PosListOrdersClean extends ListOrders
{
    protected static function isAdminUser(): bool
    {
        $user = Auth::user();
        if (! $user) {
            return false;
        }
        if (! empty($user->is_default)) {
            return true;
        }

        return method_exists($user, 'hasAnyRole')
            && $user->hasAnyRole(['Admin', 'admin', 'super_admin', 'Super Admin']);
    }

    protected function getTableQuery(): ?Builder
    {
        $query = parent::getTableQuery();

        if ($query && ! static::isAdminUser() && Auth::id()) {
            $userId = Auth::id();
            $query->where(function (Builder $q) use ($userId): void {
                $q->where('creator_id', $userId)
                    ->orWhere(function (Builder $sub) use ($userId): void {
                        $sub->whereNull('creator_id')->where('user_id', $userId);
                    });
            });
        }

        return $query;
    }
}
