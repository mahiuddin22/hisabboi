<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>পাসওয়ার্ড রিসেট</title>
</head>
<body style="font-family: 'Hind Siliguri', Arial, sans-serif; background-color: #f8fafc; margin: 0; padding: 24px; color: #1e293b;">
    <div style="max-width: 520px; margin: 0 auto; background-color: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.05);">
        
        <!-- ব্র্যান্ড হেডার -->
        <div style="background: linear-gradient(135deg, #0f172a, #064e3b); padding: 32px 24px; text-align: center; color: #ffffff;">
            <div style="width: 54px; height: 54px; background: rgba(16, 185, 129, 0.2); border: 1px solid rgba(16, 185, 129, 0.4); border-radius: 14px; margin: 0 auto 12px; display: flex; align-items: center; justify-content: center;">
                <span style="font-size: 26px;">🏪</span>
            </div>
            <h1 style="margin: 0; font-size: 20px; font-weight: 700; letter-spacing: 0.5px;">হিসাববই (HisabBoi)</h1>
            <p style="margin: 4px 0 0; font-size: 13px; color: #94a3b8;">পাসওয়ার্ড রিসেট ও নিরাপত্তা ভেরিফিকেশন</p>
        </div>

        <!-- মূল বার্তা -->
        <div style="padding: 32px 24px;">
            <p style="font-size: 15px; font-weight: 600; margin: 0 0 12px;">প্রিয় {{ $user->name }},</p>
            <p style="font-size: 13px; line-height: 1.6; color: #475569; margin: 0 0 24px;">
                আপনার হিসাববই (HisabBoi) অ্যাকাউন্টের পাসওয়ার্ড পরিবর্তন করার জন্য একটি অনুরোধ পাওয়া গেছে। পাসওয়ার্ড রিসেট করতে নিচের বাটনে ক্লিক করুন:
            </p>

            <!-- বাটন -->
            <div style="text-align: center; margin: 30px 0;">
                <a href="{{ $resetUrl }}" style="background-color: #059669; color: #ffffff; text-decoration: none; padding: 13px 28px; border-radius: 10px; font-weight: 700; font-size: 14px; display: inline-block; box-shadow: 0 4px 10px rgba(5, 150, 105, 0.3);">
                    🔑 পাসওয়ার্ড রিসেট করুন
                </a>
            </div>

            <p style="font-size: 12px; color: #64748b; margin: 24px 0 0; line-height: 1.5;">
                ⚠️ এই লিংকটি আগামী <strong>৬০ মিনিট</strong> পর্যন্ত সক্রিয় থাকবে। আপনি যদি এই পাসওয়ার্ড পরিবর্তনের অনুরোধ না করে থাকেন, তবে কোনো ব্যবস্থা নেওয়ার প্রয়োজন নেই।
            </p>

            <!-- বিকল্প লিংক -->
            <div style="margin-top: 24px; padding-top: 20px; border-top: 1px solid #f1f5f9; font-size: 11px; color: #94a3b8; word-break: break-all;">
                বাটনে কাজ না করলে নিচের লিংকটি ব্রাউজারে পেস্ট করুন:<br>
                <a href="{{ $resetUrl }}" style="color: #059669;">{{ $resetUrl }}</a>
            </div>
        </div>

        <!-- ফুটার -->
        <div style="background-color: #f8fafc; padding: 16px 24px; text-align: center; border-top: 1px solid #e2e8f0; font-size: 11px; color: #94a3b8;">
            &copy; {{ date('Y') }} হিসাববই (HisabBoi)। সর্বস্বত্ব সংরক্ষিত।
        </div>
    </div>
</body>
</html>
