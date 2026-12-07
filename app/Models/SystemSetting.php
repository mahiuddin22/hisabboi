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

    /**
     * মোবাইল অ্যাপ ও এপিকে সংক্রান্ত সেটিংস (শুধুমাত্র ওয়েব প্যানেলের জন্য)
     */
    public static function getMobileApp(): array
    {
        return [
            'app_name'        => static::get('mobile_app_name', 'হিসাববই মোবাইল অ্যাপ'),
            'version'         => static::get('mobile_app_version', '1.0.0'),
            'min_android'     => static::get('mobile_app_min_android', 'Android 7.0+'),
            'release_notes'   => static::get('mobile_app_release_notes', 'দ্রুত বিলিং, বাকি হিসাব এবং দোকানের লাইভ রিপোর্ট দেখতে আমাদের অফিসিয়াল অ্যান্ড্রয়েড অ্যাপটি ব্যবহার করুন।'),
            'apk_path'        => static::get('mobile_app_apk_path'),
            'apk_filename'    => static::get('mobile_app_apk_filename'),
            'apk_size'        => static::get('mobile_app_apk_size'),
            'apk_updated_at'  => static::get('mobile_app_apk_updated_at'),
            'is_active'       => static::get('mobile_app_is_active', '1') === '1',
        ];
    }
}
