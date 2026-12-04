<?php

namespace Database\Seeders;

use App\Models\Factory;
use App\Models\SharedForm;
use App\Services\SharedForms\FormDefinition;
use App\Services\SharedForms\SharedFormAccess;
use Illuminate\Support\Str;
use LogicException;

class FarzadTileSharedFormsDemo
{
    /** Called only by the opt-in ERP demo seeder, inside its creating transaction. */
    public static function create(Factory $factory, array $people): void
    {
        if ($factory->slug !== FarzadTileErpDemoSeeder::SLUG) {
            throw new LogicException('Demo forms require the demo factory.');
        }

        $designer = $people['manager']['user'];
        foreach ([
            ['maintenance', 'technician', 'کنترل رولر خروجی کوره (آزمایشی)', 'ثبت وضعیت رولر در بازدید آموزشی خط پخت کاشی.', 'وضعیت رولر خروجی', 'سالم', 'نیازمند بازدید', 'رولر خروجی پس از توقف برنامه‌ای بررسی شد.'],
            ['hr', 'operator', 'بازخورد تحویل شیفت پرس (آزمایشی)', 'نمونهٔ ثبت بازخورد شیفت؛ اطلاعات محرمانهٔ پرسنلی درج نشود.', 'وضعیت تحویل شیفت', 'بدون مشکل', 'نیازمند پیگیری', 'اپراتور شیفت بعد گزارش کنترل فشار پرس را دریافت کرد.'],
            ['automation', 'clerk', 'هماهنگی سرویس اسپری‌درایر (آزمایشی)', 'تمرین هماهنگی بین دبیرخانه و تولید گرانول، بدون ارسال بیرونی.', 'وضعیت هماهنگی', 'زمان پیشنهادی ثبت شد', 'در انتظار هماهنگی', 'بازهٔ پیشنهادی با سرپرست تولید گرانول بررسی شد.'],
        ] as [$panel, $actorKey, $title, $instructions, $label, $first, $second, $notes]) {
            $actor = $people[$actorKey]['user'];
            $roleId = SharedFormAccess::currentRoleId($factory, $actor, $panel);
            $draft = FormDefinition::draft([
                'title' => $title,
                'instructions' => $instructions,
                'panel' => $panel,
                'roles' => [$roleId],
                'fields' => [
                    ['label' => $label, 'type' => 'choice', 'required' => true, 'options' => "$first\n$second"],
                    ['label' => 'توضیح تکمیلی', 'type' => 'textarea', 'required' => false, 'options' => null],
                ],
            ]);

            $form = SharedForm::create(['factory_id' => $factory->id, 'created_by' => $designer->id, 'draft' => $draft]);
            $version = $form->versions()->create([
                'published_by' => $designer->id, 'number' => 1,
                'target_panel' => $panel, 'target_role_ids' => $draft['roles'], 'definition' => $draft,
            ]);
            $version->submissions()->create([
                'submitted_by' => $actor->id, 'response_token' => (string) Str::uuid(),
                'answers' => FormDefinition::answers(['field_0' => $first, 'field_1' => $notes], $draft['fields']),
            ]);
        }
    }
}
