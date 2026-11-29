<?php

namespace App\Models;

use Database\Factories\HouseholdParentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * A Parent, identified by their Authentik username. `Parent` is a reserved
 * word in PHP, so the class carries the household prefix; the table, the
 * foreign keys (`parent_id`) and the interface still say "parent".
 */
#[Table('parents')]
#[Fillable(['username', 'name', 'email'])]
class HouseholdParent extends Authenticatable
{
    /** @use HasFactory<HouseholdParentFactory> */
    use HasFactory;

    /**
     * Parents never log in to the app, so there is no remember token to cycle.
     *
     * @var string
     */
    protected $rememberTokenName = '';
}
