<?php

namespace App\Http\Controllers;

use App\Models\Exercise;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ChallengeController extends Controller
{
    private function player()
    {
        $user = auth()->user();
        abort_unless(in_array($user->role, ['student', 'admin'], true), 403);

        return $user;
    }

    private function exercises()
    {
        return Exercise::where('status', 'published')->where('published_at', '<=', now())
            ->whereHas('chapter', fn ($q) => $q->where('status', 'published'))->has('questions');
    }

    public function index()
    {
        $this->player();

        return view('challenges', ['exercises' => $this->exercises()->with('chapter')->orderBy('title_fr')->get()]);
    }

    public function history()
    {
        $user = $this->player();
        $id = $user->id;
        $history = DB::table('challenges')
            ->where('game->phase', 'finished')
            ->whereNotNull("game->players->{$id}->score")
            ->when($user->role === 'admin', fn ($query) => $query->where('host_id', $id))
            ->orderByDesc('updated_at')->orderByDesc('id')
            ->simplePaginate(10)
            ->through(function ($room) use ($id) {
                $game = json_decode($room->game, true, 512, JSON_THROW_ON_ERROR);
                $players = collect($game['players']);
                $score = $players[$id]['score'];

                return [
                    'code' => $room->code,
                    'title' => $game['title'],
                    'date' => \Carbon\Carbon::createFromTimestampMs($game['until'], 'Africa/Casablanca')->format('d/m/Y · H:i'),
                    'score' => $score,
                    'rank' => 1 + $players->where('score', '>', $score)->count(),
                    'count' => $players->count(),
                    'correct' => collect($game['answers'])->filter(fn ($answers) => ($answers[$id]['points'] ?? 0) > 0)->count(),
                    'total' => count($game['questions']),
                ];
            });

        return view('challenges', compact('history'));
    }

    public function create(Request $request)
    {
        $user = $this->player();
        $request->validate(['exercise' => 'required|integer', 'seconds' => 'required|integer|in:15,30,45,60', 'limit' => 'required|integer|between:2,10']);
        $exercise = $this->exercises()->with('questions.options')->findOrFail($request->exercise);
        // Freeze the exercise so edits cannot change a match mid-round.
        $questions = $exercise->questions->map(function ($q) {
            $correct = $q->options->where('is_correct', true);
            if ($correct->count() !== 1 || $q->options->count() < 2) {
                throw ValidationException::withMessages(['exercise' => 'Choisissez un QCM avec une seule bonne réponse par question.']);
            }

            return [
                'text' => $q->question_fr ?: $q->question_ar,
                'image' => $q->image_path ? asset('storage/'.$q->image_path) : null,
                'options' => $q->options->mapWithKeys(fn ($o) => [$o->id => $o->answer_fr ?: $o->answer_ar]),
                'correct' => $correct->first()->id,
                'explanation' => $q->explanation_fr ?: $q->explanation_ar,
            ];
        });
        do {
            $code = random_int(100000, 999999);
        } while (DB::table('challenges')->where('code', $code)->exists());
        $game = [
            'title' => $exercise->title_fr ?: $exercise->title_ar,
            'seconds' => $request->integer('seconds'), 'limit' => $request->integer('limit'),
            'players' => [$user->id => ['name' => $user->name, 'score' => 0]],
            'questions' => $questions, 'round' => 0, 'phase' => 'waiting', 'until' => 0, 'answers' => [],
        ];
        DB::table('challenges')->insert(['host_id' => $user->id, 'exercise_id' => $exercise->id, 'code' => $code,
            'game' => json_encode($game, JSON_THROW_ON_ERROR), 'created_at' => now(), 'updated_at' => now()]);

        return to_route('challenge.room', $code);
    }

    public function room(string $code)
    {
        $user = $this->player();
        $room = DB::table('challenges')->where('code', $code)->firstOrFail();
        if (! isset(json_decode($room->game, true)['players'][$user->id])) {
            abort_unless($user->role === 'student', 403);

            return to_route('challenges', ['code' => $code]);
        }

        return view('challenges', ['code' => $code, 'exerciseId' => $room->exercise_id]);
    }

    public function join(Request $request)
    {
        $user = $this->player();
        abort_unless($user->role === 'student', 403);
        $request->validate(['code' => 'required|digits:6']);
        $this->update($request->code, function (&$game) use ($user) {
            if (isset($game['players'][$user->id])) {
                return;
            }
            if ($game['phase'] !== 'waiting' || count($game['players']) >= $game['limit']) {
                throw ValidationException::withMessages(['code' => 'Ce défi est complet ou déjà lancé.']);
            }
            $game['players'][$user->id] = ['name' => $user->name, 'score' => 0];
        });

        return to_route('challenge.room', $request->code);
    }

    private function update(string $code, callable $change)
    {
        return DB::transaction(function () use ($code, $change) {
            $room = DB::table('challenges')->where('code', $code)->lockForUpdate()->first();
            if (! $room) {
                throw ValidationException::withMessages(['code' => 'Code inconnu.']);
            }
            $game = json_decode($room->game, true, 512, JSON_THROW_ON_ERROR);
            $before = $game;
            $result = $change($game, $room->host_id);
            if ($before !== $game) {
                DB::table('challenges')->where('id', $room->id)->update([
                    'game' => json_encode($game, JSON_THROW_ON_ERROR), 'updated_at' => now(),
                ]);
            }

            return $result;
        }, 5);
    }

    private function advance(array &$g, int $now): void
    {
        while (in_array($g['phase'], ['question', 'review']) && $now >= $g['until']) {
            if ($g['phase'] === 'question') {
                $g['phase'] = 'review';
                $g['until'] += 7000;
            } elseif (count($g['questions']) === $g['round'] + 1) {
                $g['phase'] = 'finished';
            } else {
                $g['round']++;
                $g['phase'] = 'question';
                $g['until'] += $g['seconds'] * 1000;
            }
        }
    }

    public function sync(Request $request, string $code)
    {
        $user = $this->player();
        $request->validate(['action' => 'required|in:poll,start,answer', 'round' => 'required_if:action,answer|integer', 'option' => 'required_if:action,answer|integer']);

        return $this->update($code, function (&$g, $host) use ($user, $request) {
            $id = $user->id;
            abort_unless(isset($g['players'][$id]) && ($user->role === 'student' || $id == $host), 403);
            $now = now()->getTimestampMs();
            $this->advance($g, $now);
            if ($request->action === 'start') {
                abort_unless($host == $id, 403);
                abort_unless($g['phase'] === 'waiting' && count($g['players']) >= 2, 409);
                $g['phase'] = 'question';
                $g['until'] = $now + $g['seconds'] * 1000;
            }
            $i = $g['round'];
            $q = $g['questions'][$i];
            if ($request->action === 'answer') {
                abort_unless($g['phase'] === 'question' && $request->integer('round') === $i && ! isset($g['answers'][$i][$id]), 409);
                $option = $request->integer('option');
                abort_unless(isset($q['options'][$option]), 422);
                $points = $option === $q['correct'] ? 500 + (int) floor(($g['until'] - $now) / ($g['seconds'] * 2)) : 0;
                $g['answers'][$i][$id] = compact('option', 'points');
                $g['players'][$id]['score'] += $points;
                if (count($g['answers'][$i]) === count($g['players'])) {
                    $g['until'] = $now;
                    $this->advance($g, $now);
                }
            }
            $state = [
                'title' => $g['title'], 'host' => $id == $host, 'phase' => $g['phase'], 'limit' => $g['limit'],
                'round' => $i, 'total' => count($g['questions']), 'seconds' => $g['seconds'],
                'left' => max(0, $g['until'] - $now), 'count' => count($g['players']),
                'answered' => count($g['answers'][$i] ?? []), 'choice' => $g['answers'][$i][$id]['option'] ?? null,
            ];
            if ($g['phase'] === 'waiting') {
                $state['players'] = array_values($g['players']);
            } elseif ($g['phase'] === 'question') {
                $state['question'] = array_intersect_key($q, array_flip(['text', 'options', 'image']));
            } else {
                $state['players'] = collect($g['players'])->sortByDesc('score')->values();
                $state['reviews'] = [];
                foreach ($g['questions'] as $n => $question) {
                    if ($g['phase'] === 'finished' || $n === $i) {
                        $state['reviews'][] = $question + ['mine' => $g['answers'][$n][$id] ?? null];
                    }
                }
            }

            return $state;
        });
    }
}
