<?php

namespace Database\Seeders;

use App\Enums\AchievementCategory;
use App\Enums\PageType;
use App\Enums\PublishStatus;
use App\Enums\TeamGroup;
use App\Models\AcademicProgram;
use App\Models\Achievement;
use App\Models\Event;
use App\Models\ExamSchedule;
use App\Models\ExamTerm;
use App\Models\Facility;
use App\Models\Faq;
use App\Models\HeroSlide;
use App\Models\HomepageSection;
use App\Models\NewsArticle;
use App\Models\NewsCategory;
use App\Models\Notice;
use App\Models\NoticeCategory;
use App\Models\Page;
use App\Models\Section;
use App\Models\StaffMember;
use App\Models\Statistic;
use App\Models\Student;
use App\Models\TeacherProfile;
use App\Models\Testimonial;
use App\Services\Fees\BsCalendar;
use App\Tenancy\CurrentSchool;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Demo part 6, the public website: hero slides, statistics from the demo data, the about, academic, admission
 * and policy pages, programmes, facilities, team, news, notices (two pinned), events, achievements,
 * testimonials and FAQs, all published. Written like DemoContentSeeder but for any school, in neutral words:
 * no founding year, awards, ranks or results are claimed. Pages and homepage blocks the school has already
 * written are left as they are. Everything is dated at least a day back, so the scheduled push command
 * never announces it.
 */
class DemoSchoolWebsiteSeeder extends Seeder
{
    public function run(): void
    {
        $school = (string) app(CurrentSchool::class)->getOrFail()->name;

        $this->homepage($school);
        $this->pages($school);
        $this->programmes();
        $this->facilities();
        $this->team();
        $this->news();
        $this->notices();
        $this->events();
        $this->achievements();
        $this->testimonials();
        $this->faqs();
    }

    private function homepage(string $school): void
    {
        foreach ([
            ["Welcome to {$school}", 'An English-medium school from Nursery to Grade 10, where every child is known, encouraged and challenged.', 'Apply for admission', '/admissions', 'Discover our school', '/about'],
            ['Learning that goes beyond the classroom', 'Science and computer labs, a library, sports and clubs: room for every student to find what they enjoy.', 'See our facilities', '/facilities', 'Latest notices', '/notices'],
        ] as $order => [$heading, $description, $primary, $primaryUrl, $secondary, $secondaryUrl]) {
            HeroSlide::firstOrCreate(['heading' => $heading], [
                'description' => $description, 'primary_label' => $primary, 'primary_url' => $primaryUrl,
                'secondary_label' => $secondary, 'secondary_url' => $secondaryUrl, 'sort_order' => $order, 'is_active' => true,
            ]);
        }

        $students = Student::active()->count();
        $sections = max(1, Section::count());
        foreach ([
            [(string) $students, 'Students'],
            [(string) StaffMember::active()->where('designation', 'like', '%teacher%')->count(), 'Teachers'],
            ['13', 'Grade levels, Nursery to Grade 10'],
            [(string) (int) round($students / $sections), 'Students per section, on average'],
        ] as $order => [$value, $label]) {
            Statistic::firstOrCreate(['label' => $label], ['value' => $value, 'sort_order' => $order, 'is_active' => true]);
        }

        $blocks = [
            'welcome' => [
                'title' => "Welcome to {$school}",
                'content' => "<p>{$school} is an English-medium school with classes from Nursery to Grade 10. Our teachers follow the national curriculum and give every child the attention they need, in class and beyond it.</p>",
            ],
            'programs' => ['subtitle' => 'A clear path from the early years to the Secondary Education Examination (SEE).'],
            'why_choose' => [
                'subtitle' => 'What families tell us they value.',
                'data' => ['items' => [
                    ['icon' => 'academic-cap', 'title' => 'Caring, qualified teachers', 'text' => 'Teachers who know each student and follow their progress through the year.'],
                    ['icon' => 'users', 'title' => 'Small sections', 'text' => 'Around a dozen students a section, so nobody is left at the back.'],
                    ['icon' => 'beaker', 'title' => 'Labs and a library', 'text' => 'Practical science, computer classes and a library open every school day.'],
                    ['icon' => 'trophy', 'title' => 'Sport and activities', 'text' => 'Games, music, art and clubs every week, and a sports week each year.'],
                    ['icon' => 'check-badge', 'title' => 'Parents always informed', 'text' => 'Homework, attendance, fees and results on the school\'s mobile app.'],
                    ['icon' => 'shield-check', 'title' => 'Safe school day', 'text' => 'A supervised campus, gate passes for early pick-up and school buses on set routes.'],
                ]],
            ],
            'admission_cta' => [
                'title' => 'Admissions are open',
                'subtitle' => 'Seats are available in several classes. Send an inquiry and the admissions office will call you back.',
            ],
        ];
        foreach ($blocks as $key => $values) {
            $block = HomepageSection::firstWhere('key', $key);
            if ($block && blank($block->title) && blank($block->subtitle) && blank($block->content) && blank($block->data)) {
                $block->update($values);
            }
        }
    }

