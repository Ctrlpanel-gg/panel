<?php

namespace App\Models;

use App\Facades\Currency;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\CausesActivity;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Class Voucher
 */
class Voucher extends Model
{
    use HasFactory, LogsActivity, CausesActivity;

    public function tapActivity(Activity $activity, string $eventName): void
    {
        $properties = $activity->properties?->toArray() ?? [];

        foreach (['attributes', 'old'] as $section) {
            if (!isset($properties[$section]) || !is_array($properties[$section])) {
                continue;
            }

            if (array_key_exists('credits', $properties[$section]) && is_numeric($properties[$section]['credits'])) {
                $properties[$section]['credits'] = Currency::convertForDisplay((float) $properties[$section]['credits']);
            }
        }

        $activity->properties = $properties;

        // If the voucher is being updated or deleted (e.g. auto-deleted after use)
        // by a user who doesn't have the permission to manually edit vouchers,
        // we remove the causer so it's treated as a system action.
        if ($eventName === 'updated' || $eventName === 'deleted') {
            $causer = $activity->causer;
            if ($causer instanceof \App\Models\User && !$causer->can('admin.voucher.write')) {
                $activity->causer_id = null;
                $activity->causer_type = null;
            }
        }
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    /**
     * @var string[]
     */
    protected $fillable = [
        'memo',
        'code',
        'credits',
        'uses',
        'expires_at',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'expires_at' => 'datetime',
        'uses' => 'integer',
    ];

    /**
     * @var string[]
     */
    protected $appends = [
        'used',
        'status',
    ];

    /**
     * Set the credits to be in cents.
     *
     * @return Attribute
     */
    protected function credits(): Attribute
    {
        return Attribute::make(
            set: fn ($value) => Currency::prepareForDatabase($value)
        );
    }

    /**
     * @return int
     */
    public function getUsedAttribute()
    {
        return $this->users()->count();
    }

    /**
     * @return string
     */
    public function getStatusAttribute()
    {
        return $this->getStatus();
    }

    public static function boot()
    {
        parent::boot();

        static::deleting(function (Voucher $voucher) {
            $voucher->users()->detach();
        });
    }

    /**
     * @return BelongsToMany
     */
    public function users()
    {
        return $this->belongsToMany(User::class);
    }

    /**
     * @return string
     */
    public function getStatus()
    {
        if ($this->users()->count() >= $this->uses) {
            return 'USES_LIMIT_REACHED';
        }
        if (! is_null($this->expires_at)) {
            if ($this->expires_at->isPast()) {
                return __('EXPIRED');
            }
        }

        return __('VALID');
    }

    /**
     * @param  User  $user
     * @return float
     *
     * @throws ValidationException
     */
    public function redeem(User $user)
    {
        try {
            $user->increment('credits', $this->credits);
            $this->users()->attach($user);
            $this->logRedeem($user);

            // Check if we should delete the voucher immediately
            $voucherSettings = resolve(\App\Settings\VoucherSettings::class);
            if ($voucherSettings->delete_voucher_on_uses_reached && $this->used >= $this->uses) {
                $this->delete();
            }
        } catch (QueryException $exception) {
            //duplicate redemption blocked by the unique constraint
            if ($this->users()->where('id', '=', $user->id)->exists()) {
                throw ValidationException::withMessages([
                    'code' => __('You already redeemed this voucher code'),
                ]);
            }

            throw $exception;
        }

        return $this->credits;
    }

    /**
     * @param  User  $user
     * @return null
     */
    private function logRedeem(User $user)
    {
        activity()
            ->performedOn($this)
            ->causedBy($user)
            ->log('redeemed');

        return null;
    }
}
