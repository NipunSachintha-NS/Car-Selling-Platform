<?php

/*
|--------------------------------------------------------------------------
| Showroom details
|--------------------------------------------------------------------------
|
| What the chat assistant tells customers. Keep these in step with the
| contact page (frontend/src/app/contact/page.tsx).
|
*/

return [
    'address' => 'No. 245, Galle Road, Colombo 03',
    'hours' => 'Monday to Saturday 8:30 AM – 6:30 PM, and Sunday 9:00 AM – 2:00 PM',
    // The same hours, day by day (24-hour clock), so the assistant can say whether a time suits. Null means closed all day.
    'opening_times' => [
        'monday' => ['08:30', '18:30'],
        'tuesday' => ['08:30', '18:30'],
        'wednesday' => ['08:30', '18:30'],
        'thursday' => ['08:30', '18:30'],
        'friday' => ['08:30', '18:30'],
        'saturday' => ['08:30', '18:30'],
        'sunday' => ['09:00', '14:00'],
    ],
    'timezone' => 'Asia/Colombo',
    'phone' => '+94 11 234 5678',
    // Also the WhatsApp number.
    'hotline' => '+94 77 123 4567',
    'sales_email' => 'sales@automart.lk',
    'inspections_email' => 'inspections@automart.lk',
];
