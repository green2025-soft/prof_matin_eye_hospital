<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection('tenant');
        if (! $schema->hasColumn('prescription_options', 'name_bn')) {
            $schema->table('prescription_options', function (Blueprint $table): void {
                $table->string('name_bn')->nullable()->after('name');
            });
        }

        $this->addOptions('chief_complaints', [
            'Dimness of vision (BE)' => 'ঝাপসা দেখা (উভয় চোখ)',
            'Dimness of vision (RE)' => 'ডান চোখে কম দেখা',
            'Dimness of vision (LE)' => 'বাম চোখে কম দেখা',
            'Watering & itching' => 'পানি পড়া ও চুলকানি',
            'Redness & pain' => 'চোখ লাল হওয়া ও ব্যথা',
            'Near vision blur' => 'কাছের লেখা ঝাপসা',
            'Headache & eye strain' => 'মাথাব্যথা ও চোখে চাপ',
            'Foreign body sensation' => 'খচখচ করা',
            'Post-op follow-up' => 'অপারেশন পরবর্তী ফলো-আপ',
        ]);

        $this->addOptions('advice', [
            'Wear protective dark glasses outdoors.' => 'বাইরে বের হলে কালো চশমা ব্যবহার করবেন।',
            'Do not rub your eyes or let water get directly into them.' => 'চোখ ঘষবেন না ও সরাসরি চোখে পানি দেবেন না।',
            'Wait 10 minutes between two different eye drops.' => 'দুটি ভিন্ন ড্রপ দেওয়ার মাঝে ১০ মিনিট বিরতি রাখবেন।',
            'Keep diabetes and blood pressure under control.' => 'ডায়াবেটিস ও রক্তচাপ নিয়ন্ত্রণে রাখবেন।',
            'Complete the required tests before surgery.' => 'অপারেশনের আগে প্রয়োজনীয় পরীক্ষাগুলো করিয়ে আসবেন।',
        ]);

        $this->addOptions('diagnosis', [
            'Refractive Error' => 'চশমার পাওয়ার সমস্যা',
            'Immature Cataract (RE)' => 'ডান চোখে ছানি',
            'Immature Cataract (LE)' => 'বাম চোখে ছানি',
            'Allergic Conjunctivitis' => 'অ্যালার্জিক কনজাংটিভাইটিস',
            'Bacterial Conjunctivitis' => 'ব্যাকটেরিয়াল ইনফেকশন',
            'Dry Eye Syndrome' => 'চোখ শুকিয়ে যাওয়া',
            'Primary Open Angle Glaucoma (POAG)' => 'প্রাইমারি ওপেন অ্যাঙ্গেল গ্লুকোমা',
            'Pterygium' => 'চোখে মাংস বৃদ্ধি',
            'Diabetic Retinopathy' => 'ডায়াবেটিক রেটিনোপ্যাথি',
            'Blepharitis' => 'চোখের পাতায় প্রদাহ',
            'Chalazion' => 'চোখের পাতায় গোটা',
        ]);

        $findings = [];
        foreach ([
            'Eyelids: Normal',
            'Eyelids: Blepharitis / Chalazion',
            'Conjunctiva: Congested',
            'Conjunctiva: Pterygium',
            'Cornea: Clear',
            'Cornea: Opacity / Ulcer',
            'Lens: Clear',
            'Lens: NS-II Cataract',
            'Lens: Mature Cataract',
            'Lens: Pseudophakia (IOL)',
            'Fundus: Normal / CDR 0.3',
            'Fundus: CDR 0.6+ (Glaucoma)',
            'Fundus: Diabetic Retinopathy',
        ] as $finding) {
            $findings['OD '.$finding] = null;
            $findings['OS '.$finding] = null;
        }
        $this->addOptions('examination', $findings);
    }

    private function addOptions(string $section, array $options): void
    {
        $existing = DB::connection('tenant')->table('prescription_options')
            ->where('section', $section)
            ->whereIn('name', array_keys($options))
            ->get(['id', 'name', 'name_bn'])
            ->keyBy(fn ($option) => strtolower($option->name));

        $rows = [];
        $ordering = 0;
        $now = now();
        foreach ($options as $english => $bangla) {
            $ordering++;
            $current = $existing->get(strtolower($english));
            if ($current) {
                if ($bangla !== null && $current->name_bn === null) {
                    DB::connection('tenant')->table('prescription_options')
                        ->where('id', $current->id)
                        ->whereNull('name_bn')
                        ->update(['name_bn' => $bangla, 'updated_at' => $now]);
                }

                continue;
            }

            $rows[] = [
                'section' => $section,
                'name' => $english,
                'name_bn' => $bangla,
                'ordering' => $ordering,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($rows) {
            DB::connection('tenant')->table('prescription_options')->insertOrIgnore($rows);
        }
    }

    public function down(): void
    {
        Schema::connection('tenant')->table('prescription_options', function (Blueprint $table): void {
            $table->dropColumn('name_bn');
        });
    }
};
