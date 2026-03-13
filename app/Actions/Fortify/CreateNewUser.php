<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\Invite;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
            'invite_token' => ['required', 'string'],
        ])->validate();

        $invite = Invite::where('token', $input['invite_token'])->first();

        if (! $invite || ! $invite->isValid()) {
            throw ValidationException::withMessages([
                'invite_token' => ['This invitation is invalid or has expired.'],
            ]);
        }

        $user = User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => $input['password'],
        ]);

        $invite->update(['accepted_at' => now()]);

        if ($invite->role_id) {
            $role = \Spatie\Permission\Models\Role::find($invite->role_id);
            if ($role) {
                $user->assignRole($role);
            }
        }

        return $user;
    }
}