    private function pages(string $school): void
    {
        $published = PublishStatus::Published;
        $principal = StaffMember::where('designation', 'Principal')->value('name') ?? 'The Principal';

        $this->fillPage(Page::INTRODUCTION, [
            'title' => 'Our school', 'sort_order' => 0,
            'excerpt' => 'An English-medium school from Nursery to Grade 10, following the national curriculum.',
            'content' => "<p>{$school} is a co-educational, English-medium school with classes from Nursery to Grade 10.</p><h2>Our approach</h2><p>Children learn best when they feel safe, are challenged at the right level and see the purpose of what they learn. We combine the national curriculum with project work, practicals and activities.</p><ul><li>Small sections with individual attention</li><li>Continuous assessment alongside the terminal exams</li><li>Regular contact between parents and teachers</li></ul>",
        ]);
        $this->fillPage(Page::PRINCIPAL_MESSAGE, [
            'sort_order' => 1,
            'excerpt' => 'Our aim is simple: that every student leaves us confident, curious and kind.',
            'content' => '<p>Dear parents, students and well-wishers,</p><p>We measure a good education not only in marks but in the confidence, character and curiosity of our students. Our teachers work closely with families, and we welcome you to visit the school and meet them.</p>',
            'data' => ['name' => $principal, 'designation' => 'Principal', 'qualification' => 'M.Ed.'],
        ]);
        $this->fillPage(Page::PRIVACY_POLICY, [
            'content' => '<p>This website collects only what you choose to send us through the inquiry and contact forms. We use it only to reply to you and never sell or share it.</p>',
        ]);

        $pages = [
            [PageType::About, 'Mission, vision and values', 'Why we exist, where we are heading and the values that guide us.', '<h2>Mission</h2><p>To give every student a safe, caring and stimulating place to learn and grow.</p><h2>Vision</h2><p>Confident, responsible young people who keep learning all their lives.</p><h2>Values</h2><ul><li>Respect</li><li>Honesty</li><li>Curiosity</li><li>Service</li></ul>'],
            [PageType::Academic, 'Curriculum', 'We follow the national curriculum of the Curriculum Development Centre (CDC).', '<p>From Nursery to Grade 10 we follow the national curriculum, taught in English except Nepali. Grades 9 and 10 choose optional subjects such as Optional Mathematics, Computer Science, Accountancy or Economics.</p>'],
            [PageType::Academic, 'Assessment and results', 'Terminal exams, continuous assessment and NEB letter grades.', '<p>Students sit terminal examinations through the year. Results use the NEB letter grades and grade points, and parents see them on the mobile app as soon as they are published.</p>'],
            [PageType::Academic, 'SEE preparation', 'How Grade 10 students prepare for the Secondary Education Examination.', '<p>Grade 10 students get extra classes, practice tests and revision plans in the months before the SEE.</p>'],
            [PageType::Admission, 'Admission process', 'From inquiry to the first day at school.', '<ol><li>Send an admission inquiry or visit the school office.</li><li>Fill in the application form.</li><li>Sit a short entrance assessment (Grade 1 and above).</li><li>Meet the principal.</li><li>Complete admission and pay the admission fee.</li></ol>'],
            [PageType::Admission, 'Required documents', 'What to bring when you apply.', '<ul><li>Birth certificate (copy)</li><li>Transfer and character certificates from the previous school</li><li>Mark sheet of the last grade completed</li><li>Two passport-size photographs</li></ul>'],
            [PageType::Policy, 'Code of conduct', 'What we expect of students in and around school.', '<p>Students are punctual, in uniform and respectful to everyone. The full code of conduct is available from the school office.</p>'],
            [PageType::Policy, 'Fee policy', 'When fees are due and how to pay them.', '<p>Monthly fees are due by the 15th of each Nepali month. Fees can be paid at the school office in cash, by bank deposit or by QR payment, and parents can see their dues on the mobile app.</p>'],
        ];
        foreach ($pages as $order => [$type, $title, $excerpt, $content]) {
            Page::withTrashed()->firstOrCreate(['slug' => Str::slug($title)], [
                'type' => $type, 'title' => $title, 'excerpt' => $excerpt, 'content' => $content, 'status' => $published, 'sort_order' => $order + 2,
            ]);
        }
    }

