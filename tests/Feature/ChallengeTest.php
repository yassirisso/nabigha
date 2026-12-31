<?php

namespace Tests\Feature;

use App\Models\Exercise;
use App\Models\User;
use Database\Seeders\CurriculumSeeder;
use Database\Seeders\GradeSeeder;
use Database\Seeders\SemesterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ChallengeTest extends TestCase
{
    use RefreshDatabase;

    public function test_live_game(): void
    {
        $this->freezeTime();
        $this->seed([GradeSeeder::class, CurriculumSeeder::class, SemesterSeeder::class]);
        $host = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'student']);
        $other = User::factory()->create(['role' => 'student']);
        $chapter = DB::table('chapters')->insertGetId(['name_fr' => 'Calcul', 'name_ar' => 'حساب', 'slug' => 'calcul', 'status' => 'published', 'semester_id' => 1, 'curriculum_subject_id' => 1]);
        $exercise = Exercise::create(['chapter_id' => $chapter, 'author_id' => $host->id, 'title_fr' => 'Test', 'slug' => 'test', 'status' => 'published', 'published_at' => now()]);
        foreach ([1, 2] as $n) {
            $q = $exercise->questions()->create(['question_fr' => '1+1', 'position' => $n]);
            $yes[$n] = $q->options()->create(['answer_fr' => '2', 'is_correct' => true])->id;
            $no[$n] = $q->options()->create(['answer_fr' => '3', 'is_correct' => false])->id;
        }
        $settings = ['exercise' => $exercise->id, 'seconds' => 15, 'limit' => 2];
        $this->get('/defis')->assertRedirect('/login');
        $this->actingAs(User::factory()->create(['role' => 'parent']))->post('/defis', $settings)->assertForbidden();
        $this->actingAs($host)->get('/defis')->assertOk();
        $this->post('/defis', $settings)->assertRedirect();
        $code = DB::table('challenges')->value('code');
        $url = "/defis/$code";
        $this->get($url)->assertOk();
        $this->postJson($url, ['action' => 'start'])->assertStatus(409);
        $this->actingAs($student)->post('/defis/rejoindre', compact('code'))->assertRedirect($url);
        $this->postJson($url, ['action' => 'start'])->assertForbidden();
        $this->actingAs($other)->postJson($url, ['action' => 'poll'])->assertForbidden();
        $this->postJson('/defis/rejoindre', compact('code'))->assertUnprocessable();
        $this->actingAs($host)->postJson($url, ['action' => 'start'])->assertJsonPath('phase', 'question')->assertJsonMissingPath('question.correct');
        $answer = ['action' => 'answer', 'round' => 0, 'option' => $yes[1]];
        $this->postJson($url, $answer)->assertJsonMissingPath('players');
        $this->postJson($url, $answer)->assertStatus(409);
        $this->actingAs($student)->postJson($url, ['option' => $no[1]] + $answer)->assertJsonPath('phase', 'review')->assertJsonPath('players.0.score', 1000);
        $this->travel(7)->seconds();
        $this->postJson($url, ['action' => 'poll'])->assertJsonPath('round', 1);
        $this->postJson($url, $answer)->assertStatus(409);
        $this->get('/defis/historique')->assertOk()->assertSee('Aucun défi terminé');
        $this->travel(15)->seconds();
        $this->postJson($url, ['action' => 'answer', 'round' => 1, 'option' => $yes[2]])->assertStatus(409);
        $this->travel(7)->seconds();
        $this->postJson($url, ['action' => 'poll'])->assertJsonPath('phase', 'finished')->assertJsonPath('players.1.score', 0)->assertJsonCount(2, 'reviews');
        $this->get('/defis/historique')->assertOk()->assertSee('Rang 2 sur 2')->assertSee('0 points')->assertSee($url);
        $this->actingAs($host)->get('/defis/historique')->assertOk()->assertSee('1000 points')->assertSee('Bonnes réponses · 1 / 2');
        $this->actingAs($other)->get('/defis/historique')->assertOk()->assertSee('Aucun défi terminé')->assertDontSee($url);
        $this->actingAs($student)->post('/defis', $settings)->assertRedirect();
        $this->assertDatabaseHas('challenges',['host_id' => $student->id]);
    }
}
