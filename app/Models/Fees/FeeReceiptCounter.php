<?php

namespace App\Models\Fees;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class FeeReceiptCounter extends Model
{
    use BelongsToSchool;

    protected $fillable = ['fiscal_year', 'last_number'];

    protected function casts(): array
    {
        return ['last_number' => 'integer'];
    }
}
