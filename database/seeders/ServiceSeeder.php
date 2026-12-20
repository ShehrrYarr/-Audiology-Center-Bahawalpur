<?php

namespace Database\Seeders;

use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * The lab's service list, taken from its brochure.
 * Urdu text should be reviewed by a native speaker before going live.
 */
class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        $pages = require __DIR__.'/data/service-pages.php';

        foreach ($this->catalog() as $catSort => $cat) {
            $category = ServiceCategory::updateOrCreate(
                ['slug' => $cat['slug']],
                [
                    'name' => $cat['name'],
                    'tagline' => $cat['tagline'],
                    'icon' => $cat['icon'],
                    'tone' => $cat['tone'],
                    'sort' => $catSort,
                ],
            );

            foreach ($cat['services'] as $sort => $s) {
                $slug = Str::slug($s['name']['en']);

                Service::updateOrCreate(
                    ['slug' => $slug],
                    [
                        'service_category_id' => $category->id,
                        'code' => $s['code'] ?? null,
                        'name' => $s['name'],
                        'summary' => $s['summary'],
                        'details' => $pages[$slug]['details'] ?? null,
                        'audience' => $pages[$slug]['audience'] ?? null,
                        'sort' => $sort,
                        'is_active' => true,
                    ],
                );
            }
        }
    }

    private function catalog(): array
    {
        return [
            [
                'slug' => 'audiology',
                'icon' => 'audiogram',
                'tone' => 'teal',
                'name' => ['en' => 'Audiology', 'ur' => 'آڈیالوجی'],
                'tagline' => [
                    'en' => 'Complete diagnostic hearing tests for every age.',
                    'ur' => 'ہر عمر کے لیے سماعت کے مکمل تشخیصی ٹیسٹ۔',
                ],
                'services' => [
                    [
                        'code' => 'ABR / BERA',
                        'name' => ['en' => 'Evoked Response Audiometry (ABR/BERA)', 'ur' => 'ایووکڈ ریسپانس آڈیومیٹری (ABR/BERA)'],
                        'summary' => [
                            'en' => 'Measures the hearing nerve’s response to sound while the patient rests or sleeps — ideal for babies and young children.',
                            'ur' => 'آرام یا نیند کی حالت میں آواز پر سماعتی اعصاب کا ردِعمل ناپتا ہے — شیر خوار اور چھوٹے بچوں کے لیے موزوں۔',
                        ],
                    ],
                    [
                        'code' => 'PTA',
                        'name' => ['en' => 'Pure Tone Audiometry (PTA)', 'ur' => 'پیور ٹون آڈیومیٹری (PTA)'],
                        'summary' => [
                            'en' => 'The standard hearing test: finds the softest tones you can hear at each pitch, for each ear.',
                            'ur' => 'سماعت کا بنیادی ٹیسٹ: ہر کان میں ہر سُر کی سب سے دھیمی آواز معلوم کرتا ہے جو آپ سن سکتے ہیں۔',
                        ],
                    ],
                    [
                        'name' => ['en' => 'Speech Audiometry', 'ur' => 'اسپیچ آڈیومیٹری'],
                        'summary' => [
                            'en' => 'Checks how clearly you hear and understand spoken words at different loudness levels.',
                            'ur' => 'مختلف آواز کی سطح پر بولے گئے الفاظ کو سننے اور سمجھنے کی صلاحیت جانچتا ہے۔',
                        ],
                    ],
                    [
                        'name' => ['en' => 'Behavioral Audiometry', 'ur' => 'بیہیویئرل آڈیومیٹری'],
                        'summary' => [
                            'en' => 'Play-based and visual-reward hearing tests designed for infants and young children.',
                            'ur' => 'شیر خوار اور چھوٹے بچوں کے لیے کھیل اور تصویری انعام پر مبنی سماعت کے ٹیسٹ۔',
                        ],
                    ],
                    [
                        'name' => ['en' => 'Tympanometry', 'ur' => 'ٹیمپینومیٹری'],
                        'summary' => [
                            'en' => 'A quick, painless check of the eardrum and middle ear — useful for fluid, infections and blockages.',
                            'ur' => 'کان کے پردے اور درمیانی کان کا فوری اور بے درد معائنہ — پانی، انفیکشن اور رکاوٹ کی جانچ کے لیے مفید۔',
                        ],
                    ],
                    [
                        'name' => ['en' => 'Acoustic Reflexes', 'ur' => 'اکوسٹک ریفلیکسز'],
                        'summary' => [
                            'en' => 'Measures the tiny ear muscle reflex to loud sound, helping locate where a hearing problem starts.',
                            'ur' => 'تیز آواز پر کان کے ننھے پٹھے کا ردِعمل ناپتا ہے، جس سے مسئلے کی جگہ معلوم کرنے میں مدد ملتی ہے۔',
                        ],
                    ],
                    [
                        'name' => ['en' => 'Eustachian Tube Function', 'ur' => 'یوسٹیشین ٹیوب فنکشن'],
                        'summary' => [
                            'en' => 'Checks how well the tube between the ear and throat balances pressure — for blocked or popping ears.',
                            'ur' => 'کان اور گلے کے درمیان نالی دباؤ کو کتنی اچھی طرح متوازن رکھتی ہے — بند یا چٹخنے والے کانوں کے لیے۔',
                        ],
                    ],
                    [
                        'name' => ['en' => 'Special Audiometric Test', 'ur' => 'خصوصی آڈیومیٹرک ٹیسٹ'],
                        'summary' => [
                            'en' => 'Advanced tests chosen by the audiologist when routine results need a closer look.',
                            'ur' => 'جب عام نتائج کی مزید تفصیل درکار ہو تو آڈیالوجسٹ کے منتخب کردہ جدید ٹیسٹ۔',
                        ],
                    ],
                    [
                        'code' => 'OAEs',
                        'name' => ['en' => 'Otoacoustic Emissions (OAEs)', 'ur' => 'اوٹو اکوسٹک ایمیشنز (OAEs)'],
                        'summary' => [
                            'en' => 'Records the faint sounds a healthy inner ear makes — fast, painless and used for newborn screening.',
                            'ur' => 'صحت مند اندرونی کان کی ہلکی آوازیں ریکارڈ کرتا ہے — تیز، بے درد اور نومولود اسکریننگ میں استعمال۔',
                        ],
                    ],
                ],
            ],
            [
                'slug' => 'screening',
                'icon' => 'baby',
                'tone' => 'coral',
                'name' => ['en' => 'Screening', 'ur' => 'اسکریننگ'],
                'tagline' => [
                    'en' => 'Early checks for newborns, schools and workplaces.',
                    'ur' => 'نومولود بچوں، اسکولوں اور اداروں کے لیے ابتدائی جانچ۔',
                ],
                'services' => [
                    [
                        'name' => ['en' => 'Newborn Hearing Screening', 'ur' => 'نومولود بچوں کی سماعت کی اسکریننگ'],
                        'summary' => [
                            'en' => 'A gentle check in the first weeks of life, so any hearing loss is found and helped early.',
                            'ur' => 'زندگی کے پہلے ہفتوں میں نرم سا معائنہ، تاکہ سماعت کی کمی جلد پکڑی اور سنبھالی جا سکے۔',
                        ],
                    ],
                    [
                        'name' => ['en' => 'School Screening Services', 'ur' => 'اسکول اسکریننگ سروسز'],
                        'summary' => [
                            'en' => 'Hearing screening for students, at our lab or arranged with your school.',
                            'ur' => 'طلبہ کی سماعت کی اسکریننگ، ہماری لیب میں یا آپ کے اسکول کے ساتھ طے کر کے۔',
                        ],
                    ],
                    [
                        'name' => ['en' => 'Pre-employment Screening', 'ur' => 'ملازمت سے قبل اسکریننگ'],
                        'summary' => [
                            'en' => 'Hearing checks with a clear report for job, visa and occupational-health requirements.',
                            'ur' => 'ملازمت، ویزا اور پیشہ ورانہ صحت کی ضروریات کے لیے واضح رپورٹ کے ساتھ سماعت کا معائنہ۔',
                        ],
                    ],
                ],
            ],
            [
                'slug' => 'cochlear-implant',
                'icon' => 'implant',
                'tone' => 'indigo',
                'name' => ['en' => 'Cochlear Implant', 'ur' => 'کوکلیئر امپلانٹ'],
                'tagline' => [
                    'en' => 'Support before, during and long after implantation.',
                    'ur' => 'امپلانٹ سے پہلے، دوران اور بعد میں طویل مدتی معاونت۔',
                ],
                'services' => [
                    [
                        'name' => ['en' => 'Pre-implant Assessment & Counseling', 'ur' => 'امپلانٹ سے قبل جانچ اور کاؤنسلنگ'],
                        'summary' => [
                            'en' => 'Full evaluation and honest guidance to help your family decide whether an implant is right.',
                            'ur' => 'مکمل جائزہ اور واضح رہنمائی، تاکہ آپ کا خاندان فیصلہ کر سکے کہ امپلانٹ موزوں ہے یا نہیں۔',
                        ],
                    ],
                    [
                        'name' => ['en' => 'Diagnostic Habilitation', 'ur' => 'تشخیصی ہیبلیٹیشن'],
                        'summary' => [
                            'en' => 'Structured listening and assessment sessions that build hearing skills from the start.',
                            'ur' => 'منظم سماعتی اور جانچ کے سیشن جو شروع سے سننے کی صلاحیت پیدا کرتے ہیں۔',
                        ],
                    ],
                    [
                        'name' => ['en' => 'Mapping & Rehabilitation', 'ur' => 'میپنگ اور بحالی'],
                        'summary' => [
                            'en' => 'Programming (mapping) of the implant processor and therapy to make the most of it.',
                            'ur' => 'امپلانٹ پروسیسر کی پروگرامنگ (میپنگ) اور اس سے بھرپور فائدے کے لیے تھراپی۔',
                        ],
                    ],
                    [
                        'name' => ['en' => 'Long-term Assessment & Maintenance', 'ur' => 'طویل مدتی جانچ اور دیکھ بھال'],
                        'summary' => [
                            'en' => 'Regular check-ups, re-mapping and device care for years after implantation.',
                            'ur' => 'امپلانٹ کے بعد برسوں تک باقاعدہ معائنہ، دوبارہ میپنگ اور آلے کی دیکھ بھال۔',
                        ],
                    ],
                ],
            ],
            [
                'slug' => 'hearing-aid',
                'icon' => 'hearing-aid',
                'tone' => 'amber',
                'name' => ['en' => 'Hearing Aid', 'ur' => 'آلۂ سماعت'],
                'tagline' => [
                    'en' => 'The right instrument, fitted properly and cared for.',
                    'ur' => 'درست آلہ، صحیح فٹنگ اور مسلسل دیکھ بھال۔',
                ],
                'services' => [
                    [
                        'name' => ['en' => 'Full Assessment of Hearing Loss', 'ur' => 'سماعت کی کمی کی مکمل جانچ'],
                        'summary' => [
                            'en' => 'A complete picture of the type and degree of hearing loss before choosing a hearing aid.',
                            'ur' => 'آلۂ سماعت چننے سے پہلے سماعت کی کمی کی قسم اور درجے کی مکمل تصویر۔',
                        ],
                    ],
                    [
                        'name' => ['en' => 'Hearing Aid Fitting & Evaluation', 'ur' => 'آلۂ سماعت کی فٹنگ اور جائزہ'],
                        'summary' => [
                            'en' => 'Hearing aids programmed to your own test results and checked until they sound right.',
                            'ur' => 'آپ کے ٹیسٹ کے نتائج کے مطابق پروگرام کیے گئے آلات، اور درست آواز تک جانچ۔',
                        ],
                    ],
                    [
                        'name' => ['en' => 'Wide Range of Instruments', 'ur' => 'آلات کی وسیع رینج'],
                        'summary' => [
                            'en' => 'Behind-the-ear, in-the-ear and rechargeable models across budgets — try before you choose.',
                            'ur' => 'کان کے پیچھے، کان کے اندر اور ری چارج ہونے والے ماڈل ہر بجٹ میں — انتخاب سے پہلے آزمائیں۔',
                        ],
                    ],
                    [
                        'name' => ['en' => 'Extensive After-care Service', 'ur' => 'جامع آفٹر کیئر سروس'],
                        'summary' => [
                            'en' => 'Cleaning, re-tuning, repairs and follow-ups to keep your hearing aid working its best.',
                            'ur' => 'صفائی، دوبارہ ٹیوننگ، مرمت اور فالو اپ، تاکہ آپ کا آلہ بہترین کام کرتا رہے۔',
                        ],
                    ],
                    [
                        'name' => ['en' => 'Tinnitus Maskers', 'ur' => 'ٹنائٹس ماسکرز'],
                        'summary' => [
                            'en' => 'Sound-generating devices that make ringing or buzzing in the ears easier to live with.',
                            'ur' => 'آواز پیدا کرنے والے آلات جو کانوں میں گھنٹی یا بھنبھناہٹ کو قابلِ برداشت بناتے ہیں۔',
                        ],
                    ],
                    [
                        'name' => ['en' => 'Ear Mould', 'ur' => 'ایئر مولڈ'],
                        'summary' => [
                            'en' => 'Custom moulds made from an impression of your ear for comfort, fit and better sound.',
                            'ur' => 'آپ کے کان کے سانچے سے بنے مخصوص مولڈ — آرام، درست فٹنگ اور بہتر آواز کے لیے۔',
                        ],
                    ],
                ],
            ],
            [
                'slug' => 'therapy',
                'icon' => 'therapy',
                'tone' => 'rose',
                'name' => ['en' => 'Therapy', 'ur' => 'تھراپی'],
                'tagline' => [
                    'en' => 'Relief from tinnitus and help learning to listen again.',
                    'ur' => 'ٹنائٹس سے نجات اور دوبارہ سننا سیکھنے میں مدد۔',
                ],
                'services' => [
                    [
                        'name' => ['en' => 'Tinnitus Evaluation & Therapy', 'ur' => 'ٹنائٹس کی جانچ اور تھراپی'],
                        'summary' => [
                            'en' => 'We measure your tinnitus and build a plan — sound therapy, counselling and devices.',
                            'ur' => 'ہم آپ کے ٹنائٹس کی پیمائش کر کے منصوبہ بناتے ہیں — ساؤنڈ تھراپی، کاؤنسلنگ اور آلات۔',
                        ],
                    ],
                    [
                        'name' => ['en' => 'Aural Rehabilitation', 'ur' => 'سماعتی بحالی'],
                        'summary' => [
                            'en' => 'Listening and communication training for children and adults with hearing aids or implants.',
                            'ur' => 'آلۂ سماعت یا امپلانٹ استعمال کرنے والے بچوں اور بڑوں کے لیے سننے اور بات چیت کی تربیت۔',
                        ],
                    ],
                ],
            ],
        ];
    }
}
