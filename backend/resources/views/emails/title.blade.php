{{-- A title in Brodaers. Gmail and Outlook ignore custom fonts, so titles are
     pictures of the text, with the real text as alt. To add or change one, make
     assets/images/email/title-<key>.png at 3x and list its text and size here. --}}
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
@endphp
<img src="{{ rtrim(config('app.frontend_url'), '/') }}/assets/images/email/title-{{ $title }}.png" alt="{{ $text }}" width="{{ $width }}" style="display:inline-block; width:{{ $width }}px; max-width:100%; height:auto; border:0;">
