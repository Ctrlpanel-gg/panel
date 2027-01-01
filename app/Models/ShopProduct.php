<?php

namespace App\Models;

use App\Facades\Currency;
use App\Settings\GeneralSettings;
use Hidehalo\Nanoid\Client;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use NumberFormatter;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\CausesActivity;
use Spatie\Activitylog\Traits\LogsActivity;

class ShopProduct extends Model
{
    use LogsActivity, CausesActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    /**
     * @var bool
     */
    public $incrementing = false;

    /**
     * @var string[]
     */
    protected $fillable = [
        'type',
        'price',
        'description',
        'display',
        'currency_code',
        'quantity',
        'disabled',
    ];

    /**
     * Set the price to be in cents.
     *
     * @return Attribute
     */
    protected function price(): Attribute
    {
        return Attribute::make(
            set: fn ($value) => Currency::prepareForDatabase($value)
        );
    }

    /**
     * Set the quantity to be in cents if the type is Credits.
     *
     * @return Attribute
     */
    protected function quantity(): Attribute
    {
        return Attribute::make(
            set: fn ($value) => $this->type === 'Credits'
                ? Currency::prepareForDatabase($value)
                : $value
        );
    }

    public static function boot()
    {
        parent::boot();

        static::creating(function (ShopProduct $shopProduct) {
            $client = new Client();

            $shopProduct->{$shopProduct->getKeyName()} = $client->generateId($size = 21);
        });
    }

    /**
     * @description Returns the tax in % taken from the Configuration
     *
     * @return int
     */
    public function getTaxPercent()
    {
        $generalSettings = new GeneralSettings();
        $tax = $generalSettings->sales_tax;

        return $tax < 0 ? 0 : $tax;
    }

    public function getPriceAfterDiscount(): int
    {
        $price = (int) $this->price;
        $discountPercent = (int) PartnerDiscount::getDiscount();

        return resolve(\App\Helpers\CurrencyHelper::class)->calculatePercentage($price, 100 - $discountPercent);
    }

    /**
     * @description Returns the tax as Number
     *
     * @return int
     */
    public function getTaxValue(?int $price = null): int
    {
        $price ??= $this->getPriceAfterDiscount();
        $taxBasisPoints = (int) round((float) $this->getTaxPercent() * 100);

        return resolve(\App\Helpers\CurrencyHelper::class)->calculateBasisPoints($price, $taxBasisPoints);
    }

    /**
     * @description Returns the full price of a Product including tax
     *
     * @return int
     */
    public function getTotalPrice(): int
    {
        return $this->getPriceAfterDiscount() + $this->getTaxValue();
    }
}
