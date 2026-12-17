<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'address', 'joined_month', 'position', 'daily_salary', 'half_day_salary', 'overtime_pay'])]
class Employee extends Model
{
    protected function casts(): array
    {
        return [
            'joined_month' => 'immutable_date',
            'daily_salary' => 'integer',
            'half_day_salary' => 'integer',
            'overtime_pay' => 'integer',
        ];
    }
}
