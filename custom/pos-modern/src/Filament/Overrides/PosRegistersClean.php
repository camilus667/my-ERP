<?php

namespace Aureus\PosModern\Filament\Overrides;

use Filament\Notifications\Notification;
use Throwable;
use Webkul\PointOfSale\Facades\PointOfSale;
use Webkul\PointOfSale\Filament\Admin\Pages\Registers;
use Webkul\PointOfSale\Models\Config;

class PosRegistersClean extends Registers
{
    protected string $view = 'pos-modern::filament.pages.registers-clean';

    public function openRegister(int $configId, bool $newTab = false): ?string
    {
        $config = Config::find($configId);

        if (! $config) {
            return null;
        }

        try {
            PointOfSale::liveSessionFor($config) ?? PointOfSale::openSession($config);
        } catch (Throwable $exception) {
            Notification::make()
                ->danger()
                ->body($exception->getMessage())
                ->send();

            return null;
        }

        $url = url("/pos?config={$config->getKey()}");

        if ($newTab) {
            return $url;
        }

        $this->redirect($url);

        return null;
    }
}
