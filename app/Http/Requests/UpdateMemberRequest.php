<?php

namespace App\Http\Requests;

use App\Enums\ClimbingExperience;
use App\Enums\ClimbingLevel;
use App\Enums\ContactType;
use App\Enums\Gender;
use App\Enums\MemberCategory;
use App\Enums\PlanType;
use App\Enums\ResidenceArea;
use App\Rules\PlanMatchesRegistrationFee;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMemberRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * 自動で5桁に変換
     */
    protected function prepareForValidation(): void
    {
        $code = $this->input('member_code');

        if ($this->filled('member_code') && ctype_digit($code)) {
            $this->merge([
                'member_code' => str_pad($code, 5, '0', STR_PAD_LEFT),
            ]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // 必須項目（会員番号 ＋ お店の会員登録 Forms の必須項目）
            'member_code' => ['required', 'regex:/^\d{5}$/', Rule::unique('members', 'member_code')->ignore($this->route('member'))],
            'last_name' => ['required', 'string', 'max:50'],
            'first_name' => ['required', 'string', 'max:50'],
            'last_name_kana' => ['required', 'string', 'max:25', 'regex:/\A[ァ-ヶー・]+\z/u'],
            'first_name_kana' => ['required', 'string', 'max:25', 'regex:/\A[ァ-ヶー・]+\z/u'],
            'phone' => ['required', 'string', 'max:20'],
            'residence_area' => ['required', Rule::enum(ResidenceArea::class)],
            'climbing_experience' => ['required', Rule::enum(ClimbingExperience::class)],

            // 料金は会員区分で決まるので、プランを選ぶときだけ会員区分を必須にする
            'category' => ['nullable', 'required_with:plan_type', Rule::enum(MemberCategory::class)],

            // 任意項目
            'birth_date' => ['nullable', 'date', 'before:today'],
            'gender' => ['nullable', Rule::enum(Gender::class)],

            // SNS アカウント名も入れられるよう 'email' 形式チェックは外し、文字列としてだけ検証する
            // ほかの会員と同じにすると DB の重複エラー（500）になるので、ここで止める（自分自身は除く）
            'email' => ['nullable', 'string', 'max:255', Rule::unique('members', 'email')->ignore($this->route('member'))],
            'contact_type' => ['nullable', Rule::enum(ContactType::class), 'required_with:email'],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'address' => ['nullable', 'string', 'max:255'],
            'occupation' => ['nullable', 'string', 'max:100'],
            'climbing_level' => ['nullable', Rule::enum(ClimbingLevel::class)],
            'injury_notes' => ['nullable', 'string', 'max:1000'],

            // 会員（登録料支払い済み）か、ビジターか。選べるプランが変わるので、プランを選ぶときは必須
            'registration_fee_paid' => ['nullable', 'required_with:plan_type', 'boolean'],
            'plan_type' => ['nullable', Rule::enum(PlanType::class), new PlanMatchesRegistrationFee],
            // 料金を手で決めるとき（空欄なら料金表どおり。月パスは継続割も自動）
            'plan_price' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            // プランを変えるとき、今のプランが入力ミスなら売上から外す
            'void_current_plan' => ['nullable', 'boolean'],

            // 今の期間パスの開始日・終了日（スタッフが直せる）
            'plan_start_date' => ['nullable', 'date', 'required_with:plan_end_date'],
            'plan_end_date' => ['nullable', 'date', 'required_with:plan_start_date', 'after_or_equal:plan_start_date'],

            // 注意フラグ
            'caution_flag' => ['nullable', 'boolean'],
            'caution_notes' => ['nullable', 'string', 'max:1000'],

            // 年齢区分（必須：18歳未満なら 1、18歳以上なら 0）・保護者情報
            'is_minor' => ['required', 'boolean'],
            'guardian_name' => ['nullable', 'string', 'max:100'],
            'guardian_phone' => ['nullable', 'string', 'max:20'],

            // 緊急連絡先
            'emergency_name' => ['nullable', 'string', 'max:100'],
            'emergency_relation' => ['nullable', 'string', 'max:50'],
            'emergency_phone' => ['nullable', 'string', 'max:20'],
        ];
    }

    /**
     * エラーメッセージの日本語化
     */
    public function attributes(): array
    {
        return [
            'member_code' => '会員番号',
            'last_name' => '姓',
            'first_name' => '名',
            'last_name_kana' => '姓（カナ）',
            'first_name_kana' => '名（カナ）',
            'gender' => '性別',
            'birth_date' => '生年月日',
            'category' => '会員区分',
            'phone' => '電話番号',
            'email' => 'メールアドレス',
            'contact_type' => 'SNSの種類',
            'postal_code' => '郵便番号',
            'address' => '住所',
            'residence_area' => 'お住まい',
            'climbing_level' => 'クライミングレベル',
            'climbing_experience' => 'クライミング経験',
            'is_minor' => '年齢区分',
            'occupation' => '職業',
            'injury_notes' => '負傷・注意事項',
            'caution_notes' => '注意メモ',
            'guardian_name' => '保護者氏名',
            'guardian_phone' => '保護者電話番号',
            'emergency_name' => '緊急連絡先氏名',
            'emergency_relation' => '緊急連絡先続柄',
            'emergency_phone' => '緊急連絡先電話番号',
            'registration_fee_paid' => '会員／ビジター',
            'plan_type' => '利用プラン',
            'plan_price' => '料金',
            'void_current_plan' => '今のプランの取り消し',
            'plan_start_date' => 'パスの開始日',
            'plan_end_date' => 'パスの終了日',
        ];
    }

    /**
     * 入力時のメッセージの日本語化
     */
    public function messages(): array
    {
        return [
            'member_code.regex' => '会員番号は5桁以内の半角数字で入力してください。',
            'category.required_with' => '利用タイプを選ぶ場合は、料金を決めるために会員区分も選んでください。',
            'registration_fee_paid.required_with' => '利用タイプを選ぶ場合は、「会員（登録料支払い済み）」か「ビジター」かも選んでください。',
            'plan_end_date.after_or_equal' => 'パスの終了日は、開始日と同じ日かそれより後にしてください。',
        ];
    }
}
