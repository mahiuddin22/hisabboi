<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SystemSetting extends Model
{
    use HasFactory;

    protected $fillable = ['key', 'value'];

    /**
     * সেটিং ভ্যালু পুনরুদ্ধার
     */
    public static function get(string $key, $default = null)
    {
        $setting = static::where('key', $key)->first();
        return $setting ? $setting->value : $default;
    }

    /**
     * সেটিং সংরক্ষণ বা আপডেট
     */
    public static function set(string $key, $value): self
    {
        return static::updateOrCreate(
            ['key' => $key],
            ['value' => is_bool($value) ? ($value ? '1' : '0') : (string) $value]
        );
    }

    /**
     * হেল্পলাইন সংক্রান্ত সেটিংস
     */
    public static function getHelpline(): array
    {
        return [
            'phone'     => static::get('helpline_phone', '+880 1700-000000'),
            'whatsapp'  => static::get('helpline_whatsapp', '+880 1700-000000'),
            'email'     => static::get('helpline_email', 'support@hisabboi.com'),
            'hours'     => static::get('helpline_hours', 'সকাল ৯:০০ - রাত ১০:০০ (প্রতিদিন)'),
            'note'      => static::get('helpline_note', 'যেকোনো কারিগরি সহায়তা বা অনুসন্ধানের জন্য হেল্পলাইনে সরাসরি যোগাযোগ করুন।'),
            'is_active' => static::get('helpline_is_active', '1') === '1',
        ];
    }
}
