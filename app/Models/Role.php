<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['key', 'name'])]
class Role extends Model
{
    public const ADMIN = 'admin';

    public const FINANCE = 'finance';

    public const HR = 'hr';

    public const OPERATIONS = 'operations';

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
