<?php

namespace App\Actions\Fortify;

use App\Http\Requests\RegisterRequest;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    /**
     * 入力値を検証し、新規ユーザーを登録する。
     *
     * @param array<string, string> $input 登録フォームの入力値
     * @return User 登録されたユーザー
     * @throws ValidationException バリデーションに失敗した場合
     */
    public function create(array $input): User
    {
        $request = new RegisterRequest();

        Validator::make(
            $input,
            $request->rules(),
            $request->messages()
        )->validate();

        return User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => Hash::make($input['password']),
        ]);
    }
}