    /**
     * Publish one of the pages every school starts with, unless the school has written it already.
     *
     * @param  array<string, mixed>  $values
     */
    private function fillPage(string $slug, array $values): void
    {
        $page = Page::firstWhere('slug', $slug);
        if ($page && blank($page->content)) {
            $page->update([...$values, 'status' => PublishStatus::Published]);
        }
    }

    private function programmes(): void
    {
        foreach ([
            ['Pre-primary', 'Nursery – UKG', 'Play-based learning that builds language, numbers and confidence.'],
            ['Primary', 'Grades 1–5', 'Strong foundations in reading, writing, mathematics, science and the arts.'],
            ['Lower secondary', 'Grades 6–8', 'Subject teachers, practical work and growing independence.'],
            ['Secondary', 'Grades 9–10', 'Compulsory and optional subjects, and focused preparation for the SEE.'],
        ] as $order => [$name, $range, $summary]) {
            AcademicProgram::firstOrCreate(['name' => $name], [
                'grade_range' => $range, 'summary' => $summary, 'description' => "<p>{$summary}</p>", 'status' => PublishStatus::Published, 'sort_order' => $order,
            ]);
        }
    }

    private function facilities(): void
    {
        foreach ([
            ['Science laboratory', 'Practical work in physics, chemistry and biology for the upper grades.'],
            ['Computer laboratory', 'Computer classes from Grade 1, and Computer Science for Grades 9 and 10.'],
            ['Library', 'Nepali and English books, reference books and a quiet reading corner.'],
            ['Playground', 'Space for football, basketball, athletics and the annual sports week.'],
            ['School bus', 'Two buses on set routes with a driver and a helper on each.'],
            ['Hostel', 'Boarding with separate rooms for boys and girls and a resident warden.'],
        ] as $order => [$title, $summary]) {
            Facility::firstOrCreate(['title' => $title], [
                'summary' => $summary, 'description' => "<p>{$summary}</p>", 'status' => PublishStatus::Published, 'sort_order' => $order,
            ]);
        }
    }

