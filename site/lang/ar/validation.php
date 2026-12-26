<?php

/*
| Arabic validation messages for the rules the storefront uses (Baianati).
*/

return [
    'accepted' => 'يجب قبول :attribute.',
    'alpha_dash' => 'يجب أن يحتوي :attribute على حروف وأرقام وشرطات فقط.',
    'array' => 'يجب أن يكون :attribute قائمة.',
    'between' => [
        'numeric' => 'يجب أن يكون :attribute بين :min و :max.',
        'string' => 'يجب أن يكون طول :attribute بين :min و :max حرفاً.',
        'file' => 'يجب أن يكون حجم :attribute بين :min و :max كيلوبايت.',
        'array' => 'يجب أن يحتوي :attribute على عدد عناصر بين :min و :max.',
    ],
    'boolean' => 'قيمة :attribute غير صالحة.',
    'email' => 'يجب أن يكون :attribute بريداً إلكترونياً صحيحاً.',
    'exists' => 'قيمة :attribute غير موجودة.',
    'file' => 'يجب أن يكون :attribute ملفاً.',
    'image' => 'يجب أن يكون :attribute صورة.',
    'in' => 'قيمة :attribute غير صالحة.',
    'integer' => 'يجب أن يكون :attribute رقماً صحيحاً.',
    'lt' => [
        'numeric' => 'يجب أن يكون :attribute أقل من :value.',
    ],
    'max' => [
        'numeric' => 'يجب ألا يزيد :attribute عن :max.',
        'string' => 'يجب ألا يزيد طول :attribute عن :max حرفاً.',
        'file' => 'يجب ألا يزيد حجم :attribute عن :max كيلوبايت.',
        'array' => 'يجب ألا يحتوي :attribute على أكثر من :max عناصر.',
    ],
    'mimes' => 'يجب أن يكون :attribute ملفاً من نوع: :values.',
    'min' => [
        'numeric' => 'يجب ألا يقل :attribute عن :min.',
        'string' => 'يجب ألا يقل طول :attribute عن :min أحرف.',
        'file' => 'يجب ألا يقل حجم :attribute عن :min كيلوبايت.',
        'array' => 'يجب أن يحتوي :attribute على :min عناصر على الأقل.',
    ],
    'numeric' => 'يجب أن يكون :attribute رقماً.',
    'regex' => 'صيغة :attribute غير صحيحة.',
    'required' => 'حقل :attribute مطلوب.',
    'required_if' => 'حقل :attribute مطلوب.',
    'string' => 'يجب أن يكون :attribute نصاً.',
    'unique' => 'قيمة :attribute مستخدمة من قبل.',
    'uploaded' => 'تعذر رفع :attribute.',
    'throttle' => 'محاولات كثيرة. جرّب بعد شوي.',

    'attributes' => [
        'email' => 'البريد الإلكتروني',
        'people' => 'عدد الأشخاص',
        'slug' => 'الرابط',
        'name_ar' => 'الاسم بالعربي',
        'name_en' => 'الاسم بالإنجليزي',
        'description_ar' => 'الوصف بالعربي',
        'description_en' => 'الوصف بالإنجليزي',
        'category_id' => 'التصنيف',
        'price' => 'السعر',
        'sale_price' => 'سعر الخصم',
        'cost_price' => 'سعر التكلفة',
        'prep_time_min' => 'وقت التحضير',
        'stock_qty' => 'المخزون',
        'image' => 'الصورة',
    ],
];
