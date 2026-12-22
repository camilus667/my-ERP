<?php

namespace Aureus\ContactsCustom;

use Aureus\ContactsCustom\Filament\Pages\RetailCreatePartner;
use Aureus\ContactsCustom\Filament\Pages\RetailEditPartner;
use Aureus\ContactsCustom\Filament\Pages\RetailListPartners;
use Illuminate\Support\ServiceProvider;

class ContactsCustomServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        if (class_exists(\Webkul\Contact\Filament\Resources\PartnerResource\Pages\ListPartners::class)) {
            $this->app->bind(
                \Webkul\Contact\Filament\Resources\PartnerResource\Pages\ListPartners::class,
                RetailListPartners::class,
            );
            $this->app->bind(
                \Webkul\Contact\Filament\Resources\PartnerResource\Pages\CreatePartner::class,
                RetailCreatePartner::class,
            );
            $this->app->bind(
                \Webkul\Contact\Filament\Resources\PartnerResource\Pages\EditPartner::class,
                RetailEditPartner::class,
            );
        }
    }
}
