<?php

namespace App\Support;

use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\College;
use App\Models\Course;
use App\Models\CourseOffering;
use App\Models\CoursePrerequisite;
use App\Models\Curriculum;
use App\Models\CurriculumCourse;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Program;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class AcademicCatalog
{
    /** @return array<string, array{title: string, model: class-string<Model>, fields: list<array{key: string, label: string, type: string, required?: bool, relation?: class-string<Model>, option_label?: string, choices?: array<int|string, string>}>, summary: list<string>, filters?: list<string>}> */
    public static function definitions(): array
    {
        $status = ['active' => 'Active', 'inactive' => 'Inactive', 'archived' => 'Archived'];

        return [
            'academic-years' => ['title' => 'Academic Years', 'model' => AcademicYear::class, 'fields' => [
                self::field('name', 'Academic year', 'text', true), self::field('starts_on', 'Start date', 'date', true), self::field('ends_on', 'End date', 'date', true), self::choices('status', 'Status', $status),
            ], 'summary' => ['name', 'starts_on', 'ends_on', 'status']],
            'academic-terms' => ['title' => 'Academic Terms', 'model' => AcademicTerm::class, 'fields' => [
                self::related('academic_year_id', 'Academic year', AcademicYear::class, 'name'), self::field('name', 'Term name', 'text', true), self::field('starts_on', 'Start date', 'date', true), self::field('ends_on', 'End date', 'date', true), self::field('enrollment_opens_on', 'Enrollment opens', 'date'), self::field('enrollment_closes_on', 'Enrollment closes', 'date'), self::choices('status', 'Status', ['active' => 'Active', 'inactive' => 'Inactive', 'archived' => 'Archived']), self::choices('is_current', 'Current term', ['0' => 'No', '1' => 'Yes']),
            ], 'summary' => ['name', 'academic_year_id', 'starts_on', 'ends_on', 'status']],
            'colleges' => ['title' => 'Colleges', 'model' => College::class, 'fields' => [
                self::field('code', 'College code', 'text', true), self::field('name', 'College name', 'text', true), self::field('description', 'Description', 'textarea'), self::choices('status', 'Status', $status),
            ], 'summary' => ['code', 'name', 'status']],
            'departments' => ['title' => 'Departments', 'model' => Department::class, 'fields' => [
                self::related('college_id', 'College', College::class, 'name'), self::related('head_user_id', 'Department Head account', User::class, 'name', false), self::field('code', 'Department code', 'text', true), self::field('name', 'Department name', 'text', true), self::field('description', 'Description', 'textarea'), self::choices('status', 'Status', $status),
            ], 'summary' => ['code', 'name', 'college_id', 'head_user_id', 'status']],
            'programs' => ['title' => 'Degree Programs', 'model' => Program::class, 'fields' => [
                self::related('department_id', 'Department', Department::class, 'name'), self::field('code', 'Program code', 'text', true), self::field('name', 'Program name', 'text', true), self::field('degree_type', 'Degree type', 'text', true), self::field('standard_duration_years', 'Standard duration (years)', 'number', true), self::field('description', 'Description', 'textarea'), self::choices('status', 'Status', $status),
            ], 'summary' => ['code', 'name', 'department_id', 'degree_type', 'status']],
            'sections' => ['title' => 'Sections', 'model' => Section::class, 'fields' => [
                self::related('program_id', 'Degree program', Program::class, 'code'), self::field('year_level', 'Year level', 'number', true), self::field('name', 'Section name or code', 'text', true),
            ], 'summary' => ['program_id', 'year_level', 'name']],
            'courses' => ['title' => 'Subject Catalog', 'model' => Course::class, 'fields' => [
                self::related('department_id', 'Owning department', Department::class, 'name'), self::field('code', 'Subject code', 'text', true), self::field('title', 'Subject title', 'text', true), self::field('description', 'Description', 'textarea'), self::field('lecture_units', 'Lecture units', 'number', true), self::field('laboratory_units', 'Laboratory units', 'number', true), self::field('lecture_hours', 'Lecture hours', 'number', true), self::field('laboratory_hours', 'Laboratory hours', 'number', true), self::choices('status', 'Status', $status),
            ], 'summary' => ['code', 'title', 'department_id', 'total_units', 'status']],
            'course-prerequisites' => ['title' => 'Subject Prerequisites', 'model' => CoursePrerequisite::class, 'fields' => [
                self::related('course_id', 'Subject', Course::class, 'code'), self::related('prerequisite_course_id', 'Prerequisite subject', Course::class, 'code'), self::choices('type', 'Rule type', ['prerequisite' => 'Prerequisite', 'co_requisite' => 'Co-requisite']),
            ], 'summary' => ['course_id', 'prerequisite_course_id', 'type']],
            'course-offerings' => ['title' => 'Subject Offerings & Sections', 'model' => CourseOffering::class, 'fields' => [
                self::related('course_id', 'Subject', Course::class, 'code'), self::related('academic_term_id', 'Academic term', AcademicTerm::class, 'name'),
                self::field('section', 'Section', 'section', true), self::field('schedule', 'Schedule notes', 'text'), self::field('room', 'Room', 'text'), self::field('capacity', 'Class capacity', 'number', true),
                self::choices('enrollment_status', 'Registration', ['open' => 'Open', 'closed' => 'Closed']), self::choices('meeting_days', 'Meeting days', ['MWF' => 'Mon / Wed / Fri', 'TTh' => 'Tue / Thu', 'MW' => 'Mon / Wed', 'TThSat' => 'Tue / Thu / Sat']),
                self::field('starts_at', 'Class starts', 'time'), self::field('ends_at', 'Class ends', 'time'),
            ], 'summary' => ['course_id', 'academic_term_id', 'section', 'capacity', 'enrollment_status']],
            'curricula' => ['title' => 'Curricula', 'model' => Curriculum::class, 'fields' => [
                self::related('program_id', 'Program', Program::class, 'name'), self::related('academic_year_id', 'Effective academic year', AcademicYear::class, 'name'), self::field('code', 'Curriculum code', 'text', true), self::field('name', 'Curriculum name', 'text', true), self::field('version', 'Version', 'number', true), self::choices('status', 'Status', ['draft' => 'Draft', 'published' => 'Published', 'archived' => 'Archived']),
            ], 'summary' => ['code', 'name', 'program_id', 'academic_year_id', 'version', 'status']],
            'curriculum-courses' => ['title' => 'Curriculum Subjects', 'model' => CurriculumCourse::class, 'fields' => [
                self::related('curriculum_id', 'Curriculum', Curriculum::class, 'name'), self::related('course_id', 'Subject', Course::class, 'code'), self::field('recommended_year_level', 'Recommended year level', 'number', true), self::choices('recommended_semester', 'Recommended semester', ['First Semester' => 'First Semester', 'Second Semester' => 'Second Semester', 'Summer' => 'Summer']), self::choices('classification', 'Classification', ['required' => 'Required', 'elective' => 'Elective']), self::field('display_order', 'Display order', 'number'),
            ], 'summary' => ['curriculum_id', 'course_id', 'recommended_year_level', 'recommended_semester', 'classification']],
            'students' => ['title' => 'Student Records', 'model' => Student::class, 'fields' => [
                self::related('user_id', 'Student account', User::class, 'name'), self::related('program_id', 'Program', Program::class, 'name'), self::related('curriculum_id', 'Curriculum', Curriculum::class, 'name', false), self::field('student_number', 'Student number', 'text', true), self::field('admission_date', 'Admission date', 'date'), self::field('year_level', 'Current year level', 'number', true), self::choices('status', 'Academic status', ['active' => 'Active', 'on_leave' => 'On leave', 'graduated' => 'Graduated', 'withdrawn' => 'Withdrawn', 'inactive' => 'Inactive']),
            ], 'summary' => ['student_number', 'user_id', 'program_id', 'year_level', 'status']],
            'faculty' => ['title' => 'Faculty Records', 'model' => Faculty::class, 'fields' => [
                self::related('user_id', 'Faculty account', User::class, 'name'), self::related('department_id', 'Department', Department::class, 'name'), self::field('employee_number', 'Employee number', 'text', true), self::choices('employment_status', 'Employment status', ['active' => 'Active', 'on_leave' => 'On leave', 'resigned' => 'Resigned', 'retired' => 'Retired']),
            ], 'summary' => ['employee_number', 'user_id', 'department_id', 'employment_status']],
        ];
    }

    /** @return array{key: string, label: string, type: string, required?: bool} */
    private static function field(string $key, string $label, string $type, bool $required = false): array
    {
        return array_filter(['key' => $key, 'label' => $label, 'type' => $type, 'required' => $required], fn ($value) => $value !== false);
    }

    /** @param array<int|string, string> $choices
     * @return array{key: string, label: string, type: string, choices: array<int|string, string>}
     */
    private static function choices(string $key, string $label, array $choices): array
    {
        return ['key' => $key, 'label' => $label, 'type' => 'select', 'choices' => $choices];
    }

    /** @return array{key: string, label: string, type: string, relation: class-string<Model>, option_label: string, required?: bool} */
    /** @param class-string<Model> $relation
     * @return array{key: string, label: string, type: string, relation: class-string<Model>, option_label: string, required?: bool}
     */
    private static function related(string $key, string $label, string $relation, string $optionLabel, bool $required = true): array
    {
        return array_filter(['key' => $key, 'label' => $label, 'type' => 'relation', 'relation' => $relation, 'option_label' => $optionLabel, 'required' => $required], fn ($value) => $value !== false);
    }
}
