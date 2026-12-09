<?php

namespace App\Models;

use App\Enums\QmsRole;
use Illuminate\Database\Eloquent\Model;

/**
 * One QMS role held by one user. There's no company_id or CompanyScope here: the row belongs
 * to its user, and the user's company is already on users.company_id.
 */
class UserQmsRole extends Model
{
    protected $fillable = ['user_id', 'role'];

    protected function casts(): array
    {
        return [
            'role' => QmsRole::class,
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