    private function team(): void
    {
        foreach ([
            ['sushila.shrestha', TeamGroup::Leadership, 'M.Ed.'],
            ['bishnu.dahal', TeamGroup::Teaching, 'M.Sc. Mathematics'],
            ['sarita.gurung', TeamGroup::Teaching, 'M.Sc. Chemistry'],
            ['rajesh.karki', TeamGroup::Teaching, 'M.A. English'],
            ['kamala.pokharel', TeamGroup::Teaching, 'M.A. Nepali'],
            ['anil.maharjan', TeamGroup::Teaching, 'B.Sc. CSIT'],
            ['laxmi.basnet', TeamGroup::Teaching, 'B.Ed., Montessori training'],
            ['hari.khadka', TeamGroup::Administration, 'BBS'],
            ['mina.joshi', TeamGroup::Administration, 'Bachelor of Library Science'],
        ] as $order => [$key, $group, $qualification]) {
            $member = StaffMember::where('email', DemoSchoolSeeder::email($key))->first();
            if ($member) {
                TeacherProfile::firstOrCreate(['name' => $member->name], [
                    'designation' => $member->designation, 'group' => $group, 'qualification' => $qualification,
                    'experience' => max(1, (int) $member->joined_on?->diffInYears(today())).' years at the school', 'sort_order' => $order, 'is_active' => true,
                ]);
            }
        }
    }

    private function news(): void
    {
        $categories = collect(['School life', 'Academics', 'Sports'])->mapWithKeys(fn (string $name) => [$name => NewsCategory::firstOrCreate(['name' => $name])]);
        $author = DemoSchoolSeeder::admin();
        foreach ([
            ['Parents and teachers meet to talk about progress', 'School life', 'Parents of Grades 6 to 10 met class and subject teachers after the first terminal results.', 10],
            ['Sports week brings the whole school onto the ground', 'Sports', 'Five days of athletics, football, basketball and fun races, with every house taking part.', 20],
            ['A new reading corner in the library', 'School life', 'Students from Grades 1 to 5 now have a daily reading period in the library.', 35],
            ['First terminal examinations completed', 'Academics', 'Students from Nursery to Grade 10 sat the first terminal examinations; results are on the mobile app.', 80],
        ] as [$title, $category, $excerpt, $daysAgo]) {
            NewsArticle::firstOrCreate(['title' => $title], [
                'category_id' => $categories[$category]->id, 'author_id' => $author->id, 'excerpt' => $excerpt,
                'content' => "<p>{$excerpt}</p><p>Parents will find more details in the next newsletter.</p>",
                'status' => PublishStatus::Published, 'published_at' => now()->subDays($daysAgo)->setTime(11, 0),
            ]);
        }
    }

    private function notices(): void
    {
        $categories = NoticeCategory::pluck('id', 'name');
        [, $month] = BsCalendar::parts(today());
        foreach ([
            ['Second terminal examination routine published', 'Examination', 3, true, null, 'The routine for the second terminal examination is on the notice board and in the mobile app. Admit cards can be downloaded from the app.'],
            ['Monthly fees for '.BsCalendar::monthName($month).' are due by the 15th', 'Important Announcement', 9, true, null, 'Fees can be paid at the school office in cash, by bank deposit or by QR payment. Parents can see their dues in the mobile app.'],
            ['Parent–teacher meeting for Grades 6 to 10', 'General', 6, false, today()->addDays(5), 'Class teachers will meet parents in the classrooms from 10 am to 1 pm.'],
            ['Winter school bus timings', 'General', 12, false, null, 'From next week the morning buses leave ten minutes later. The new times are in the mobile app.'],
            ['Admission inquiries for the next session', 'Admission', 2, false, null, 'Families who want to apply for the next academic session can send an inquiry from the website or visit the school office.'],
        ] as [$title, $category, $daysAgo, $pinned, $expires, $text]) {
            Notice::firstOrCreate(['title' => $title], [
                'category_id' => $categories[$category] ?? null, 'description' => "<p>{$text}</p>", 'is_pinned' => $pinned,
                'status' => PublishStatus::Published, 'published_at' => now()->subDays($daysAgo)->setTime(10, 0), 'expires_at' => $expires,
            ]);
        }
    }

