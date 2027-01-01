<?php

namespace App\Extensions\PaymentGateways\Stripe\Support;

use RuntimeException;

final class StripeMoney
{
    private const ZERO_DECIMAL_CURRENCIES = [
        'BIF', 'CLP', 'DJF', 'GNF', 'JPY', 'KMF', 'KRW', 'MGA', 'PYG', 'RWF', 'VND', 'VUV', 'XAF', 'XOF', 'XPF',
    ];

    private const THREE_DECIMAL_CURRENCIES = [
        'BHD', 'JOD', 'KWD', 'OMR', 'TND',
    ];

    private const MINIMUM_PRICE_MILLI_UNITS = [
        'AED' => 2000,
        'ARS' => 500,
        'AUD' => 500,
        'BRL' => 500,
        'CAD' => 500,
        'CHF' => 500,
        'COP' => 500,
        'CZK' => 15000,
        'DKK' => 2500,
        'EUR' => 500,
        'GBP' => 300,
        'HKD' => 4000,
        'HUF' => 175000,
        'IDR' => 500,
        'ILS' => 500,
        'INR' => 500,
        'JPY' => 50000,
        'KRW' => 50000,
        'MXN' => 10000,
        'MYR' => 2000,
        'NOK' => 3000,
        'NZD' => 500,
        'PHP' => 500,
        'PLN' => 2000,
        'RON' => 2000,
        'RUB' => 500,
        'SEK' => 3000,
        'SGD' => 500,
        'THB' => 10000,
        'USD' => 500,
        'ZAR' => 500,
    ];

    private const SUPPORTED_CURRENCIES = [
        'AED', 'AFN', 'ALL', 'AMD', 'ANG', 'AOA', 'ARS', 'AUD', 'AWG', 'AZN',
        'BAM', 'BBD', 'BDT', 'BIF', 'BMD', 'BND', 'BOB', 'BRL', 'BSD', 'BWP',
        'BYN', 'BZD', 'CAD', 'CDF', 'CHF', 'CLP', 'CNY', 'COP', 'CRC', 'CVE',
        'CZK', 'DJF', 'DKK', 'DOP', 'DZD', 'EGP', 'ETB', 'EUR', 'FJD', 'FKP',
        'GBP', 'GEL', 'GIP', 'GMD', 'GNF', 'GTQ', 'GYD', 'HKD', 'HNL', 'HTG',
        'HUF', 'IDR', 'ILS', 'INR', 'ISK', 'JMD', 'JPY', 'KES', 'KGS', 'KHR',
        'KMF', 'KRW', 'KYD', 'KZT', 'LAK', 'LBP', 'LKR', 'LRD', 'LSL', 'MAD',
        'MDL', 'MGA', 'MKD', 'MMK', 'MNT', 'MOP', 'MUR', 'MVR', 'MWK', 'MXN',
        'MYR', 'MZN', 'NAD', 'NGN', 'NIO', 'NOK', 'NPR', 'NZD', 'PAB', 'PEN',
        'PGK', 'PHP', 'PKR', 'PLN', 'PYG', 'QAR', 'RON', 'RSD', 'RUB', 'RWF',
        'SAR', 'SBD', 'SCR', 'SEK', 'SGD', 'SHP', 'SLE', 'SOS', 'SRD', 'STD',
        'SZL', 'THB', 'TJS', 'TOP', 'TRY', 'TTD', 'TWD', 'TZS', 'UAH', 'UGX',
        'USD', 'UYU', 'UZS', 'VND', 'VUV', 'WST', 'XAF', 'XCD', 'XCG', 'XOF',
        'XPF', 'YER', 'ZAR', 'ZMW',
    ];

    /**
     * @return array<int, string>
     */
    public static function supportedCurrencies(): array
    {
        return self::SUPPORTED_CURRENCIES;
    }

    public static function supportsCurrency(string $currencyCode): bool
    {
        return in_array(strtoupper($currencyCode), self::SUPPORTED_CURRENCIES, true);
    }

    public static function minimumPriceInMilliUnits(string $currencyCode): ?int
    {
        return self::MINIMUM_PRICE_MILLI_UNITS[strtoupper($currencyCode)] ?? null;
    }

    public static function minimumPrice(string $currencyCode): ?float
    {
        $minimum = self::minimumPriceInMilliUnits($currencyCode);

        return $minimum === null ? null : $minimum / 1000;
    }

    public static function toStripeAmount(int $amountInMilliUnits, string $currencyCode): int
    {
        if ($amountInMilliUnits < 0) {
            throw new RuntimeException('Stripe amounts cannot be negative');
        }

        $currency = strtoupper($currencyCode);
        if (in_array($currency, self::ZERO_DECIMAL_CURRENCIES, true)) {
            return self::roundMilliUnits($amountInMilliUnits, 1000);
        }

        if (in_array($currency, self::THREE_DECIMAL_CURRENCIES, true)) {
            return $amountInMilliUnits;
        }

        return self::roundMilliUnits($amountInMilliUnits, 10);
    }

    private static function roundMilliUnits(int $amount, int $divisor): int
    {
        $whole = intdiv($amount, $divisor);
        $remainder = $amount % $divisor;
        $roundingThreshold = intdiv($divisor, 2) + ($divisor % 2);

        return $whole + ($remainder >= $roundingThreshold ? 1 : 0);
    }
}
