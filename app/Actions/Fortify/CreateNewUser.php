<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\SchoolSetting;
use App\Models\StudentApplication;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
            'requested_program_id' => ['required', 'integer', Rule::exists('programs', 'id')->where('status', 'active')],
            'entry_type' => ['required', Rule::in(['first_year', 'transferee', 'returning'])],
            'requested_year_level' => ['required', 'integer', 'between:1,10'],
            'contact_number' => ['nullable', 'string', 'max:40'],
            'applicant_note' => ['nullable', 'string', 'max:1000'],
        ])->validate();

        return DB::transaction(function () use ($input): User {
            $settings = SchoolSetting::query()->lockForUpdate()->findOrFail(1);
            abort_unless($settings->registration_enabled, 403);

            $user = User::create([
                'name' => $input['name'],
                'email' => $input['email'],
                'password' => $input['password'],
            ]);

            StudentApplication::create([
                'user_id' => $user->id,
                'requested_program_id' => $input['requested_program_id'],
                'entry_type' => $input['entry_type'],
                'requested_year_level' => $input['requested_year_level'],
                'contact_number' => $input['contact_number'] ?? null,
                'applicant_note' => $input['applicant_note'] ?? null,
            ]);

            return $user;
        });
    }
}
