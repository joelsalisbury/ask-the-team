<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PromptSession extends Model
{
    protected $table = 'prompt_sessions';

    protected $fillable = [
        'prompt',
        'mode',
        'model',
        'status',
        'output',
        'repo_path',
        'tmux_session',
        'run_user',
        'current_model',
        'current_mode',
        'cli_state',
        'ttyd_port',
        'is_favorited',
    ];
}
