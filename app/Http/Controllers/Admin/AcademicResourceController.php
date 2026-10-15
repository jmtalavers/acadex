<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Academic\SaveCoursePrerequisite;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\AcademicResourceRequest;
use App\Models\AcademicTerm;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\CourseOffering;
use App\Models\CoursePrerequisite;
use App\Models\Faculty;
use App\Models\Section;
use App\Models\Student;
use App\Support\AcademicCatalog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AcademicResourceController extends Controller
{
    public function releaseGrades(Request $request, int $offering): RedirectResponse
    {
        Gate::authorize('academic.manage');
        $class = CourseOffering::query()->findOrFail($offering);
        $count = DB::table('enrollments')->where('course_offering_id', $class->id)->whereNotNull('final_grade')->whereIn('status', ['enrolled', 'completed'])->update(['grade_published_at' => now(), 'updated_at' => now()]);
        if ($count === 0) {
            throw ValidationException::withMessages(['grades' => 'Enter at least one grade before publishing this class.']);
        }
        AuditLog::record($request->user(), 'registrar.grades_published', 'course_offering', 'Registrar published class grades.', ['offering_id' => $class->id, 'grade_count' => $count]);
        Inertia::flash('toast', ['type' => 'success', 'message' => $count.' grades published to students.']);

        return back();
    }

    public function catalog(): Response
    {
        Gate::authorize('academic.manage');

        return Inertia::render('admin/academic-index', [
            'resources' => collect(AcademicCatalog::definitions())->map(fn (array $definition, string $slug): array => [
                'slug' => $slug,
                'title' => $definition['title'],
                'records' => $definition['model']::query()->count(),
            ])->values()->all(),
        ]);
    }

    public function index(Request $request, string $resource): Response
    {
        $definition = $this->definition($resource);
        Gate::authorize('viewAny', $definition['model']);
        $search = $request->string('search')->trim()->limit(100)->toString();
        $status = $request->string('status')->toString();
        $modelClass = $definition['model'];
        $query = $modelClass::query();
        $table = $query->getModel()->getTable();
        if ($search !== '') {
            $searchable = collect($definition['fields'])->filter(fn (array $field): bool => in_array($field['type'], ['text'], true))->pluck('key')->values()->all();
            if ($searchable !== []) {
                $query->where(function ($builder) use ($searchable, $search): void {
                    foreach ($searchable as $index => $column) {
                        $method = $index === 0 ? 'whereLike' : 'orWhereLike';
                        $builder->{$method}($column, '%'.$search.'%');
                    }
                });
            }
        }
        if ($status !== '' && in_array($status, ['active', 'inactive', 'archived', 'draft', 'published', 'open', 'closed', 'on_leave', 'graduated', 'withdrawn', 'resigned', 'retired'], true)) {
            $statusColumn = match ($table) {
                'faculties' => 'employment_status',
                'course_offerings' => 'enrollment_status',
                default => 'status',
            };
            if (in_array($statusColumn, Schema::getColumnListing($table), true)) {
                $query->where($statusColumn, $status);
            }
        }

        $relatedLabels = $this->relatedLabels($definition['fields']);
        /** @var LengthAwarePaginator<int, Model> $records */
        $records = $query->orderBy($definition['summary'][0])->orderBy('id')->paginate(15)->withQueryString();
        $records->through(function (Model $record) use ($definition, $relatedLabels): array {
            $raw = $record->getAttributes();
            $values = [];
            foreach ($definition['fields'] as $field) {
                $value = $raw[$field['key']] ?? null;
                if ($value !== null && ($field['type'] ?? null) === 'time') {
                    $value = substr((string) $value, 0, 5);
                }
                $values[$field['key']] = $value === null ? '' : (string) $value;
            }
            $summary = [];
            foreach ($definition['summary'] as $key) {
                $value = $raw[$key] ?? null;
                if (isset($relatedLabels[$key])) {
                    $value = $relatedLabels[$key][(string) $value] ?? '—';
                }
                $summary[$key] = $value === null ? '—' : (string) $value;
            }

            return ['id' => (int) $record->getKey(), 'values' => $values, 'summary' => $summary];
        });

        return Inertia::render('admin/academic-resource', [
            'resource' => $resource,
            'title' => $definition['title'],
            'fields' => $this->fieldsWithOptions($definition['fields'], $resource),
            'summary' => $definition['summary'],
            'records' => $records,
            'filters' => ['search' => $search, 'status' => $status],
        ]);
    }

    public function store(AcademicResourceRequest $request, string $resource, SaveCoursePrerequisite $prerequisites): RedirectResponse
    {
        $definition = $this->definition($resource);
        Gate::authorize('create', $definition['model']);
        DB::transaction(function () use ($request, $resource, $definition, $prerequisites): void {
            $data = $request->validated();
            if ($resource === 'academic-terms' && filter_var($data['is_current'] ?? false, FILTER_VALIDATE_BOOL)) {
                AcademicTerm::query()->lockForUpdate()->where('is_current', true)->update(['is_current' => false]);
            }
            if ($resource === 'course-prerequisites') {
                $record = $prerequisites->handle(null, $data);
            } else {
                /** @var Model $record */
                $record = new ($definition['model']);
                if ($record instanceof Course) {
                    $data['total_units'] = round((float) $data['lecture_units'] + (float) $data['laboratory_units'], 1);
                    $data['units'] = $data['total_units'];
                }
                $record->fill($data);
                $record->save();
                $this->assignRecordRole($record);
            }
            AuditLog::record($request->user(), 'academic.record_created', $resource, 'Academic record created.', ['record_id' => $record->getKey()]);
        });
        Inertia::flash('toast', ['type' => 'success', 'message' => $definition['title'].' record created.']);

        return back();
    }

    public function update(AcademicResourceRequest $request, string $resource, int $record, SaveCoursePrerequisite $prerequisites): RedirectResponse
    {
        $definition = $this->definition($resource);
        $modelClass = $definition['model'];
        /** @var Model $item */
        $item = $modelClass::query()->findOrFail($record);
        Gate::authorize('update', $item);
        DB::transaction(function () use ($request, $resource, $item, $prerequisites): void {
            $before = $item->getAttributes();
            $oldSectionName = $item instanceof Section ? $item->name : null;
            $data = $request->validated();
            if ($resource === 'academic-terms' && filter_var($data['is_current'] ?? false, FILTER_VALIDATE_BOOL)) {
                AcademicTerm::query()->lockForUpdate()->where('id', '!=', $item->getKey())->where('is_current', true)->update(['is_current' => false]);
            }
            if ($resource === 'course-prerequisites') {
                if (! $item instanceof CoursePrerequisite) {
                    abort(404);
                }
                $prerequisites->handle($item, $data);
            } else {
                if ($item instanceof Course) {
                    $data['total_units'] = round((float) $data['lecture_units'] + (float) $data['laboratory_units'], 1);
                    $data['units'] = $data['total_units'];
                }
                $item->fill($data);
                $item->save();
                if ($oldSectionName !== null && $item instanceof Section && $item->name !== $oldSectionName) {
                    DB::table('course_offerings')->where('section', $oldSectionName)->update(['section' => $item->name]);
                }
                $this->assignRecordRole($item);
            }
            AuditLog::record($request->user(), 'academic.record_updated', $resource, 'Academic record updated.', ['record_id' => $item->getKey(), 'before' => $before, 'after' => $item->getAttributes()]);
        });
        Inertia::flash('toast', ['type' => 'success', 'message' => $definition['title'].' record updated.']);

        return back();
    }

    public function destroy(Request $request, string $resource, int $record): RedirectResponse
    {
        $definition = $this->definition($resource);
        $modelClass = $definition['model'];
        /** @var Model $item */
        $item = $modelClass::query()->findOrFail($record);
        Gate::authorize('delete', $item);
        $references = $this->references($resource, $record);
        if ($references > 0) {
            throw ValidationException::withMessages(['record' => 'This record is still referenced by academic records. Archive it instead of deleting it.']);
        }
        $before = $item->getAttributes();
        $item->delete();
        AuditLog::record($request->user(), 'academic.record_deleted', $resource, 'Unreferenced academic record deleted.', ['record_id' => $record, 'before' => $before]);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Record deleted.']);

        return back();
    }

    /** @return array{title: string, model: class-string<Model>, fields: list<array<string, mixed>>, summary: list<string>} */
    private function definition(string $resource): array
    {
        $definition = AcademicCatalog::definitions()[$resource] ?? null;
        abort_if($definition === null, 404);

        return $definition;
    }

    /** @param list<array<string, mixed>> $fields
     * @return list<array<string, mixed>>
     */
    private function fieldsWithOptions(array $fields, string $resource): array
    {
        foreach ($fields as &$field) {
            if (($field['type'] ?? null) === 'relation') {
                $relation = $field['relation'];
                if ($resource === 'course-offerings' && $relation === Course::class) {
                    $field['options'] = Course::query()->with(['curriculumEntries.curriculum'])->orderBy('code')->get()
                        ->map(fn (Course $course): array => [
                            'value' => (string) $course->id,
                            'label' => $course->code.' · '.$course->title,
                            'program_years' => $course->curriculumEntries
                                ->filter(fn ($entry): bool => $entry->curriculum?->status === 'published')
                                ->map(fn ($entry): array => ['program_id' => (string) $entry->curriculum->program_id, 'year_level' => (int) $entry->recommended_year_level])
                                ->unique(fn (array $pair): string => $pair['program_id'].'-'.$pair['year_level'])->values()->all(),
                        ])->all();
                } else {
                    $field['options'] = $this->relationOptions($relation, $field['option_label']);
                }
                unset($field['relation'], $field['option_label']);
            } elseif (($field['type'] ?? null) === 'select') {
                $options = [];
                foreach ($field['choices'] as $value => $label) {
                    $options[] = ['value' => (string) $value, 'label' => (string) $label];
                }
                $field['options'] = $options;
                unset($field['choices']);
            } elseif (($field['type'] ?? null) === 'section') {
                $field['options'] = Section::query()->with('program')->orderBy('program_id')->orderBy('year_level')->orderBy('name')->get()
                    ->map(fn (Section $section): array => [
                        'value' => $section->name,
                        'label' => ($section->program?->code ?? 'Legacy').' · '.($section->year_level ? 'Year '.$section->year_level : 'Unassigned').' · '.$section->name,
                        'program_id' => $section->program_id === null ? null : (string) $section->program_id,
                        'year_level' => $section->year_level,
                    ])->all();
            }
        }

        return $fields;
    }

    /** @param list<array<string, mixed>> $fields
     * @return array<string, array<string, string>>
     */
    private function relatedLabels(array $fields): array
    {
        $labels = [];
        foreach ($fields as $field) {
            if (($field['type'] ?? null) !== 'relation') {
                continue;
            }
            $relation = $field['relation'];
            $labels[$field['key']] = collect($this->relationOptions($relation, $field['option_label']))
                ->mapWithKeys(fn (array $option): array => [$option['value'] => $option['label']])->all();
        }

        return $labels;
    }

    private function references(string $resource, int $id): int
    {
        if ($resource === 'sections') {
            $name = Section::query()->findOrFail($id)->name;

            return DB::table('course_offerings')->where('section', $name)->count();
        }

        $tables = match ($resource) {
            'academic-years' => [['academic_terms', 'academic_year_id'], ['curricula', 'academic_year_id']],
            'academic-terms' => [['course_offerings', 'academic_term_id']],
            'colleges' => [['departments', 'college_id']],
            'departments' => [['programs', 'department_id'], ['faculties', 'department_id']],
            'programs' => [['students', 'program_id'], ['curricula', 'program_id']],
            'courses' => [['course_offerings', 'course_id'], ['curriculum_courses', 'course_id'], ['course_prerequisites', 'course_id'], ['course_prerequisites', 'prerequisite_course_id']],
            'course-offerings' => [['enrollments', 'course_offering_id']],
            'curricula' => [['students', 'curriculum_id'], ['curriculum_courses', 'curriculum_id']],
            'students' => [['enrollments', 'student_id']],
            'faculty' => [['course_offerings', 'faculty_id']],
            default => [],
        };

        $count = 0;
        foreach ($tables as [$table, $column]) {
            $count += DB::table($table)->where($column, $id)->count();
        }

        return $count;
    }

    /** @param class-string<Model> $relation
     * @return array<int, array{value: string, label: string}>
     */
    private function relationOptions(string $relation, string $labelColumn): array
    {
        if ($relation === Faculty::class) {
            return Faculty::query()->with('user')->orderBy('employee_number')->limit(500)->get()
                ->map(fn (Faculty $faculty): array => ['value' => (string) $faculty->getKey(), 'label' => $faculty->employee_number.' · '.($faculty->user->name ?? 'Faculty')])->values()->all();
        }
        if ($relation === AcademicTerm::class) {
            return AcademicTerm::query()->with('academicYear')->orderByDesc('starts_on')->limit(500)->get()
                ->map(fn (AcademicTerm $term): array => ['value' => (string) $term->getKey(), 'label' => $term->name.' · '.($term->academicYear->name ?? 'Academic year not assigned')])->values()->all();
        }

        return $relation::query()->orderBy($labelColumn)->limit(500)->get(['id', $labelColumn])
            ->map(fn (Model $item): array => ['value' => (string) $item->getKey(), 'label' => (string) $item->getAttribute($labelColumn)])->values()->all();
    }

    private function assignRecordRole(Model $record): void
    {
        if ($record instanceof Student) {
            $record->user()->firstOrFail()->assignRole(Role::Student);
        }
        if ($record instanceof Faculty) {
            $record->user()->firstOrFail()->assignRole(Role::Faculty);
        }
    }
}
