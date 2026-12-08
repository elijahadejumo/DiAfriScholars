<?php

namespace Modules\Admin\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One admin action that changed something, e.g. "Published Jane Doe." */
class Activity extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'admin_activities';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public static function record(User $user, string $action, string $summary): self
    {
        return static::create([
            'user_id' => $user->id,
            'user_name' => $user->name,
            'action' => $action,
            'summary' => mb_substr($summary, 0, 500),
        ]);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
