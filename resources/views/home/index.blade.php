@extends('layouts.app')

@section('title', 'Ask The Team')

@push('head')
<style>
    body { background: #010409; color: #e6edf3; }

    .section-heading {
        font-size: .75rem;
        font-weight: 600;
        letter-spacing: .05em;
        text-transform: uppercase;
        color: #6e7681;
        margin-bottom: .6rem;
    }

    .session-card, .folder-card {
        background: #0d1117;
        border: 1px solid #21262d !important;
        border-radius: 8px;
        padding: .85rem 1rem;
        display: flex;
        align-items: center;
        gap: .75rem;
        transition: border-color .15s;
    }
    .session-card:hover, .folder-card:hover { border-color: #388bfd !important; }

    .card-title {
        font-weight: 600;
        font-size: .9rem;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .card-sub {
        font-size: .7rem;
        color: #8b949e;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .status-pip {
        width: 8px; height: 8px;
        border-radius: 50%;
        flex-shrink: 0;
    }

    .age-label {
        font-size: .68rem;
        color: #6e7681;
        white-space: nowrap;
        flex-shrink: 0;
    }

    .btn-kill {
        background: transparent;
        border: 1px solid #6e3b3b;
        color: #f85149;
        border-radius: 5px;
        font-size: .78rem;
        width: 30px; height: 30px;
        display: flex; align-items: center; justify-content: center;
        cursor: pointer;
        flex-shrink: 0;
        padding: 0;
        transition: background .1s;
    }
    .btn-kill:hover { background: #3a1a1a; }

    .btn-open {
        background: #161b22;
        border: 1px solid #30363d;
        color: #c9d1d9;
        border-radius: 5px;
        font-size: .78rem;
        padding: .3rem .75rem;
        white-space: nowrap;
        flex-shrink: 0;
        text-decoration: none;
        transition: border-color .1s, color .1s;
    }
    .btn-open:hover { border-color: #388bfd; color: #79c0ff; }

    .btn-new-session {
        background: #0d2b11;
        border: 1px solid #3fb950;
        color: #56d364;
        border-radius: 5px;
        font-size: .78rem;
        padding: .3rem .75rem;
        white-space: nowrap;
        flex-shrink: 0;
        cursor: pointer;
        transition: background .1s;
    }
    .btn-new-session:hover { background: #12341a; }

    .btn-kill-all {
        background: transparent;
        border: 1px solid #6e3b3b;
        color: #f85149;
        border-radius: 5px;
        font-size: .72rem;
        padding: .25rem .65rem;
        cursor: pointer;
        transition: background .1s;
    }
    .btn-kill-all:hover { background: #3a1a1a; }

    .search-input {
        width: 100%;
        background: #0d1117;
        border: 1px solid #21262d;
        border-radius: 8px;
        padding: .6rem .85rem;
        color: #e6edf3;
        font-size: .9rem;
        margin-bottom: 1rem;
        transition: border-color .15s;
    }
    .search-input:focus {
        outline: none;
        border-color: #388bfd;
    }
    .search-input::placeholder {
        color: #6e7681;
    }

    .btn-favorite {
        background: transparent;
        border: none;
        color: #6e7681;
        font-size: 1.1rem;
        cursor: pointer;
        flex-shrink: 0;
        padding: 0;
        transition: color .15s;
        width: 24px;
        height: 24px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .btn-favorite:hover {
        color: #d29922;
    }
    .btn-favorite.active {
        color: #fbbf24;
    }

</style>
@endpush

@section('content')
<div class="row justify-content-center">
<div class="col-lg-7 col-xl-6">

    {{-- Flash --}}
    @if (session('success'))
        <div class="alert py-2 mb-4"
             style="background:#0d2b11;border:1px solid #3fb950;color:#56d364;border-radius:8px;">
            {{ session('success') }}
        </div>
    @endif

    {{-- ── Active sessions ─────────────────────────────────────── --}}
    @if ($sessions->isNotEmpty())
    <div class="mb-5">
        <div class="d-flex align-items-center justify-content-between mb-2">
            <span class="section-heading">
                Active Sessions
                <span style="background:#21262d;color:#8b949e;border-radius:10px;padding:.1em .55em;font-size:.65rem;margin-left:.3rem;">
                    {{ $sessions->count() }}
                </span>
            </span>
            <form method="POST" action="{{ route('sessions.destroy-all') }}"
                  onsubmit="return confirm('Kill ALL sessions and ttyd processes?')">
                @csrf
                @method('DELETE')
                <button class="btn-kill-all">Kill All</button>
            </form>
        </div>

        <div class="d-flex flex-column gap-2">
        @foreach ($sessions as $s)
        @php
            $dotColor = ['shell_ready'=>'#3fb950','running'=>'#d29922','completed'=>'#58a6ff','failed'=>'#f85149'][$s->status] ?? '#8b949e';
            $glowing  = $s->status === 'running';
        @endphp
        <div class="session-card">

            <span class="status-pip"
                  title="{{ $s->status }}"
                  style="background:{{ $dotColor }};
                         {{ $glowing ? 'box-shadow:0 0 0 2px #0d1117,0 0 5px '.$dotColor.';' : '' }}">
            </span>

            <div style="min-width:0; flex:1;">
                <div class="card-title">{{ basename($s->repo_path ?? '—') }}</div>
                <div class="card-sub">
                    {{ $s->repo_path }}
                    @if ($s->tmux_session) &nbsp;·&nbsp;{{ $s->tmux_session }} @endif
                    @if ($s->ttyd_port)    &nbsp;·&nbsp;:{{ $s->ttyd_port }}   @endif
                </div>
                @if ($s->current_mode || $s->current_model)
                <div class="mt-1 d-flex gap-1 flex-wrap">
                    @if ($s->current_mode)
                        <span style="background:#1a3a5c;color:#79c0ff;border-radius:3px;font-size:.6rem;font-weight:700;padding:.15em .5em;text-transform:uppercase;">
                            {{ $s->current_mode }}
                        </span>
                    @endif
                    @if ($s->current_model)
                        <span style="background:#21262d;color:#8b949e;border-radius:3px;font-size:.6rem;padding:.15em .5em;max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"
                              title="{{ $s->current_model }}">
                            {{ $s->current_model }}
                        </span>
                    @endif
                </div>
                @endif
            </div>

            <span class="age-label d-none d-sm-block"
                  title="{{ $s->created_at }}">{{ $s->created_at->diffForHumans() }}</span>

            <a href="{{ route('sessions.show', $s) }}" class="btn-open">Open</a>

            <form method="POST" action="{{ route('sessions.destroy', $s) }}"
                  onsubmit="return confirm('Kill this session?')">
                @csrf
                @method('DELETE')
                <button class="btn-kill" title="Kill tmux + ttyd and delete">✕</button>
            </form>

        </div>
        @endforeach
        </div>
    </div>
    @endif

    {{-- ── New session ─────────────────────────────────────────── --}}
    <div>
        <span class="section-heading d-block">New Session</span>

        @if (empty($folders))
            <div class="alert alert-warning">
                No folders found under configured paths. Check <code>config/team.php</code>.
            </div>
        @else
        <input type="text" class="search-input" id="searchInput" placeholder="Search projects...">
        <div class="d-flex flex-column gap-2" id="foldersList">
            @foreach ($folders as $folder)
            @php
                $existing = $sessions->where('repo_path', $folder)->sortByDesc('created_at')->first();
                $isFavorited = $existing && $existing->is_favorited;
                $sessionId = $existing?->id;
            @endphp
            <div class="folder-card" data-folder="{{ $folder }}" data-folder-name="{{ strtolower(basename($folder)) }}">
                <button class="btn-favorite @if($isFavorited) active @endif" 
                        data-session-id="{{ $sessionId }}"
                        @if(!$sessionId) disabled style="opacity:0.5;cursor:default;" @endif
                        title="Favorite this project">
                    ★
                </button>
                <div style="min-width:0; flex:1;">
                    <div class="card-title">{{ basename($folder) }}</div>
                    <div class="card-sub">{{ $folder }}</div>
                    @if ($existing)
                        <div class="mt-1" style="font-size:.65rem;color:#6e7681;">
                            session open · {{ $existing->created_at->diffForHumans() }}
                        </div>
                    @endif
                </div>
                <form method="POST" action="{{ route('sessions.store') }}">
                    @csrf
                    <input type="hidden" name="repo_path" value="{{ $folder }}">
                    <button class="btn-new-session">
                        {{ $existing ? '+ New' : 'Open' }}
                    </button>
                </form>
            </div>
            @endforeach
        </div>
        @endif
    </div>

</div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('searchInput');
    const foldersList = document.getElementById('foldersList');
    
    // Search functionality
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const query = this.value.toLowerCase();
            const folders = foldersList.querySelectorAll('.folder-card');
            
            folders.forEach(folder => {
                const folderName = folder.dataset.folderName || '';
                const folderPath = (folder.dataset.folder || '').toLowerCase();
                
                if (folderName.includes(query) || folderPath.includes(query)) {
                    folder.style.display = '';
                } else {
                    folder.style.display = 'none';
                }
            });
        });
    }
    
    // Favorite toggle functionality
    document.querySelectorAll('.btn-favorite[data-session-id]').forEach(btn => {
        btn.addEventListener('click', async function(e) {
            e.preventDefault();
            const sessionId = this.dataset.sessionId;
            
            try {
                const response = await fetch(`/sessions/${sessionId}/toggle-favorite`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Content-Type': 'application/json',
                    },
                });
                
                if (response.ok) {
                    const data = await response.json();
                    if (data.is_favorited) {
                        this.classList.add('active');
                    } else {
                        this.classList.remove('active');
                    }
                }
            } catch (error) {
                console.error('Error toggling favorite:', error);
            }
        });
    });
});
</script>
@endsection
