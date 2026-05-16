<?php

namespace App\Actions\Fortify;

use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;
use Laravel\Jetstream\Jetstream;
use App\Rules\ValidateNameLetters;
use Illuminate\Validation\Rules\Password;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * Create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
    'name' => [
        'required',
        'string',
        'min:3',
        'max:255',
        new ValidateNameLetters,
    ],
    'email' => [
    'required',
    'string',
    'max:255',
    new \App\Rules\ValidateEmailDomain,
    'unique:users',
],
    'password' => [
        'required',
        'string',
        Password::min(8)
            ->letters()
            ->mixedCase()
            ->numbers(),
        'confirmed',
    ],
    'terms' => Jetstream::hasTermsAndPrivacyPolicyFeature() ? ['accepted', 'required'] : '',
], [
    'name.required' => 'يجب إدخال الاسم.',
    'name.min' => 'الاسم يجب أن لا يقل عن 3 أحرف.',
    'name.max' => 'الاسم يجب أن لا يتجاوز 255 حرفاً.',
    'email.required' => 'يجب إدخال البريد الإلكتروني.',
    'email.unique' => 'البريد الإلكتروني مستخدم مسبقاً.',
    'password.required' => 'يجب إدخال كلمة المرور.',
    'password.min' => 'كلمة المرور يجب أن لا تقل عن 8 خانات.',
    'password.letters' => 'كلمة المرور يجب أن تحتوي على حرف واحد على الأقل.',
    'password.mixed' => 'كلمة المرور يجب أن تحتوي على حرف كبير وحرف صغير على الأقل.',
    'password.numbers' => 'كلمة المرور يجب أن تحتوي على رقم واحد على الأقل.',
    'password.confirmed' => 'تأكيد كلمة المرور غير متطابق.',
])->validate();

        return DB::transaction(function () use ($input) {
            return tap(User::create([
                'name' => $input['name'],
                'email' => $input['email'],
                'password' => Hash::make($input['password']),
            ]), function (User $user) {
                $this->createTeam($user);
            });
        });
    }

    /**
     * Create a personal team for the user.
     */
    protected function createTeam(User $user): void
    {
        $user->ownedTeams()->save(Team::forceCreate([
            'user_id' => $user->id,
            'name' => explode(' ', $user->name, 2)[0]."'s Team",
            'personal_team' => true,
        ]));
    }
}
