<?php

namespace App\Models\HouseLedger;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['key', 'value'])]
class Setting extends Model
{
    protected $table = 'ledger_settings';

    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public const REMINDER = 'reminder_message';

    public const DEFAULT_REMINDER = "Hi {name}, a reminder that the {month} rent for {room} is {amount}. Please let me know once you've transferred it. Thank you!";

    public static function reminder(): string
    {
        return static::find(self::REMINDER)?->value ?: self::DEFAULT_REMINDER;
    }
}