    private function events(): void
    {
        $second = ExamTerm::where('academic_year_id', DemoSchoolSeeder::year()->id)->where('sort_order', 2)->first();
        $papers = $second ? ExamSchedule::where('exam_term_id', $second->id)->orderBy('exam_date')->pluck('exam_date') : collect();
        $examStart = ($papers->first() ?? today()->addDays(14))->copy()->setTime(10, 0);
        $examEnd = ($papers->last() ?? today()->addDays(21))->copy()->setTime(13, 0);

        foreach ([
            ['Parent–teacher meeting', today()->addDays(5)->setTime(10, 0), today()->addDays(5)->setTime(13, 0), 'Classrooms'],
            ['Second terminal examination', $examStart, $examEnd, 'Exam hall and classrooms'],
            ['Science and art exhibition', today()->addDays(30)->setTime(10, 0), today()->addDays(30)->setTime(15, 0), 'Main hall'],
            ['Annual sports week', today()->subDays(24)->setTime(9, 30), today()->subDays(20)->setTime(15, 0), 'School ground'],
        ] as [$title, $starts, $ends, $location]) {
            Event::firstOrCreate(['title' => $title], [
                'description' => "<p>{$title}. Parents are welcome.</p>", 'location' => $location,
                'starts_at' => $starts, 'ends_at' => $ends, 'status' => PublishStatus::Published,
            ]);
        }
    }

    private function achievements(): void
    {
        foreach ([
            ['Students take part in the inter-school science exhibition', AchievementCategory::Competition, 'A team from Grade 9 showed a low-cost water filter they built in the science lab.', 40, true],
            ['Grade 9 students complete first-aid training', AchievementCategory::Academic, 'Students learned basic first aid with a trainer from a local health post.', 70, false],
            ['Football team plays in the inter-school tournament', AchievementCategory::Sports, 'Our under-16 team played four matches and enjoyed every one of them.', 100, false],
            ['Students perform at the community cultural programme', AchievementCategory::Cultural, 'Students from Grades 6 to 8 performed traditional dances for the community.', 130, false],
        ] as $order => [$title, $category, $description, $daysAgo, $highlighted]) {
            Achievement::firstOrCreate(['title' => $title], [
                'category' => $category, 'description' => $description, 'achieved_on' => today()->subDays($daysAgo),
                'is_highlighted' => $highlighted, 'status' => PublishStatus::Published, 'sort_order' => $order,
            ]);
        }
    }

    private function testimonials(): void
    {
        foreach ([
            ['Rajendra Basnet', 'Parent of a Grade 4 student', 'The teachers know my daughter well. We get regular updates and she looks forward to school every day.'],
            ['Kalpana Thapa', 'Parent of two students', 'Homework, attendance and fees are all on the app, so we always know what is happening at school.'],
            ['Bimal Pradhan', 'Parent of a Grade 9 student', 'A safe environment, good discipline and plenty of activities beyond studies.'],
        ] as $order => [$name, $relationship, $body]) {
            Testimonial::firstOrCreate(['name' => $name], ['relationship' => $relationship, 'body' => $body, 'status' => PublishStatus::Published, 'sort_order' => $order]);
        }
    }

    private function faqs(): void
    {
        foreach ([
            ['When do admissions open?', 'Admissions for a new session usually open in Falgun. Mid-year admission is possible when seats are available.'],
            ['Is there an entrance test?', 'Yes, from Grade 1 up: a short assessment in English, Nepali and Mathematics at the level of the previous grade.'],
            ['Do you provide transport?', 'Yes. School buses run on set routes in the morning and afternoon. Ask the office about the stop nearest to you.'],
            ['How do I pay the fees?', 'At the school office in cash, by bank deposit or by QR payment. You receive a receipt for every payment.'],
            ['Is there an app for parents?', 'Yes. Parents sign in with their mobile number and the PIN the school gives them to see homework, attendance, fees, results and notices.'],
        ] as $order => [$question, $answer]) {
            Faq::firstOrCreate(['question' => $question], ['answer' => $answer, 'sort_order' => $order, 'is_active' => true]);
        }
    }
}
