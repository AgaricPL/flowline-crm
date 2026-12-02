<?php

use App\Models\Process;
use App\Models\User;
use App\Processes\ProcessImporter;
use Illuminate\Http\UploadedFile;

beforeEach(fn () => $this->actingAs(User::factory()->create()));

it('uploads a valid file and returns the editor URL', function () {
    $file = UploadedFile::fake()->createWithContent('offer.yaml', file_get_contents(base_path('docs/examples/offer-follow-up.yaml')));

    $this->postJson(route('processes.store'), ['file' => $file])
        ->assertCreated()
        ->assertJsonPath('redirect', route('processes.edit', Process::first()));
});

it('rejects an invalid file with line-numbered errors and stores nothing', function () {
    $file = UploadedFile::fake()->createWithContent('bad.yaml', file_get_contents(base_path('docs/examples/unknown-next.yaml')));

    $this->postJson(route('processes.store'), ['file' => $file])
        ->assertUnprocessable()
        ->assertJsonFragment(['message' => "Step 'first' points to unknown step 'call_back'.", 'line' => 8]);

    expect(Process::count())->toBe(0);
});

it('rejects other file types, large files and non UTF-8 content', function (string $name, string $content, string $message) {
    $this->postJson(route('processes.store'), ['file' => UploadedFile::fake()->createWithContent($name, $content)])
        ->assertUnprocessable()
        ->assertJsonPath('message', $message);
})->with([
    'txt' => ['notes.txt', 'version: 1', 'The file field must have one of the following extensions: yaml, yml, json.'],
    'binary' => ['x.yaml', "\xFF\xFE\x00b", 'The file must be UTF-8 text.'],
    'large' => ['big.yaml', str_repeat('a', 513 * 1024), 'The file field must not be greater than 512 kilobytes.'],
]);

it('saves an edit through the API and returns errors with lines', function () {
    $p = app(ProcessImporter::class)->import(file_get_contents(base_path('docs/examples/offer-follow-up.yaml')), 'o.yaml');
    $broken = str_replace('next: wait_reply', 'next: nowhere', $p->workingRevision->content);

    $this->putJson(route('processes.working-copy', $p), ['base_revision_id' => $p->working_revision_id, 'content' => $broken])
        ->assertOk()
        ->assertJsonPath('is_valid', false)
        ->assertJsonFragment(['message' => "Step 'offer_sent' points to unknown step 'nowhere'."]);
});

it('answers 409 for a stale revision', function () {
    $p = app(ProcessImporter::class)->import(file_get_contents(base_path('docs/examples/offer-follow-up.yaml')), 'o.yaml');
    $base = $p->working_revision_id;

    $this->putJson(route('processes.working-copy', $p), ['base_revision_id' => $base, 'content' => "version: 1\nname: one\n"])
        ->assertOk();

    $this->putJson(route('processes.working-copy', $p), ['base_revision_id' => $base, 'content' => "version: 1\nname: two\n"])
        ->assertStatus(409)
        ->assertJsonPath('message', 'This process was changed in another tab. Reload the page.');
});

it('answers 422 when there is nothing to undo', function () {
    $p = app(ProcessImporter::class)->import(file_get_contents(base_path('docs/examples/offer-follow-up.yaml')), 'o.yaml');

    $this->postJson(route('processes.undo', $p), ['base_revision_id' => $p->working_revision_id])
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Nothing to undo.');
});

it('exports YAML and JSON, and refuses while invalid', function () {
    $p = app(ProcessImporter::class)->import(file_get_contents(base_path('docs/examples/offer-follow-up.yaml')), 'o.yaml');

    $response = $this->get(route('processes.export', ['process' => $p, 'format' => 'json']));

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('application/json')
        ->and($response->headers->get('content-disposition'))->toContain('offer-follow-up.json')
        ->and(json_decode($response->getContent(), true)['name'])->toBe('Offer follow-up');

    $broken = str_replace('next: wait_reply', 'next: nowhere', $p->workingRevision->content);
    $this->putJson(route('processes.working-copy', $p), [
        'base_revision_id' => $p->working_revision_id,
        'content' => $broken,
    ])->assertOk();

    $this->getJson(route('processes.export', ['process' => $p, 'format' => 'yaml']))
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Fix the errors before exporting.');
});

it('saves and clears card positions', function () {
    $p = app(ProcessImporter::class)->import(file_get_contents(base_path('docs/examples/offer-follow-up.yaml')), 'o.yaml');

    $this->putJson(route('processes.layout', $p), [
        'positions' => ['offer_sent' => ['x' => 12, 'y' => 40]],
    ])->assertNoContent();

    expect($p->fresh()->layout['offer_sent']['x'])->toEqual(12);

    $this->putJson(route('processes.layout', $p), ['positions' => null])->assertNoContent();

    expect($p->fresh()->layout)->toBeNull();
});

it('redirects guests from the process list and rejects guest API calls', function () {
    auth()->logout();

    $this->get(route('processes.index'))->assertRedirect('/admin/login');
    $this->putJson(route('processes.working-copy', 1), [])->assertUnauthorized();
});

it('renders the diagrams page without Filament assets', function () {
    $this->get(route('processes.index'))
        ->assertOk()
        ->assertSee('FlowLine')
        ->assertSee('<h1>Diagrams</h1>', false)
        ->assertSee('New diagram')
        ->assertDontSee('Processes')
        ->assertDontSee('New process')
        ->assertDontSee('filament', false)
        ->assertDontSee('livewire', false);
});

it('creates a blank process and exports it as YAML', function () {
    $this->post(route('processes.blank'))
        ->assertRedirect();

    $process = Process::query()->sole();

    expect($process->name)->toBe('New diagram')
        ->and($process->original_format->value)->toBe('yaml')
        ->and($process->currentVersion->source)->toBe('created')
        ->and($process->currentVersion->original_filename)->toBeNull()
        ->and($process->workingRevision->origin)->toBe('create')
        ->and($process->workingRevision->is_valid)->toBeTrue();

    $this->get(route('processes.export', ['process' => $process, 'format' => 'yaml']))
        ->assertOk()
        ->assertHeader('content-disposition', 'attachment; filename="new-diagram.yaml"')
        ->assertSee('New diagram', false)
        ->assertSee('type: end', false);
});

it('rejects an upload without a file', function () {
    $this->postJson(route('processes.store'), [])
        ->assertUnprocessable()
        ->assertJsonCount(1, 'errors.file')
        ->assertJsonPath('errors.file.0', 'The file field is required.');

    expect(Process::query()->count())->toBe(0);
});
