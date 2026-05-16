<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Laravel\Jetstream\Jetstream;
use Laravel\Jetstream\TeamInvitation as JetstreamTeamInvitation;

class TeamInvitation extends JetstreamTeamInvitation
{
    /**
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'email',
        'role',
    ];


    public function team(): BelongsTo
    {
        return $this->belongsTo(Jetstream::teamModel());
    }
}
