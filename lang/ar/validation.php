<?php

/*
| Arabic validation messages. Laravel uses these automatically because
| APP_LOCALE=ar. Only the rules this project uses are listed; any other rule
| falls back to English (APP_FALLBACK_LOCALE=en).
*/

return [
    'after' => 'يجب أن يكون :attribute تاريخًا بعد :date.',
    'after_or_equal' => 'يجب أن يكون :attribute تاريخًا مساويًا لـ :date أو بعده.',
    'array' => 'يجب أن يكون :attribute قائمة.',
    'before' => 'يجب أن يكون :attribute تاريخًا قبل :date.',
    'before_or_equal' => 'يجب أن يكون :attribute تاريخًا مساويًا لـ :date أو قبله.',
    'boolean' => 'يجب أن تكون قيمة :attribute صحيحة أو خاطئة.',
    'date' => ':attribute ليس تاريخًا صحيحًا.',
    'date_format' => 'يجب أن يكون :attribute بالشكل :format.',
    'decimal' => 'يجب أن يحتوي :attribute على :decimal منازل عشرية.',
    'distinct' => 'قيمة :attribute مكررة.',
    'enum' => 'القيمة المختارة لـ :attribute غير صحيحة.',
    'exists' => 'القيمة المختارة لـ :attribute غير موجودة.',
    'gt' => [
        'numeric' => 'يجب أن يكون :attribute أكبر من :value.',
    ],
    'in' => 'القيمة المختارة لـ :attribute غير صحيحة.',
    'integer' => 'يجب أن يكون :attribute عددًا صحيحًا.',
    'max' => [
        'array' => 'يجب ألا يحتوي :attribute على أكثر من :max عناصر.',
        'numeric' => 'يجب ألا يكون :attribute أكبر من :max.',
        'string' => 'يجب ألا يزيد :attribute عن :max حرفًا.',
    ],
    'min' => [
        'array' => 'يجب أن يحتوي :attribute على :min عنصر على الأقل.',
        'numeric' => 'يجب أن يكون :attribute :min على الأقل.',
        'string' => 'يجب أن يتكون :attribute من :min أحرف على الأقل.',
    ],
    'numeric' => 'يجب أن يكون :attribute رقمًا.',
    'present' => 'يجب إرسال :attribute.',
    'regex' => 'صيغة :attribute غير صحيحة.',
    'required' => 'حقل :attribute مطلوب.',
    'required_with' => 'حقل :attribute مطلوب عند تحديد :values.',
    'string' => 'يجب أن يكون :attribute نصًا.',
    'unique' => 'قيمة :attribute مستخدمة من قبل.',

    // Field names shown inside the messages above (instead of "mobile", ...).
    'attributes' => [
        'name' => 'الاسم',
        'mobile' => 'رقم الموبايل',
        'password' => 'كلمة السر',
        'category_id' => 'التصنيف',
        'author' => 'المؤلف',
        'available_quantity' => 'الكمية المتوفرة',
        'price' => 'السعر',
        'description' => 'الوصف',
        'search' => 'نص البحث',
        'by' => 'نوع البحث',
        'book_id' => 'الكتاب',
        'books' => 'الكتب',
        'books.*.book_id' => 'الكتاب',
        'books.*.due_date' => 'تاريخ الإرجاع',
        'address' => 'العنوان',
        'address.city' => 'المدينة',
        'address.area' => 'المنطقة',
        'address.street' => 'الشارع',
        'address.details' => 'التفاصيل',
        'status' => 'حالة الطلبية',
        'payment_status' => 'حالة الدفع',
        'fcm_token' => 'رمز الجهاز',
        'from' => 'تاريخ البداية',
        'to' => 'تاريخ النهاية',
        'period' => 'الفترة',
        'top' => 'عدد الكتب',
    ],
];
