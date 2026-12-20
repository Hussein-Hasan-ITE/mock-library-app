<?php

/*
| Server messages (Arabic). US-18: server messages stay in Arabic; the
| mobile app translates its own interface texts. Each key is used with
| __('messages.key') in the code.
*/

return [

    // General errors (bootstrap/app.php)
    'unauthenticated' => 'يجب تسجيل الدخول أولًا.',
    'forbidden' => 'ليس لديك صلاحية للقيام بهذا الإجراء.',
    'not_found' => 'العنصر المطلوب غير موجود.',
    'method_not_allowed' => 'طريقة الطلب غير مسموحة لهذا الرابط.',
    'too_many_requests' => 'محاولات كثيرة، يرجى المحاولة لاحقًا.',
    'server_error' => 'حدث خطأ في الخادم، يرجى المحاولة لاحقًا.',
    'validation_failed' => 'البيانات المدخلة غير صحيحة.',

    // Auth (US-01, US-02, US-03)
    'registered' => 'تم إنشاء الحساب بنجاح.',
    'logged_in' => 'تم تسجيل الدخول بنجاح.',
    'logged_out' => 'تم تسجيل الخروج بنجاح.',
    'invalid_credentials' => 'رقم الموبايل أو كلمة السر غير صحيح.',
    'mobile_format' => 'يجب أن يتكون رقم الموبايل من 10 أرقام وأن يبدأ بـ 09.',
    'mobile_taken' => 'رقم الموبايل مستخدم من قبل.',
    'device_token_saved' => 'تم حفظ رمز الجهاز.',

    // Categories and books (US-04 to US-09)
    'category_created' => 'تمت إضافة التصنيف بنجاح.',
    'category_exists' => 'هذا التصنيف موجود من قبل.',
    'category_empty' => 'لا توجد كتب في هذا التصنيف حاليًا.',
    'book_created' => 'تمت إضافة الكتاب بنجاح.',
    'book_updated' => 'تم تعديل الكتاب بنجاح.',
    'no_books_found' => 'لا توجد كتب مطابقة.',
    'no_books' => 'لا توجد كتب حاليًا.',
    'available' => 'متوفر',
    'unavailable' => 'غير متوفر حاليًا',

    // Cart and orders (US-10, US-11)
    'cart_added' => 'تمت إضافة الكتاب إلى السلة.',
    'cart_removed' => 'تمت إزالة الكتاب من السلة.',
    'already_in_cart' => 'هذا الكتاب موجود في السلة من قبل.',
    'book_unavailable_for_cart' => 'هذا الكتاب غير متوفر حاليًا ولا يمكن إضافته إلى السلة.',
    'not_in_cart' => 'هذا الكتاب غير موجود في السلة.',
    'cart_empty' => 'السلة فارغة.',
    'cart_mismatch' => 'يجب تحديد تاريخ إرجاع لكل كتاب في السلة، ولكتب السلة فقط.',
    'books_unavailable' => 'لا يمكن تأكيد الطلبية لأن هذه الكتب غير متوفرة حاليًا: :books',
    'order_created' => 'تم تأكيد الطلبية بنجاح، وهي الآن قيد التحضير.',
    'no_orders' => 'لا توجد طلبيات بعد.',

    // Order management (US-12, US-13)
    'status_updated' => 'تم تغيير حالة الطلبية إلى ":status".',
    'status_final' => 'الطلبية ":status" ولا يمكن تغيير حالتها بعد ذلك.',
    'status_not_next' => 'لا يمكن تغيير الحالة من ":from" إلى ":to"، الحالة التالية المسموحة هي ":next".',
    'books_unavailable_for_shipping' => 'لا يمكن تغيير الحالة إلى "تم الإرسال" لأن هذه الكتب غير متوفرة حاليًا: :books',
    'payment_updated' => 'تم تغيير حالة الدفع إلى "مدفوع".',
    'already_paid' => 'الطلبية مدفوعة من قبل.',
    'return_needs_delivered' => 'لا يمكن تسجيل الإرجاع إلا إذا كانت الطلبية "مستلمة".',
    'already_returned' => 'تم تسجيل إرجاع هذا الكتاب من قبل.',
    'book_returned' => 'تم تسجيل إرجاع الكتاب.',

    // Favorites (US-16, US-17)
    'favorite_added' => 'تمت إضافة الكتاب إلى المفضلة.',
    'favorite_removed' => 'تمت إزالة الكتاب من المفضلة.',
    'no_favorites' => 'لا توجد كتب في المفضلة بعد.',

    // Notifications (US-14)
    'no_notifications' => 'لا توجد إشعارات بعد.',
    'notification_read' => 'تم تعليم الإشعار كمقروء.',
    'notifications_read' => 'تم تعليم كل الإشعارات كمقروءة.',
    'reminder_title' => 'تذكير بموعد إرجاع كتاب',
    'reminder_body_days' => 'بقي :days على موعد إرجاع كتاب ":book" (:date).',
    'reminder_body_today' => 'اليوم هو موعد إرجاع كتاب ":book".',
    'days' => '{1} يوم واحد|{2} يومان|[3,10] :count أيام|[11,*] :count يومًا',

    // Reports (US-19, US-20)
    'no_borrowings' => 'لا توجد استعارات في هذه الفترة.',
    'no_orders_in_period' => 'لا توجد طلبيات في هذه الفترة.',
    'start_after_end' => 'تاريخ البداية يجب ألا يكون بعد تاريخ النهاية.',

    // Names of statuses (used in messages and as "label" in JSON)
    'order_status' => [
        'preparing' => 'قيد التحضير',
        'shipped' => 'تم الإرسال',
        'delivered' => 'مستلمة',
    ],
    'payment_status' => [
        'unpaid' => 'غير مدفوع',
        'paid' => 'مدفوع',
    ],

];
