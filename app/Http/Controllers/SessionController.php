<?php

namespace App\Http\Controllers;

use App\Models\PromptSession;
use App\Services\TranscriptParser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Process;

class SessionController extends Controller
{
    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    public static function discoverFolders(): array
    {
        $folders = [];
        foreach (config('team.allowed_paths', []) as $root) {
            if (!is_dir($root)) continue;
            foreach (glob($root . '/*', GLOB_ONLYDIR) as $dir) {
                $folders[] = $dir;
            }
        }
        sort($folders);
        return $folders;
    }

    private function assertPathAllowed(string $path): void
    {
        $real = realpath($path);
        if ($real === false || !is_dir($real)) {
            abort(403, 'Path not allowed.');
        }
        foreach (config('team.allowed_paths', []) as $root) {
            $realRoot = realpath($root);
            if ($realRoot !== false && str_starts_with($real, $realRoot . '/')) {
                return;
            }
        }
        abort(403, 'Path not allowed.');
    }

    private function tmuxSend(PromptSession $session, string $text): void
    {
        $runUser = $session->run_user ?? config('team.default_user');
        Process::run([
            'sudo', '-u', $runUser,
            'tmux', 'send-keys', '-t', $session->tmux_session, $text, 'C-m',
        ]);
    }

    private function tmuxKey(PromptSession $session, string $key): void
    {
        $runUser = $session->run_user ?? config('team.default_user');
        Process::run([
            'sudo', '-u', $runUser,
            'tmux', 'send-keys', '-t', $session->tmux_session, $key,
        ]);
    }

