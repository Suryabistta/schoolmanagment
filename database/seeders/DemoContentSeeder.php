<?php

namespace Database\Seeders;

use App\Enums\AchievementCategory;
use App\Enums\PageType;
use App\Enums\PublishStatus;
use App\Enums\Role;
use App\Enums\TeamGroup;
use App\Models\AcademicProgram;
use App\Models\Achievement;
use App\Models\AdmissionInquiry;
use App\Models\ContactInquiry;
use App\Models\Event;
use App\Models\Facility;
use App\Models\Faq;
use App\Models\HeroSlide;
use App\Models\HomepageSection;
use App\Models\NewsArticle;
use App\Models\NewsCategory;
use App\Models\Notice;
use App\Models\NoticeCategory;
use App\Models\Page;
use App\Models\Statistic;
use App\Models\TeacherProfile;
use App\Models\Testimonial;
use App\Models\User;
use App\Support\NepaliDate;
use Illuminate\Database\Seeder;

/**
 * Sample content for local development and demos. NOT for production.
 * The school name and people here are fictional.
 */
class DemoContentSeeder extends Seeder
{
    public function run(): void
    {
        $published = PublishStatus::Published;

        HeroSlide::create([
            'heading' => 'A school where every child is known, challenged and cared for',
            'description' => 'From early grades to SEE, we combine strong academics with sport, arts and service, in a safe and caring campus in Lalitpur.',
            'primary_label' => 'Apply for admission', 'primary_url' => '/admissions',
            'secondary_label' => 'Discover our school', 'secondary_url' => '/about',
        ]);

        foreach ([['850', '+', 'Students enrolled'], ['48', null, 'Qualified teachers'], ['26', null, 'Years of teaching'], ['120', '+', 'Awards and distinctions']] as $i => [$v, $s, $l]) {
            Statistic::create(['value' => $v, 'suffix' => $s, 'label' => $l, 'sort_order' => $i]);
        }

        HomepageSection::where('key', 'welcome')->update([
            'title' => 'Welcome to Himalayan Valley',
            'content' => '<p>Since 2057 BS, families across Lalitpur have trusted us to give their children an education that balances academic rigour with values, curiosity and confidence. Our small class sizes mean teachers know every student by name, and by strength.</p>',
        ]);
        HomepageSection::where('key', 'programs')->update(['subtitle' => 'A clear path from the early years to the Secondary Education Examination.']);
        HomepageSection::where('key', 'why_choose')->update([
            'subtitle' => 'What sets a Himalayan Valley education apart.',
            'data' => ['items' => [
                ['icon' => 'academic-cap', 'title' => 'Qualified, caring teachers', 'text' => 'Every teacher holds a relevant degree and takes part in regular training on modern teaching methods.'],
                ['icon' => 'chart-bar', 'title' => 'Consistent SEE results', 'text' => 'Structured preparation, mock exams and individual support help students reach their potential.'],
                ['icon' => 'computer-desktop', 'title' => 'Modern learning spaces', 'text' => 'Science and computer labs, a well-stocked library and bright, well-ventilated classrooms.'],
                ['icon' => 'heart', 'title' => 'Student-centred approach', 'text' => 'Small classes, regular parent–teacher meetings and attention to each child\'s well-being.'],
                ['icon' => 'trophy', 'title' => 'Beyond the classroom', 'text' => 'Football, basketball, music, dance, debate, scouts and eco-club activities every week.'],
                ['icon' => 'shield-check', 'title' => 'Safe and secure campus', 'text' => 'CCTV, trained guards, a school nurse and safe transport on supervised routes.'],
            ]],
        ]);
        HomepageSection::where('key', 'admission_cta')->update([
            'title' => 'Admissions open for the 2083 academic session',
            'subtitle' => 'Seats are available from Nursery to Grade 9. Send an inquiry and our admissions office will call you within two working days.',
        ]);

        Page::where('slug', Page::INTRODUCTION)->update([
            'status' => $published, 'title' => 'Our school', 'sort_order' => 0,
            'excerpt' => 'A co-educational secondary school in Lalitpur, committed to academic excellence and strong values since 2057 BS.',
        ]);
        Page::firstWhere('slug', Page::INTRODUCTION)->update(['content' => '<p>Himalayan Valley Secondary School was founded in 2057 BS by a group of educators who believed that every child in the valley deserved a modern, caring education.</p><h2>Our philosophy</h2><p>We believe children learn best when they feel safe, are challenged appropriately and see the purpose of what they learn. Our teaching combines the national curriculum with project work, inquiry and community service.</p><h2>Our educational approach</h2><ul><li>Small classes with individual attention</li><li>Continuous assessment alongside terminal exams</li><li>Regular parent–teacher communication</li></ul>']);

        $principal = Page::firstWhere('slug', Page::PRINCIPAL_MESSAGE);
        $principal->update([
            'status' => $published, 'sort_order' => 1,
            'excerpt' => 'Our goal is simple: that every student leaves us confident, curious and kind, and ready for whatever comes next.',
            'content' => '<p>Dear parents, students and well-wishers,</p><p>It is a privilege to lead a school community that cares so deeply about learning. At Himalayan Valley, we measure success not only in examination results, of which we are proud, but in the confidence, character and curiosity of our students.</p><p>I warmly invite you to visit our campus and meet our teachers.</p>',
            'data' => ['name' => 'Sita Sharma', 'designation' => 'Principal', 'qualification' => 'M.Ed., Tribhuvan University'],
        ]);

        foreach ([
            ['Mission, vision and values', 'mission-vision', 'Why we exist, where we are heading, and the values that guide us.', '<h2>Mission</h2><p>To provide a safe, inclusive and stimulating environment where every student achieves academic excellence and grows in character.</p><h2>Vision</h2><p>To be a leading school in the valley, known for nurturing confident, responsible citizens.</p><h2>Core values</h2><ul><li>Respect</li><li>Integrity</li><li>Curiosity</li><li>Service</li></ul>'],
            ['Our history', 'history', 'From a small school of 60 students to a community of over 850.', '<p>The school opened in 2057 BS with 60 students and 6 teachers in a rented building. Today we have our own campus, with science and computer labs and a sports ground.</p>'],
        ] as $i => [$title, $slug, $excerpt, $content]) {
            Page::create(['type' => PageType::About, 'title' => $title, 'slug' => $slug, 'excerpt' => $excerpt, 'content' => $content, 'status' => $published, 'sort_order' => $i + 2]);
        }
        foreach ([['Code of conduct', 'Expectations for students in and around school.'], ['Discipline policy', 'How we support positive behaviour and handle concerns.'], ['Admission policy', 'Fair and transparent principles for admitting students.']] as $i => [$title, $excerpt]) {
            Page::create(['type' => PageType::Policy, 'title' => $title, 'excerpt' => $excerpt, 'content' => '<p>'.$excerpt.' The full policy is available from the school office.</p>', 'status' => $published, 'sort_order' => $i]);
        }
        foreach ([['Curriculum', 'We follow the national curriculum set by the Curriculum Development Centre (CDC).'], ['Teaching methodology', 'Activity-based learning, projects and continuous assessment.'], ['Academic calendar', 'Key dates for the academic year.'], ['SEE preparation', 'How we prepare Grade 10 students for the Secondary Education Examination.']] as $i => [$title, $excerpt]) {
            Page::create(['type' => PageType::Academic, 'title' => $title, 'excerpt' => $excerpt, 'content' => '<p>'.$excerpt.'</p>', 'status' => $published, 'sort_order' => $i]);
        }
        foreach ([
            ['Eligibility and requirements', 'eligibility', '<p>Students are admitted to the grade appropriate for their age and previous schooling. Admission to Grades 1–9 requires an entrance assessment in English, Nepali and Mathematics.</p>'],
            ['Admission process', 'admission-process', '<ol><li>Send an admission inquiry or visit the school office.</li><li>Collect and submit the application form.</li><li>Sit the entrance assessment (Grade 1 and above).</li><li>Attend an interview with the principal.</li><li>Complete admission and fee payment.</li></ol>'],
            ['Required documents', 'required-documents', '<ul><li>Birth certificate (copy)</li><li>Transfer certificate and character certificate from the previous school</li><li>Mark sheet of the last grade completed</li><li>Four passport-size photographs</li></ul>'],
        ] as $i => [$title, $slug, $content]) {
            Page::create(['type' => PageType::Admission, 'title' => $title, 'slug' => $slug, 'content' => $content, 'status' => $published, 'sort_order' => $i]);
        }
        Page::where('slug', Page::PRIVACY_POLICY)->update(['status' => $published]);
        Page::firstWhere('slug', Page::PRIVACY_POLICY)->update(['content' => '<p>This website collects only the information you choose to send us through the inquiry and contact forms. We use it only to respond to you and never sell or share it.</p>']);

        foreach ([['When does admission open?', 'Admissions for the new session usually open in Falgun. Mid-year admission is possible when seats are available.'], ['Do you provide transportation?', 'Yes. School buses run on supervised routes across Lalitpur and parts of Kathmandu.'], ['Is there an entrance test?', 'Yes, for Grade 1 and above. It covers English, Nepali and Mathematics at the level of the previous grade.']] as $i => [$q, $a]) {
            Faq::create(['question' => $q, 'answer' => $a, 'sort_order' => $i]);
        }

        foreach ([['Pre-primary', 'Nursery – UKG', 'Play-based learning that builds language, numbers and social skills.'], ['Primary', 'Grades 1–5', 'Strong foundations in literacy, numeracy, science and the arts.'], ['Lower secondary', 'Grades 6–8', 'Subject teachers, lab work and growing independence.'], ['Secondary', 'Grades 9–10', 'Focused preparation for the Secondary Education Examination (SEE).']] as $i => [$name, $range, $summary]) {
            AcademicProgram::create(['name' => $name, 'grade_range' => $range, 'summary' => $summary, 'description' => "<p>{$summary}</p>", 'status' => $published, 'sort_order' => $i]);
        }

        foreach ([['Science laboratory', 'Separate physics, chemistry and biology work areas for practical learning.'], ['Computer laboratory', 'Forty networked computers with supervised internet access.'], ['Library', 'Over 6,000 books in English and Nepali, plus a quiet reading room.'], ['Sports ground', 'Football ground, basketball court and space for athletics.'], ['Transportation', 'School buses on supervised routes with trained staff.'], ['Classrooms', 'Bright, well-ventilated classrooms with whiteboards and projectors.']] as $i => [$title, $summary]) {
            Facility::create(['title' => $title, 'summary' => $summary, 'description' => "<p>{$summary}</p>", 'status' => $published, 'sort_order' => $i]);
        }

        foreach ([
            ['Sita Sharma', 'Principal', TeamGroup::Leadership, 'M.Ed., Tribhuvan University', '22 years'],
            ['Ramesh Adhikari', 'Vice-principal', TeamGroup::Leadership, 'M.Sc. Mathematics', '18 years'],
            ['Anita Gurung', 'Head of Science', TeamGroup::Teaching, 'M.Sc. Chemistry', '12 years'],
            ['Bikash Thapa', 'English teacher', TeamGroup::Teaching, 'M.A. English', '9 years'],
            ['Sunita Maharjan', 'Nepali teacher', TeamGroup::Teaching, 'M.A. Nepali', '15 years'],
            ['Prakash Karki', 'Computer teacher', TeamGroup::Teaching, 'BIT', '6 years'],
            ['Kamala Shrestha', 'Admin officer', TeamGroup::Administration, 'BBS', '10 years'],
        ] as $i => [$name, $role, $group, $qual, $exp]) {
            TeacherProfile::create(['name' => $name, 'designation' => $role, 'group' => $group, 'qualification' => $qual, 'experience' => $exp, 'sort_order' => $i]);
        }

        $author = User::where('role', Role::SchoolAdmin)->first();
        $cats = collect(['School life', 'Academics', 'Sports'])->mapWithKeys(fn ($n) => [$n => NewsCategory::create(['name' => $n])]);
        foreach ([
            ['Students shine at the inter-school science fair', 'Academics', 'Our Grade 9 team won first place for their low-cost water filter project.', 3],
            ['Annual sports week concludes with record participation', 'Sports', 'More than 700 students took part in five days of athletics, football and basketball.', 12],
            ['New library reading programme launched', 'School life', 'Students in Grades 1–5 now have a daily 20-minute reading period.', 25],
            ['Grade 10 farewell and blessing ceremony', 'School life', 'Teachers and juniors gave the SEE batch a warm send-off.', 40],
        ] as [$title, $cat, $excerpt, $daysAgo]) {
            NewsArticle::create(['title' => $title, 'category_id' => $cats[$cat]->id, 'author_id' => $author?->id, 'excerpt' => $excerpt, 'content' => "<p>{$excerpt}</p><p>More details will be shared with parents in the next newsletter.</p>", 'status' => $published, 'published_at' => now()->subDays($daysAgo)]);
        }

        $nc = NoticeCategory::pluck('id', 'name');
        foreach ([
            ['Second terminal examination routine published', 'Examination', 2, true, null],
            ['School closed for Tihar holidays', 'Holiday', 5, false, now()->addDays(20)],
            ['Admission open for the 2083 session', 'Admission', 9, true, null],
            ['Parent–teacher meeting for Grades 6–10', 'General', 14, false, now()->addDays(3)],
            ['Dashain vacation notice', 'Holiday', 60, false, now()->subDays(20)],
        ] as [$title, $cat, $daysAgo, $pinned, $expires]) {
            Notice::create(['title' => $title, 'category_id' => $nc[$cat], 'description' => "<p>{$title}. Please contact the school office for details.</p>", 'is_pinned' => $pinned, 'status' => $published, 'published_at' => now()->subDays($daysAgo), 'expires_at' => $expires]);
        }

        foreach ([
            ['Annual parents\' day', 10, 'School ground'],
            ['Inter-house football tournament', 18, 'School sports ground'],
            ['Science and art exhibition', 32, 'Main hall'],
            ['Teachers\' day celebration', -30, 'Main hall'],
        ] as [$title, $inDays, $location]) {
            $start = now()->addDays($inDays)->setTime(10, 0);
            Event::create(['title' => $title, 'description' => "<p>Join us for the {$title}.</p>", 'location' => $location, 'starts_at' => $start, 'ends_at' => $start->copy()->addHours(5), 'status' => $published]);
        }

        foreach ([
            ['100% pass rate in SEE 2082', AchievementCategory::See, 'All 64 students passed, with 21 achieving GPA 3.6 or above.', true],
            ['District champions in inter-school football', AchievementCategory::Sports, 'Our under-16 team won the district tournament without losing a match.', false],
            ['First place at the provincial science fair', AchievementCategory::Competition, 'Recognised for a low-cost water filtration project.', false],
            ['Best cultural performance award', AchievementCategory::Cultural, 'Awarded at the municipality cultural festival for a traditional dance.', false],
        ] as $i => [$title, $cat, $desc, $hl]) {
            Achievement::create(['title' => $title, 'category' => $cat, 'description' => $desc, 'achieved_on' => now()->subMonths($i * 3 + 2), 'is_highlighted' => $hl, 'status' => $published, 'sort_order' => $i]);
        }

        foreach ([
            ['Rajendra Basnet', 'Parent of a Grade 7 student', 'The teachers genuinely know my daughter. We get regular updates and she looks forward to school every day.'],
            ['Pooja Rai', 'Alumna, SEE 2079', 'The support I got preparing for SEE, especially the extra classes in maths and science, made all the difference.'],
            ['Hari Prasad Joshi', 'Parent of two students', 'A safe environment, good discipline and plenty of activities beyond studies. We are very happy with the school.'],
        ] as $i => [$name, $rel, $body]) {
            Testimonial::create(['name' => $name, 'relationship' => $rel, 'body' => $body, 'status' => $published, 'sort_order' => $i]);
        }

        // Sample inquiries (fictional people).
        $bs = (int) NepaliDate::bs(now(), 'Y');
        foreach ([
            ['Ram Bahadur Thapa', 'Sita Thapa', '9841234567', 'Grade 6', 'new'],
            ['Maya Gurung', 'Aarav Gurung', '9801234567', 'Nursery', 'contacted'],
            ['Krishna Shrestha', 'Anisha Shrestha', '015551234', 'Grade 9', 'under_review'],
        ] as $i => [$guardian, $student, $phone, $grade, $status]) {
            AdmissionInquiry::create([
                'reference' => sprintf('ADM-%d-%04d', $bs, $i + 1), 'sequence' => $i + 1, 'bs_year' => $bs,
                'guardian_name' => $guardian, 'student_name' => $student, 'phone' => $phone, 'applying_grade' => $grade,
                'message' => 'We would like to visit the school.', 'status' => $status, 'notified_at' => now(),
            ]);
        }
        ContactInquiry::create([
            'reference' => sprintf('MSG-%d-0001', $bs), 'sequence' => 1, 'bs_year' => $bs, 'name' => 'Hari Prasad Joshi',
            'phone' => '9851234567', 'subject' => 'School bus route', 'message' => 'Does the school bus come to Kirtipur?', 'notified_at' => now(),
        ]);
    }
}
