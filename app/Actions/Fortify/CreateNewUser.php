<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    private const EMAIL_TAKEN = 'このメールアドレスはすでに登録されています';

    /**
     * Validate and create a newly registered user.
     *
     * 入力から受けるのは、表示名・メールアドレス・パスワード・パスワード（確認用）の4つだけ。
     *
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public function create(array $input): User
    {
        Validator::make($input, $this->rules(), $this->messages())->validate();

        try {
            return User::create([
                'name' => $input['name'],
                'email' => $input['email'],
                'password' => $input['password'],
            ]);
        } catch (UniqueConstraintViolationException) {
            // ほぼ同時に同じメールアドレスで登録され、検証をすり抜けた場合。500 にせず、検証と同じ文を出す。
            throw ValidationException::withMessages(['email' => self::EMAIL_TAKEN]);
        }
    }

    /**
     * 欄ごとに、最初に当たった違反だけを出す（bail）。
     *
     * @return array<string, array<int, mixed>>
     */
    private function rules(): array
    {
        return [
            'name' => ['bail', 'required', 'string', 'max:30'],
            // 通る最長は 254 文字。254 文字を超える宛先は、標準の email も email:filter も形式違反とする（RFC 5321）。
            // max を email より前に置くのは、255 文字以上の入力を、形式の違いではなく長さの違反として出すため。
            // 形式は PHP の filter_var で見る（email:filter）。標準の email（RFC）は、foo@bar のようなドットのない宛先も通す。
            'email' => ['bail', 'required', 'string', 'max:254', 'email:filter', Rule::unique(User::class)],
            'password' => ['bail', 'required', 'string', 'min:8'],
            // confirmed だとエラーがパスワード欄に付くので、確認欄の下に出せるよう same で比べる。
            'password_confirmation' => ['bail', 'required', 'string', 'same:password'],
        ];
    }

    /**
     * 文は screens.md「入力チェックとエラーメッセージ」の SC-02。
     * 文字列でない入力（配列など）は、入力されていないのと同じ文にする。
     *
     * @return array<string, string>
     */
    private function messages(): array
    {
        return [
            'name.required' => '表示名を入力してください',
            'name.string' => '表示名を入力してください',
            'name.max' => '表示名は30文字以内で入力してください',
            'email.required' => 'メールアドレスを入力してください',
            'email.string' => 'メールアドレスを入力してください',
            'email.max' => 'メールアドレスは254文字以内で入力してください',
            'email.email' => 'メールアドレスの形式で入力してください',
            'email.unique' => self::EMAIL_TAKEN,
            'password.required' => 'パスワードを入力してください',
            'password.string' => 'パスワードを入力してください',
            'password.min' => 'パスワードは8文字以上で入力してください',
            'password_confirmation.required' => 'パスワード（確認用）を入力してください',
            'password_confirmation.string' => 'パスワード（確認用）を入力してください',
            'password_confirmation.same' => 'パスワード（確認用）が一致しません',
        ];
    }
}
