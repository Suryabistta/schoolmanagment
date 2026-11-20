<?php

namespace App\Http\Requests\Admin\School;

use App\Http\Requests\Admin\Concerns\SchoolRules;
use Illuminate\Foundation\Http\FormRequest;

class EnrollmentRequest extends FormRequest
{
    use EnrollmentRules, SchoolRules;

    public function rules(): array
    {
        return $this->enrollmentRules(true, $this->route('student')?->id);
    }
}
