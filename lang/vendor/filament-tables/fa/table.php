<?php

return [
    'column_manager' => [
        'position' => 'جایگاه :position از :count.',
        'position_in_group' => 'جایگاه :position از :count در :group.',
        'reordered' => 'ستون :column به جایگاه :position از :count منتقل شد.',
        'reordered_deferred' => 'ستون :column به جایگاه :position از :count منتقل شد. تغییرات ستون‌ها را اعمال کنید.',
        'reordered_in_group' => 'ستون :column در :group به جایگاه :position از :count منتقل شد.',
        'reordered_in_group_deferred' => 'ستون :column در :group به جایگاه :position از :count منتقل شد. تغییرات ستون‌ها را اعمال کنید.',
        'actions' => [
            'move_up' => ['label' => 'انتقال ستون :column به بالا'],
            'move_down' => ['label' => 'انتقال ستون :column به پایین'],
            'reorder' => ['label' => 'تغییر ترتیب ستون'],
        ],
    ],
    'columns' => [
        'editable' => [
            'saving' => 'در حال ذخیرهٔ تغییر…',
            'saved' => 'تغییر ذخیره شد.',
            'failure' => 'ذخیرهٔ تغییر تأیید نشد. صفحه را دوباره بارگذاری کنید.',
            'unavailable' => 'این مورد دیگر قابل ویرایش نیست.',
        ],
        'icon' => ['boolean' => ['true' => 'بله', 'false' => 'خیر']],
    ],
    'actions' => [
        'reorder_record' => ['label' => 'تغییر ترتیب مورد :key'],
        'move_record_up' => ['label' => 'انتقال :label به بالا'],
        'move_record_down' => ['label' => 'انتقال :label به پایین'],
        'toggle_record_content' => ['label' => 'باز یا بسته کردن مورد :key'],
    ],
    'loading' => 'در حال بارگذاری…',
    'reordering' => [
        'position' => ':label، جایگاه :position از :count.',
        'moved' => ':label به جایگاه :position از :count منتقل شد.',
    ],
    'result_count' => '{0} نتیجه‌ای یافت نشد|[1,*] :count نتیجه',
];
