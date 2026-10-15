<?php

namespace App\Http\Requests;

use App\Enums\Role;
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
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class AcademicResourceRequest extends FormRequest
{
    /** @var array<string, class-string<Model>> */
    private const MODELS = [
        'academic-years' => AcademicYear::class,
        'academic-terms' => AcademicTerm::class,
        'colleges' => College::class,
        'departments' => Department::class,
        'programs' => Program::class,
        'sections' => Section::class,
        'courses' => Course::class,
        'course-offerings' => CourseOffering::class,
        'course-prerequisites' => CoursePrerequisite::class,
        'curricula' => Curriculum::class,
        'curriculum-courses' => CurriculumCourse::class,
        'students' => Student::class,
        'faculty' => Faculty::class,
    ];

    protected function prepareForValidation(): void
    {
        if ($this->route('resource') !== 'courses') {
            return;
        }

        $lecture = (float) $this->input('lecture_units', 0);
        $laboratory = (float) $this->input('laboratory_units', 0);
        $this->merge(['total_units' => round($lecture + $laboratory, 1), 'units' => round($lecture + $laboratory, 1)]);
    }

    public function authorize(): bool
    {
        $model = self::MODELS[$this->route('resource')] ?? null;
        if ($model === null) {
            return false;
        }

        $recordId = $this->route('record');
        $record = $recordId === null ? null : $model::query()->find((int) $recordId);
        $ability = $this->isMethod('post') ? 'create' : 'update';

        return $this->user()?->can($ability, $record ?? $model) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $resource = $this->route('resource');
        $recordId = $this->route('record');
        $model = self::MODELS[$this->route('resource')] ?? null;
        $record = $recordId === null || $model === null ? null : $model::query()->find((int) $recordId);
        $id = $record?->getKey();
        // Academic resource editors submit a complete record on both POST and PUT.
        // Keep these as single rules because each is embedded inside a rule array.
        $required = 'required';
        $optional = 'nullable';

        return match ($resource) {
            'academic-years' => [
                'name' => [$required, 'string', 'max:20', Rule::unique('academic_years', 'name')->ignore($id)],
                'starts_on' => [$required, 'date'], 'ends_on' => [$required, 'date', 'after:starts_on'],
                'status' => [$optional, Rule::in(['active', 'inactive', 'archived'])],
            ],
            'academic-terms' => [
                'academic_year_id' => [$required, 'integer', 'exists:academic_years,id'],
                'name' => [$required, 'string', 'max:100', Rule::unique('academic_terms', 'name')->where('academic_year_id', $this->input('academic_year_id'))->ignore($id)],
                'starts_on' => [$required, 'date'], 'ends_on' => [$required, 'date', 'after:starts_on'],
                'enrollment_opens_on' => [$optional, 'date', 'after_or_equal:starts_on', 'before_or_equal:ends_on'], 'enrollment_closes_on' => [$optional, 'date', 'after_or_equal:starts_on', 'before_or_equal:ends_on'],
                'status' => [$optional, Rule::in(['active', 'inactive', 'archived'])], 'is_current' => [$optional, 'boolean'],
            ],
            'colleges' => $this->coded('colleges', $id, $required, $optional, ['name' => [$required, 'string', 'max:255'], 'description' => [$optional, 'string', 'max:5000']]),
            'departments' => $this->coded('departments', $id, $required, $optional, ['college_id' => [$required, 'integer', 'exists:colleges,id'], 'head_user_id' => [$optional, 'integer', 'exists:users,id'], 'name' => [$required, 'string', 'max:255'], 'description' => [$optional, 'string', 'max:5000']]),
            'programs' => $this->coded('programs', $id, $required, $optional, ['department_id' => [$required, 'integer', 'exists:departments,id'], 'name' => [$required, 'string', 'max:255'], 'degree_type' => [$required, 'string', 'max:40'], 'description' => [$optional, 'string', 'max:5000'], 'standard_duration_years' => [$required, 'integer', 'between:1,12']]),
            'sections' => [
                'program_id' => ['required', 'integer', 'exists:programs,id'],
                'year_level' => ['required', 'integer', 'between:1,12'],
                'name' => ['required', 'string', 'max:40', Rule::unique('sections', 'name')->ignore($id)],
            ],
            'courses' => $this->coded('courses', $id, $required, $optional, ['department_id' => [$required, 'integer', 'exists:departments,id'], 'title' => [$required, 'string', 'max:255'], 'description' => [$optional, 'string', 'max:5000'], 'lecture_units' => [$required, 'numeric', 'min:0', 'max:99.9'], 'laboratory_units' => [$required, 'numeric', 'min:0', 'max:99.9'], 'lecture_hours' => [$required, 'numeric', 'min:0', 'max:99.9'], 'laboratory_hours' => [$required, 'numeric', 'min:0', 'max:99.9']]),
            'course-prerequisites' => [
                'course_id' => [$required, 'integer', 'exists:courses,id', Rule::unique('course_prerequisites', 'course_id')->where('prerequisite_course_id', $this->input('prerequisite_course_id'))->ignore($id)], 'prerequisite_course_id' => [$required, 'integer', 'different:course_id', 'exists:courses,id'],
                'type' => [$required, Rule::in(['prerequisite', 'co_requisite'])],
            ],
            'course-offerings' => [
                'course_id' => [$required, 'integer', 'exists:courses,id'], 'academic_term_id' => [$required, 'integer', 'exists:academic_terms,id'],
                'section' => [$required, 'string', 'max:40', 'exists:sections,name', Rule::unique('course_offerings', 'section')->where('course_id', $this->input('course_id'))->where('academic_term_id', $this->input('academic_term_id'))->ignore($id)],
                'schedule' => [$optional, 'string', 'max:255'], 'room' => [$optional, 'string', 'max:60'],
                'capacity' => [$required, 'integer', 'between:1,500'], 'enrollment_status' => [$required, Rule::in(['open', 'closed'])],
                'meeting_days' => [$optional, Rule::in(['MWF', 'TTh', 'MW', 'TThSat'])],
                'starts_at' => [$optional, 'date_format:H:i'], 'ends_at' => [$optional, 'date_format:H:i', 'after:starts_at'],
            ],
            'curricula' => [
                'program_id' => [$required, 'integer', 'exists:programs,id'], 'academic_year_id' => [$required, 'integer', 'exists:academic_years,id'],
                'code' => [$required, 'string', 'max:40', Rule::unique('curricula', 'code')->ignore($id)], 'name' => [$required, 'string', 'max:255'],
                'version' => [$required, 'integer', 'min:1', 'max:999', Rule::unique('curricula', 'version')->where('program_id', $this->input('program_id'))->where('academic_year_id', $this->input('academic_year_id'))->ignore($id)], 'status' => [$required, Rule::in(['draft', 'published', 'archived'])],
            ],
            'curriculum-courses' => [
                'curriculum_id' => [$required, 'integer', 'exists:curricula,id', Rule::unique('curriculum_courses', 'curriculum_id')->where('course_id', $this->input('course_id'))->ignore($id)], 'course_id' => [$required, 'integer', 'exists:courses,id'],
                'recommended_year_level' => [$required, 'integer', 'between:1,12'], 'recommended_semester' => [$required, Rule::in(['First Semester', 'Second Semester', 'Summer'])],
                'classification' => [$required, Rule::in(['required', 'elective'])], 'display_order' => [$optional, 'integer', 'min:0'],
            ],
            'students' => [
                'user_id' => [$required, 'integer', 'exists:users,id', Rule::unique('students', 'user_id')->ignore($id)], 'program_id' => [$required, 'integer', 'exists:programs,id'],
                'curriculum_id' => [$optional, 'integer', 'exists:curricula,id'], 'student_number' => [$required, 'string', 'max:40', Rule::unique('students', 'student_number')->ignore($id)],
                'admission_date' => [$optional, 'date'], 'year_level' => [$required, 'integer', 'between:1,12'], 'status' => [$required, Rule::in(['active', 'on_leave', 'graduated', 'withdrawn', 'inactive'])],
            ],
            'faculty' => [
                'user_id' => [$required, 'integer', 'exists:users,id', Rule::unique('faculties', 'user_id')->ignore($id)], 'department_id' => [$required, 'integer', 'exists:departments,id'],
                'employee_number' => [$required, 'string', 'max:40', Rule::unique('faculties', 'employee_number')->ignore($id)],
                'employment_status' => [$required, Rule::in(['active', 'on_leave', 'resigned', 'retired'])],
            ],
            default => [],
        };
    }

    /** @return array<Closure(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $resource = $this->route('resource');
            $data = $this->all();
            if ($resource === 'departments' && ! empty($data['head_user_id']) && ! User::query()->find((int) $data['head_user_id'])?->hasRole(Role::DepartmentHead)) {
                $validator->errors()->add('head_user_id', 'Select an account that has the Department Head role.');
            }
            if ($resource === 'course-offerings' && ($data['enrollment_status'] ?? null) === 'open') {
                $existing = $this->isMethod('put') ? CourseOffering::query()->find((int) $this->route('record')) : null;
                if ($existing?->faculty_id === null) {
                    $validator->errors()->add('enrollment_status', 'Keep enrollment closed until the proposed faculty assignment is approved.');
                }
            }
            if ($resource === 'course-offerings' && ! empty($data['course_id']) && ! empty($data['section'])) {
                $section = Section::query()->where('name', $data['section'])->first();
                if ($section?->program_id !== null) {
                    $matchesCurriculum = Course::query()->whereKey((int) $data['course_id'])
                        ->whereHas('curriculumEntries', fn ($query) => $query->where('recommended_year_level', $section->year_level)
                            ->whereHas('curriculum', fn ($curriculum) => $curriculum->where('program_id', $section->program_id)->where('status', 'published')))
                        ->exists();
                    if (! $matchesCurriculum) {
                        $validator->errors()->add('section', 'This subject is not included in a published curriculum for the selected section’s program and year level.');
                    }
                }
            }
            if ($resource === 'academic-years' && ($data['ends_on'] ?? null) <= ($data['starts_on'] ?? null)) {
                $validator->errors()->add('ends_on', 'The academic year end date must follow its start date.');
            }
            if ($resource === 'academic-terms') {
                if (($data['ends_on'] ?? null) <= ($data['starts_on'] ?? null)) {
                    $validator->errors()->add('ends_on', 'The term end date must follow its start date.');
                }
                $year = AcademicYear::query()->find((int) ($data['academic_year_id'] ?? 0));
                if ($year !== null && (($data['starts_on'] ?? '') < $year->starts_on->toDateString() || ($data['ends_on'] ?? '') > $year->ends_on->toDateString())) {
                    $validator->errors()->add('starts_on', 'Term dates must stay within the selected academic year.');
                }
                if (! empty($data['enrollment_opens_on']) && ! empty($data['enrollment_closes_on']) && $data['enrollment_closes_on'] < $data['enrollment_opens_on']) {
                    $validator->errors()->add('enrollment_closes_on', 'Enrollment must close on or after it opens.');
                }
                if (($data['is_current'] ?? false) && ($data['status'] ?? 'active') !== 'active') {
                    $validator->errors()->add('is_current', 'Only an active academic term can be selected as current.');
                }
            }
            if ($resource === 'course-offerings' && ((! empty($data['meeting_days']) && (empty($data['starts_at']) || empty($data['ends_at']))) || (empty($data['meeting_days']) && (! empty($data['starts_at']) || ! empty($data['ends_at']))))) {
                $validator->errors()->add('meeting_days', 'Choose meeting days and enter both class times, or leave all three blank.');
            }
            if ($resource === 'students' && ! empty($data['curriculum_id'])) {
                $curriculum = Curriculum::query()->find((int) $data['curriculum_id']);
                if ($curriculum !== null && (int) $curriculum->program_id !== (int) ($data['program_id'] ?? 0)) {
                    $validator->errors()->add('curriculum_id', 'The selected curriculum must belong to the selected program.');
                }
            }
            if ($resource === 'curriculum-courses') {
                $curriculum = Curriculum::query()->find((int) ($data['curriculum_id'] ?? 0));
                if ($curriculum?->status === 'published' && $curriculum->students()->exists()) {
                    $validator->errors()->add('curriculum_id', 'This published curriculum is already used by students and cannot be changed. Create a new version instead.');
                }
            }
            if ($resource === 'curricula' && $this->isMethod('put')) {
                $curriculum = Curriculum::query()->find((int) $this->route('record'));
                if ($curriculum?->status === 'published' && $curriculum->students()->exists()) {
                    $validator->errors()->add('status', 'This published curriculum is in use by students. Create a new version instead of editing it.');
                }
            }
        }];
    }

    /** @param array<string, array<int, mixed>> $extra
     * @return array<string, array<int, mixed>>
     */
    private function coded(string $table, mixed $id, string $required, string $optional, array $extra): array
    {
        return [
            'code' => [$required, 'string', 'max:30', Rule::unique($table, 'code')->ignore($id)],
            ...$extra,
            'status' => [$optional, Rule::in(['active', 'inactive', 'archived'])],
        ];
    }
}