    private function pickFreePort(): int
    {
        for ($i = 0; $i < 30; $i++) {
            $port = random_int(17100, 17999);
            $sock = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.1);
            if (!$sock) {
                return $port;
            }
            fclose($sock);
        }
        throw new \RuntimeException('No free port available in range 17100-17999.');
    }

    private function launchTtyd(PromptSession $session): void
    {
        $runUser  = $session->run_user ?? config('team.default_user');
        $port     = $session->ttyd_port;
        $tmuxName = $session->tmux_session;

        shell_exec(sprintf(
            'nohup sudo -u %s ttyd -p %d tmux attach-session -t %s > /dev/null 2>&1 &',
            escapeshellarg($runUser),
            $port,
            escapeshellarg($tmuxName)
        ));
    }

    private function tmuxSessionAlive(PromptSession $session): bool
    {
        $runUser = $session->run_user ?? config('team.default_user');
        $result  = Process::run([
            'sudo', '-u', $runUser,
            'tmux', 'has-session', '-t', $session->tmux_session,
        ]);
        return $result->successful();
    }

    private function ttydAlive(PromptSession $session): bool
    {
        $sock = @fsockopen('127.0.0.1', $session->ttyd_port, $errno, $errstr, 0.5);
        if ($sock) {
            fclose($sock);
            return true;
        }
        return false;
    }

    private function killTtyd(int $port): void
    {
        shell_exec('fuser -k ' . (int) $port . '/tcp 2>/dev/null');
    }

    // -------------------------------------------------------------------------
    // Pages
    // -------------------------------------------------------------------------

    public function home()
    {
        $folders  = self::discoverFolders();
        $sessions = PromptSession::latest()->get();
        
        // Build a mapping of repo_path -> is_favorited from sessions
        $favoriteMap = $sessions->keyBy('repo_path')->map(fn ($s) => $s->is_favorited)->toArray();
        
        // Sort folders: favorites first, then alphabetically
        usort($folders, function ($a, $b) use ($favoriteMap) {
            $aFav = $favoriteMap[$a] ?? false;
            $bFav = $favoriteMap[$b] ?? false;
            if ($aFav !== $bFav) return $bFav <=> $aFav;
            return strcmp($a, $b);
        });
        
        return view('home.index', compact('folders', 'sessions'));
    }

    public function show(PromptSession $session)
    {
        $runUser = $session->run_user ?? config('team.default_user');

        // Heal a dead tmux session (e.g. after server reboot)
        if ($session->tmux_session && !$this->tmuxSessionAlive($session)) {
            Process::run(['sudo', '-u', $runUser, 'tmux', 'new-session', '-d', '-s', $session->tmux_session]);
            if ($session->repo_path) {
                Process::run(['sudo', '-u', $runUser, 'tmux', 'send-keys', '-t', $session->tmux_session,
                    'cd ' . escapeshellarg($session->repo_path), 'C-m']);
            }
        }

        // Heal a dead ttyd process
        if ($session->ttyd_port && !$this->ttydAlive($session)) {
            $this->killTtyd($session->ttyd_port); // clear any zombie
            $this->launchTtyd($session);
            usleep(800000);
        }

        $ttydUrl = 'http://' . request()->getHost() . ':' . $session->ttyd_port;
        return view('sessions.show', compact('session', 'ttydUrl'));
    }

    // -------------------------------------------------------------------------
    // Session lifecycle
    // -------------------------------------------------------------------------

    public function store(Request $request)
    {
        $validated = $request->validate(['repo_path' => 'required|string']);
        $this->assertPathAllowed($validated['repo_path']);

        $runUser  = config('team.default_user');
        $repoPath = $validated['repo_path'];
        $tmuxName = 'atm_' . uniqid();
        $port     = $this->pickFreePort();

        $session = PromptSession::create([
            'prompt'    => '',
            'mode'      => '',
            'model'     => '',
            'status'    => 'shell_ready',
            'repo_path' => $repoPath,
            'run_user'  => $runUser,
            'cli_state' => 'normal',
            'ttyd_port' => $port,
        ]);

        Process::run(['sudo', '-u', $runUser, 'tmux', 'new-session', '-d', '-s', $tmuxName]);
        Process::run(['sudo', '-u', $runUser, 'tmux', 'send-keys', '-t', $tmuxName,
            'cd ' . escapeshellarg($repoPath), 'C-m']);

        $session->update(['tmux_session' => $tmuxName]);

        $this->launchTtyd($session);

        // Brief delay so ttyd is ready before the iframe loads
        usleep(600000);

        return redirect()->route('sessions.show', $session);
    }

    public function restart(PromptSession $session)
    {
        $runUser  = $session->run_user ?? config('team.default_user');
        $repoPath = $session->repo_path;
        $oldName  = $session->tmux_session;
        $oldPort  = $session->ttyd_port;

        $newName = 'atm_' . uniqid();
        $newPort = $this->pickFreePort();

        if ($oldPort) $this->killTtyd($oldPort);
        if ($oldName) Process::run(['sudo', '-u', $runUser, 'tmux', 'kill-session', '-t', $oldName]);

        Process::run(['sudo', '-u', $runUser, 'tmux', 'new-session', '-d', '-s', $newName]);
        Process::run(['sudo', '-u', $runUser, 'tmux', 'send-keys', '-t', $newName,
            'cd ' . escapeshellarg($repoPath), 'C-m']);

        $session->update([
            'status'        => 'shell_ready',
            'cli_state'     => 'normal',
            'output'        => null,
            'current_model' => null,
            'current_mode'  => null,
            'tmux_session'  => $newName,
            'ttyd_port'     => $newPort,
        ]);

        $this->launchTtyd($session->refresh());

        usleep(600000);

        return redirect()->route('sessions.show', $session);
    }

    // -------------------------------------------------------------------------
    // Terminal actions — all return JSON, used by HTMX hx-swap="none" buttons
    // -------------------------------------------------------------------------

    public function startCopilot(PromptSession $session)
    {
        $this->tmuxSend($session, 'gh copilot');
        $session->update(['status' => 'running', 'cli_state' => 'normal']);
        return response()->json(['ok' => true]);
    }

    /**
     * Poll the live tmux pane command to determine whether gh copilot is still
     * running. Updates the session status and returns it as JSON so the client
     * can re-enable the Copilot button when the shell is idle again.
     */
    public function ping(PromptSession $session)
    {
        $runUser = $session->run_user ?? config('team.default_user');
        $result  = Process::run([
            'sudo', '-u', $runUser,
            'tmux', 'display-message', '-p', '-t', $session->tmux_session,
            '#{pane_current_command}',
        ]);

        $paneCmd = trim($result->output());
        // Shells mean copilot has exited; anything else (gh, node…) means running
        $shellCmds = ['bash', 'zsh', 'sh', 'fish', 'dash', 'ksh'];
        $isShell   = in_array(strtolower($paneCmd), $shellCmds, true) || $paneCmd === '';

        if ($isShell && $session->status === 'running') {
            $session->update(['status' => 'shell_ready']);
        }

        return response()->json([
            'status'   => $session->fresh()->status,
            'pane_cmd' => $paneCmd,
            'running'  => !$isShell,
        ]);
    }

    public function models(PromptSession $session)
    {
        $this->tmuxSend($session, '/model');
        $session->update(['cli_state' => 'model_picker']);
        return response()->json(['ok' => true]);
    }

    public function cycleMode(PromptSession $session)
    {
        $this->tmuxKey($session, 'BTab');
        $newMode = TranscriptParser::nextMode($session->current_mode);
        $session->update(['current_mode' => $newMode]);
        return response()->json(['ok' => true, 'mode' => $newMode]);
    }

    /** Send a named tmux key (Up, Down, Enter, Escape, Tab, BTab, etc.) */
    public function keypress(Request $request, PromptSession $session)
    {
        $request->validate(['key' => 'required|string|max:20']);
        $allowed = ['Up','Down','Left','Right','Enter','Escape','Tab','BTab',
                    'Space','BSpace','DC','IC','Home','End','PgUp','PgDn'];
        $key = $request->input('key');
        if (!in_array($key, $allowed, true)) {
            abort(422, 'Key not allowed.');
        }
        $this->tmuxKey($session, $key);
        return response()->json(['ok' => true]);
    }

    /** Send arbitrary text + Enter (for slash commands like /model, /help) */
    public function command(Request $request, PromptSession $session)
    {
        $request->validate(['input' => 'required|string|max:500']);
        $this->tmuxSend($session, $request->input('input'));
        return response()->json(['ok' => true]);
    }

    public function destroy(PromptSession $session)
    {
        $runUser = $session->run_user ?? config('team.default_user');
        if ($session->ttyd_port)    $this->killTtyd($session->ttyd_port);
        if ($session->tmux_session) {
            Process::run(['sudo', '-u', $runUser, 'tmux', 'kill-session', '-t', $session->tmux_session]);
        }
        $session->delete();
        return redirect()->route('home')->with('success', 'Session killed.');
    }

    public function destroyAll()
    {
        $runUser  = config('team.default_user');
        $sessions = PromptSession::all();
        foreach ($sessions as $s) {
            if ($s->ttyd_port)    $this->killTtyd($s->ttyd_port);
            if ($s->tmux_session) {
                Process::run(['sudo', '-u', $runUser, 'tmux', 'kill-session', '-t', $s->tmux_session]);
            }
            $s->delete();
        }
        return redirect()->route('home')->with('success', 'All sessions killed.');
    }

    public function toggleFavorite(PromptSession $session)
    {
        $session->update(['is_favorited' => !$session->is_favorited]);
        return response()->json([
            'ok' => true,
            'is_favorited' => $session->fresh()->is_favorited,
        ]);
    }
}
