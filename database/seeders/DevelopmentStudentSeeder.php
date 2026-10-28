<?php

namespace Database\Seeders;

use App\Models\AcademicTerm;
use App\Models\Course;
use App\Models\CourseOffering;
use App\Models\Enrollment;
use App\Models\Faculty;
use App\Models\Program;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentPet;
use App\Models\User;
use App\Services\CapybaraProgressionService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use LogicException;

class DevelopmentStudentSeeder extends Seeder
{
    private const NAMES = [
        'Ana Lopez', 'Mark Reyes', 'Maria Santos', 'Miguel Tan',
        'Ella Ramos', 'Kristine Chua', 'Carlo Mendoza', 'Alex Rivera',
        'Sofia Garcia', 'Rafael Bautista', 'Nina Villanueva', 'Daniel Cruz',
        'Mia Flores', 'Luis Navarro', 'Chloe Lim', 'Gabriel Dela Torre',
        'Bea Castillo', 'Ethan Santos', 'Yana Perez', 'Marco Villanueva',
        'Aira Mendoza', 'Noah Garcia', 'Liza Torres', 'Joaquin Reyes',
    ];

    private const CAPYBARA_LEVELS = [
        1, 3, 6, 9, 12, 18, 22, 27, 34, 45, 50, 7,
        15, 30, 49, 5, 10, 20, 31, 40, 2, 8, 21, 50,
    ];

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new LogicException('Development students may only be seeded in local or testing environments.');
        }

        $program = Program::query()->where('code', 'BSIT')->firstOrFail();
        $term = AcademicTerm::query()->where('is_current', true)->where('status', 'active')->firstOrFail();
        $faculty = Faculty::query()->with('user')->whereHas('user', fn ($query) => $query->where('email', 'faculty@campusone.test'))->firstOrFail();
        $courseCodes = ['GE-MMW', 'GE-STS', 'IT-101', 'IT-102', 'IT-103', 'IT-201', 'CS-101'];
        $courses = Course::query()->whereIn('code', $courseCodes)->get()->keyBy('code');
        if ($courses->count() !== count($courseCodes)) {
            throw new LogicException('Run AcademicFoundationSeeder before DevelopmentStudentSeeder.');
        }

        $courseCodesByYear = [
            1 => ['GE-MMW', 'GE-STS', 'IT-101', 'IT-103'],
            2 => ['IT-102', 'IT-201'],
            3 => ['IT-201', 'CS-101'],
            4 => ['IT-201', 'CS-101'],
        ];
        $scheduleTimes = [
            ['MWF 8:00-9:00', 'MWF', '08:00', '09:00'],
            ['TTh 10:00-11:30', 'TTh', '10:00', '11:30'],
            ['MWF 1:00-2:00', 'MWF', '13:00', '14:00'],
            ['TTh 2:00-3:30', 'TTh', '14:00', '15:30'],
        ];
        $password = Hash::make('CampusOne-Test-2026!');

        DB::transaction(function () use ($program, $term, $faculty, $courses, $courseCodesByYear, $scheduleTimes, $password): void {
            foreach (self::NAMES as $index => $name) {
                $yearLevel = ($index % 4) + 1;
                $sectionLetter = intdiv($index, 4) % 2 === 0 ? 'A' : 'B';
                $sectionName = "BSIT-{$yearLevel}{$sectionLetter}";
                $email = sprintf('playground.student.%02d@campusone.test', $index + 1);

                $user = User::query()->firstOrCreate(['email' => $email], [
                    'name' => $name,
                    'password' => $password,
                ]);
                if ($user->email_verified_at === null) {
                    $user->forceFill(['email_verified_at' => now()])->save();
                }

                $student = Student::query()->firstOrCreate(['user_id' => $user->id], [
                    'program_id' => $program->id,
                    'curriculum_id' => $program->curricula()->where('status', 'published')->value('id'),
                    'gender' => $index % 2 === 0 ? 'female' : 'male',
                    'student_number' => sprintf('DEMO-2026-%04d', $index + 1),
                    'admission_date' => sprintf('%d-06-01', 2026 - $yearLevel + 1),
                    'year_level' => $yearLevel,
                    'status' => 'active',
                ]);

                $section = Section::query()->firstOrCreate(['name' => $sectionName], [
                    'program_id' => $program->id,
                    'year_level' => $yearLevel,
                ]);
                if ($section->program_id === null && $section->year_level === null) {
                    $section->update(['program_id' => $program->id, 'year_level' => $yearLevel]);
                }

                foreach ($courseCodesByYear[$yearLevel] as $courseIndex => $courseCode) {
                    [$schedule, $days, $startsAt, $endsAt] = $scheduleTimes[$courseIndex % count($scheduleTimes)];
                    $offering = CourseOffering::query()->firstOrCreate([
                        'course_id' => $courses[$courseCode]->id,
                        'academic_term_id' => $term->id,
                        'section' => $sectionName,
                    ], [
                        'faculty_id' => $faculty->id,
                        'instructor' => $faculty->user->name,
                        'schedule' => $schedule,
                        'room' => 'Computer Lab '.(($yearLevel + $courseIndex) % 3 + 1),
                        'capacity' => 40,
                        'enrollment_status' => 'open',
                        'meeting_days' => $days,
                        'starts_at' => $startsAt,
                        'ends_at' => $endsAt,
                    ]);

                    Enrollment::query()->firstOrCreate([
                        'student_id' => $student->id,
                        'course_offering_id' => $offering->id,
                    ], ['status' => 'enrolled']);
                }

                $this->seedCapybaraProgress($student, self::CAPYBARA_LEVELS[$index]);
            }
        });

        $this->command->info('24 development students seeded across four year levels, eight sections, and Capybara levels 1–50.');
    }

    private function seedCapybaraProgress(Student $student, int $level): void
    {
        $pet = StudentPet::query()->firstOrCreate(['student_id' => $student->id]);
        if ($pet->transactions()->exists()) {
            return;
        }

        $totalXp = CapybaraProgressionService::requiredTotalXp($level);
        $pet->forceFill(['total_xp' => $totalXp, 'level' => $level])->save();

        $unlocks = collect(config('capybara-world.appearance_unlocks'))
            ->filter(fn (array $unlock): bool => $level >= $unlock['level'])
            ->values();
        foreach ($unlocks as $unlock) {
            $pet->appearanceUnlocks()->firstOrCreate(
                ['unlock_key' => $unlock['key']],
                ['level_required' => $unlock['level']],
            );
        }

        $unlockKeys = $unlocks->pluck('key')->all();
        if ($unlockKeys === []) {
            $pet->appearanceUnlocks()->delete();
        } else {
            $pet->appearanceUnlocks()->whereNotIn('unlock_key', $unlockKeys)->delete();
        }
    }
}
