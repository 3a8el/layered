{{-- A title in Brodaers. Gmail and Outlook ignore custom fonts, so titles are
     pictures of the text, with the real text as alt. To add or change one, make
     assets/images/email/title-<key>.png at 3x and list its text and size here.
     The Arabic ones are title-ar-<key>.png, in Baloo Bhaijaan 2. --}}
@php
    [$text, $width, $height] = [
        'almost-there' => ['Almost There!', 216, 42],
        'new-order' => ['New order!', 169, 42],
        'cancelled' => ["This one's cancelled", 314, 42],
        'reset-password' => ['Reset Your Password', 325, 42],
        'your-order' => ['Your Order', 105, 25],
        'delivery-details' => ['Delivery Details', 150, 25],
        'have-a-question' => ['Have a question? Reach out!', 242, 24],
        'find-us' => ['Find us on the web', 155, 24],
        'kitchen-schedule' => ['The kitchen schedule', 183, 24],
    ][$title];

    $arabic = [
        'almost-there' => ['فاضل خطوة!', 183, 50],
        'cancelled' => ['الطلب ده اتلغى', 214, 50],
        'your-order' => ['طلبكم', 60, 33],
        'delivery-details' => ['تفاصيل التوصيل', 152, 33],
        'have-a-question' => ['عندكم سؤال؟ كلمونا', 162, 28],
        'find-us' => ['هتلاقونا هنا', 96, 28],
        'kitchen-schedule' => ['مواعيد المطبخ', 119, 28],
    ][$title] ?? null;

    $file = $title;
    if ($arabic && app()->isLocale('ar')) {
        [$text, $width, $height] = $arabic;
        $file = "ar-{$title}";
    }
@endphp
<img src="{{ rtrim(config('app.frontend_url'), '/') }}/assets/images/email/title-{{ $file }}.png" alt="{{ $text }}" width="{{ $width }}" style="display:inline-block; width:{{ $width }}px; max-width:100%; height:auto; border:0;">
