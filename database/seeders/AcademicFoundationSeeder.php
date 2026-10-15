<?php

namespace Database\Seeders;

use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\College;
use App\Models\Course;
use App\Models\CourseAnnouncement;
use App\Models\CourseAnnouncementComment;
use App\Models\CourseOffering;
use App\Models\CoursePrerequisite;
use App\Models\Curriculum;
use App\Models\CurriculumCourse;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Faculty;
use App\Models\Program;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use LogicException;

class AcademicFoundationSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new LogicException('Academic development fixtures may only be seeded in local or testing environments.');
        }

        DB::transaction(function (): void {
            $year = AcademicYear::query()->firstOrCreate(['name' => '2026-2027'], [
                'starts_on' => '2026-06-01', 'ends_on' => '2027-05-31', 'status' => 'active',
            ]);
            foreach ([
                ['First Semester', '2026-08-01', '2026-12-20', '2026-07-20', '2026-10-31'],
                ['Second Semester', '2027-01-05', '2027-05-20', '2026-12-15', '2027-01-20'],
            ] as [$name, $starts, $ends, $opens, $closes]) {
                $term = AcademicTerm::query()->firstOrCreate(['academic_year_id' => $year->id, 'name' => $name], [
                    'starts_on' => $starts, 'ends_on' => $ends,
                    'enrollment_opens_on' => $opens, 'enrollment_closes_on' => $closes,
                    'status' => 'active', 'is_current' => false,
                ]);
                if ($name === 'First Semester' && $term->enrollment_closes_on?->toDateString() === '2026-08-15') {
                    $term->update(['enrollment_closes_on' => '2026-10-31']);
                }
                if (! AcademicTerm::query()->where('is_current', true)->exists() && $name === 'First Semester') {
                    $term->forceFill(['is_current' => true])->save();
                }
            }

            $computing = College::query()->firstOrCreate(['code' => 'CCIS'], ['name' => 'College of Computing and Information Sciences', 'status' => 'active']);
            $business = College::query()->firstOrCreate(['code' => 'CBA'], ['name' => 'College of Business and Accountancy', 'status' => 'active']);
            $education = College::query()->firstOrCreate(['code' => 'COED'], ['name' => 'College of Education', 'status' => 'active']);
            $it = Department::query()->firstOrCreate(['code' => 'IT'], ['college_id' => $computing->id, 'name' => 'Information Technology', 'status' => 'active']);
            $cs = Department::query()->firstOrCreate(['code' => 'CS'], ['college_id' => $computing->id, 'name' => 'Computer Science', 'status' => 'active']);
            $businessDept = Department::query()->firstOrCreate(['code' => 'BSA'], ['college_id' => $business->id, 'name' => 'Accountancy and Business', 'status' => 'active']);
            $educationDept = Department::query()->firstOrCreate(['code' => 'EDU'], ['college_id' => $education->id, 'name' => 'Teacher Education', 'status' => 'active']);
            $departmentHead = User::query()->where('email', 'departmenthead@campusone.test')->first();
            if ($departmentHead !== null && $it->head_user_id === null) {
                $it->update(['head_user_id' => $departmentHead->id]);
            }

            $programs = [
                'BSIT' => Program::query()->firstOrCreate(['code' => 'BSIT'], ['department_id' => $it->id, 'name' => 'BS Information Technology', 'degree_type' => 'Bachelor of Science', 'standard_duration_years' => 4, 'status' => 'active']),
                'BSCS' => Program::query()->firstOrCreate(['code' => 'BSCS'], ['department_id' => $cs->id, 'name' => 'BS Computer Science', 'degree_type' => 'Bachelor of Science', 'standard_duration_years' => 4, 'status' => 'active']),
                'BSBA' => Program::query()->firstOrCreate(['code' => 'BSBA'], ['department_id' => $businessDept->id, 'name' => 'BS Business Administration', 'degree_type' => 'Bachelor of Science', 'standard_duration_years' => 4, 'status' => 'active']),
                'BSA' => Program::query()->firstOrCreate(['code' => 'BSA'], ['department_id' => $businessDept->id, 'name' => 'BS Accountancy', 'degree_type' => 'Bachelor of Science', 'standard_duration_years' => 4, 'status' => 'active']),
                'BSED' => Program::query()->firstOrCreate(['code' => 'BSED'], ['department_id' => $educationDept->id, 'name' => 'BS Secondary Education', 'degree_type' => 'Bachelor of Secondary Education', 'standard_duration_years' => 4, 'status' => 'active']),
            ];

            /** @var array<string, Course> $courses */
            $courses = [];
            foreach ([
                ['GE-MMW', 'Mathematics in the Modern World', 3, 0, 3, 0],
                ['GE-STS', 'Science, Technology, and Society', 3, 0, 3, 0],
                ['IT-101', 'Introduction to Computing', 2, 1, 2, 3],
                ['IT-102', 'Programming Fundamentals', 2, 1, 2, 3],
                ['IT-103', 'Digital Productivity Applications', 2, 1, 2, 3],
                ['IT-201', 'Data Structures and Algorithms', 2, 1, 2, 3],
                ['CS-101', 'Computer Programming', 2, 1, 2, 3],
                ['BA-101', 'Introduction to Business', 3, 0, 3, 0],
                ['ED-101', 'The Teaching Profession', 3, 0, 3, 0],
            ] as [$code, $title, $lecture, $lab, $lectureHours, $labHours]) {
                $ownerDepartment = match (true) {
                    str_starts_with($code, 'CS-') => $cs,
                    str_starts_with($code, 'BA-') => $businessDept,
                    str_starts_with($code, 'ED-') => $educationDept,
                    default => $it,
                };
                $courses[$code] = Course::query()->firstOrCreate(['code' => $code], [
                    'department_id' => $ownerDepartment->id, 'title' => $title, 'lecture_units' => $lecture, 'laboratory_units' => $lab,
                    'total_units' => $lecture + $lab, 'units' => $lecture + $lab,
                    'lecture_hours' => $lectureHours, 'laboratory_hours' => $labHours, 'status' => 'active',
                ]);
                if ($courses[$code]->department_id === null) {
                    $courses[$code]->update(['department_id' => $ownerDepartment->id]);
                }
            }
            CoursePrerequisite::query()->firstOrCreate(['course_id' => $courses['IT-201']->id, 'prerequisite_course_id' => $courses['IT-102']->id], ['type' => 'prerequisite']);

            $curriculum = Curriculum::query()->firstOrCreate(['program_id' => $programs['BSIT']->id, 'academic_year_id' => $year->id, 'version' => 1], [
                'code' => 'BSIT-2026-V1', 'name' => 'BS Information Technology Curriculum 2026', 'status' => 'published',
            ]);
            foreach ([['GE-MMW', 1, 'First Semester'], ['GE-STS', 1, 'First Semester'], ['IT-101', 1, 'First Semester'], ['IT-102', 1, 'Second Semester'], ['IT-103', 1, 'First Semester'], ['IT-201', 2, 'First Semester']] as [$code, $level, $semester]) {
                CurriculumCourse::query()->firstOrCreate(['curriculum_id' => $curriculum->id, 'course_id' => $courses[$code]->id], [
                    'recommended_year_level' => $level, 'recommended_semester' => $semester,
                    'classification' => 'required', 'display_order' => 0,
                ]);
            }

            $studentUser = User::query()->where('email', 'student@campusone.test')->first();
            if ($studentUser !== null) {
                Student::query()->firstOrCreate(['user_id' => $studentUser->id], [
                    'program_id' => $programs['BSIT']->id, 'curriculum_id' => $curriculum->id,
                    'student_number' => '2026-00001', 'admission_date' => '2026-06-01', 'year_level' => 1, 'status' => 'active',
                ]);
            }

            $facultyUser = User::query()->where('email', 'faculty@campusone.test')->first();
            $faculty = null;
            if ($facultyUser !== null) {
                $faculty = Faculty::query()->firstOrCreate(['user_id' => $facultyUser->id], [
                    'department_id' => $it->id, 'employee_number' => 'EMP-2026-001', 'employment_status' => 'active',
                ]);
            }

            if ($studentUser !== null && $faculty !== null) {
                Section::query()->firstOrCreate(['name' => 'BSIT-1A']);
                $student = Student::query()->where('user_id', $studentUser->id)->first();
                $currentTerm = AcademicTerm::query()->where('academic_year_id', $year->id)->where('name', 'First Semester')->first();
                if ($student !== null && $currentTerm !== null) {
                    foreach (['GE-MMW', 'GE-STS', 'IT-101'] as $index => $code) {
                        $offering = CourseOffering::query()->firstOrCreate([
                            'course_id' => $courses[$code]->id, 'academic_term_id' => $currentTerm->id, 'section' => 'BSIT-1A',
                        ], [
                            'faculty_id' => $faculty->id, 'instructor' => $facultyUser->name,
                            'schedule' => ['MWF 8:00-9:00', 'TTh 10:00-11:30', 'MWF 1:00-2:00'][$index],
                            'room' => ['Room 201', 'Room 202', 'Computer Lab 1'][$index],
                        ]);
                        if ($offering->meeting_days === null) {
                            $offering->update([
                                'capacity' => 40, 'enrollment_status' => 'open',
                                'meeting_days' => ['MWF', 'TTh', 'MWF'][$index],
                                'starts_at' => ['08:00', '10:00', '13:00'][$index],
                                'ends_at' => ['09:00', '11:30', '14:00'][$index],
                            ]);
                        }
                        Enrollment::query()->firstOrCreate([
                            'student_id' => $student->id, 'course_offering_id' => $offering->id,
                        ], [
                            'status' => 'enrolled',
                            'final_grade' => $index === 0 ? '1.75' : null,
                            'grade_published_at' => $index === 0 ? now()->subDay() : null,
                        ]);
                    }
                    $openSection = CourseOffering::query()->firstOrCreate([
                        'course_id' => $courses['IT-102']->id, 'academic_term_id' => $currentTerm->id, 'section' => 'BSIT-1A',
                    ], [
                        'faculty_id' => $faculty->id, 'instructor' => $facultyUser->name, 'schedule' => 'MWF 3:00-4:00', 'room' => 'Computer Lab 2',
                        'capacity' => 40, 'enrollment_status' => 'open', 'meeting_days' => 'MWF', 'starts_at' => '15:00', 'ends_at' => '16:00',
                    ]);
                    if ($openSection->meeting_days === null) {
                        $openSection->update(['meeting_days' => 'MWF', 'starts_at' => '15:00', 'ends_at' => '16:00', 'capacity' => 40, 'enrollment_status' => 'open']);
                    }
                    $additionalSection = CourseOffering::query()->firstOrCreate([
                        'course_id' => $courses['IT-103']->id, 'academic_term_id' => $currentTerm->id, 'section' => 'BSIT-1A',
                    ], [
                        'faculty_id' => $faculty->id, 'instructor' => $facultyUser->name, 'schedule' => 'TTh 2:00-3:30', 'room' => 'Computer Lab 3',
                        'capacity' => 40, 'enrollment_status' => 'open', 'meeting_days' => 'TTh', 'starts_at' => '14:00', 'ends_at' => '15:30',
                    ]);
                    if ($additionalSection->meeting_days === null) {
                        $additionalSection->update(['meeting_days' => 'TTh', 'starts_at' => '14:00', 'ends_at' => '15:30', 'capacity' => 40, 'enrollment_status' => 'open']);
                    }

                    $sampleOffering = CourseOffering::query()->where('academic_term_id', $currentTerm->id)->where('course_id', $courses['IT-101']->id)->where('section', 'BSIT-1A')->first();
                    if ($sampleOffering !== null) {
                        $announcement = CourseAnnouncement::query()->firstOrCreate([
                            'course_offering_id' => $sampleOffering->id,
                            'title' => 'Welcome to Introduction to Computing',
                        ], [
                            'faculty_id' => $faculty->id,
                            'body' => 'Welcome to class! Please review the course outline and bring your laptop to our next laboratory session. Post questions here so your classmates can follow the discussion.',
                            'published_at' => now()->subDay(),
                        ]);
                        CourseAnnouncementComment::query()->firstOrCreate([
                            'course_announcement_id' => $announcement->id,
                            'user_id' => $studentUser->id,
                        ], ['body' => 'Thank you, Ma’am. Where can we find the course outline?']);
                    }
                }
            }
        });

        $this->command->info('Sample academic years, terms, colleges, departments, programs, courses, curriculum, and people are ready.');
    }
}
