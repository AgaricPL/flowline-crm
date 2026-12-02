<?php

use App\Models\Process;
use App\Processes\CheckResult;
use App\Processes\NothingToUndoException;
use App\Processes\ProcessImporter;
use App\Processes\ProcessParser;
use App\Processes\ProcessFormat;
use App\Processes\StaleRevisionException;
use App\Processes\WorkingCopy;
use LogicException;

function importExample(string $file = 'offer-follow-up.yaml'): Process
{
    $imported = app(ProcessImporter::class)->import(file_get_contents(base_path("docs/examples/{$file}")), $file);

    expect($imported)->toBeInstanceOf(Process::class);

    return $imported;
}

it('stores the original as version 1 and revision 1', function () {
    $p = importExample();

    expect($p->name)->toBe('Offer follow-up')
        ->and($p->versions)->toHaveCount(1)
        ->and($p->currentVersion->source)->toBe('upload')
        ->and($p->workingRevision->seq)->toBe(1)
        ->and($p->workingRevision->content)->toBe($p->currentVersion->content);
});

it('stores nothing for an invalid file', function () {
    $r = app(ProcessImporter::class)->import(file_get_contents(base_path('docs/examples/unknown-next.yaml')), 'unknown-next.yaml');

    expect($r)->toBeInstanceOf(CheckResult::class)->and(Process::count())->toBe(0);
});

it('saves every edit, even an invalid one, and never touches the original', function () {
    $p = importExample();
    $wc = app(WorkingCopy::class);
    $original = $p->currentVersion->content;
    $s = $wc->edit($p, "version: 1\nname: x\n", $p->working_revision_id);

    expect($s->toArray()['is_valid'])->toBeFalse()->and($s->toArray()['revision']['seq'])->toBe(2)
        ->and($p->fresh()->currentVersion->content)->toBe($original);
});

it('undoes and redoes across stored revisions', function () {
    $p = importExample();
    $wc = app(WorkingCopy::class);
    $s2 = $wc->edit($p, 'a', $p->working_revision_id)->toArray();
    $s3 = $wc->edit($p->fresh(), 'b', $s2['revision']['id'])->toArray();
    $u = $wc->undo($p->fresh(), $s3['revision']['id'])->toArray();

    expect($u['content'])->toBe('a')->and($u['can_redo'])->toBeTrue();

    $r = $wc->redo($p->fresh(), $u['revision']['id'])->toArray();

    expect($r['content'])->toBe('b')->and($r['can_redo'])->toBeFalse();
});

it('drops the redo tail when editing after an undo', function () {
    $p = importExample();
    $wc = app(WorkingCopy::class);
    $s2 = $wc->edit($p, 'a', $p->working_revision_id)->toArray();
    $s3 = $wc->edit($p->fresh(), 'b', $s2['revision']['id'])->toArray();
    $u = $wc->undo($p->fresh(), $s3['revision']['id'])->toArray();
    $c = $wc->edit($p->fresh(), 'c', $u['revision']['id'])->toArray();

    expect($c['revision']['seq'])->toBe(3)
        ->and($p->fresh()->revisions()->orderBy('seq')->pluck('content', 'seq')->all())
        ->toBe([
            1 => $p->fresh()->currentVersion->content,
            2 => 'a',
            3 => 'c',
        ]);
});

it('rejects a write based on an old revision', function () {
    $p = importExample();
    $wc = app(WorkingCopy::class);
    $base = $p->working_revision_id;
    $wc->edit($p, 'first tab', $base);

    expect(fn () => $wc->edit($p->fresh(), 'second tab', $base))->toThrow(StaleRevisionException::class);
});

it('resets to the original as an undoable step', function () {
    $p = importExample();
    $wc = app(WorkingCopy::class);
    $original = $p->currentVersion->content;
    $edited = $wc->edit($p, 'changed', $p->working_revision_id);
    $reset = $wc->reset($p->fresh(), $edited->toArray()['revision']['id']);

    expect($reset->toArray()['content'])->toBe($original)
        ->and($p->fresh()->workingRevision->origin)->toBe('reset');

    $undo = $wc->undo($p->fresh(), $reset->toArray()['revision']['id']);

    expect($undo->toArray()['content'])->toBe('changed');
});

it('serialises a diagram edit in the original format', function () {
    $p = importExample('offer-follow-up.json');
    $document = (new ProcessParser)->parse($p->workingRevision->content, ProcessFormat::Json)->data;
    $document['steps']['offer_sent']['title'] = 'Nowy tytuł';

    $content = app(WorkingCopy::class)->editDocument($p, $document, $p->working_revision_id)->toArray()['content'];

    expect($content)->toContain('Nowy tytuł')->toContain('{')
        ->and($p->fresh()->workingRevision->origin)->toBe('diagram');
});

it('keeps only the latest 500 revisions', function () {
    $p = importExample();
    $wc = app(WorkingCopy::class);

    for ($index = 0; $index < 505; $index++) {
        $wc->edit($p->fresh(), 'edit '.$index, $p->fresh()->working_revision_id);
    }

    $fresh = $p->fresh();

    expect($fresh->revisions()->count())->toBe(500)
        ->and($fresh->revisions()->min('seq'))->toBe(7)
        ->and($wc->state($fresh)->toArray()['can_undo'])->toBeTrue();
});

it('refuses to change a stored version', function () {
    $v = importExample()->currentVersion;

    expect(fn () => $v->update(['content' => 'x']))->toThrow(LogicException::class);
});

it('does not store a revision when the text did not change', function () {
    $p = importExample();
    $state = app(WorkingCopy::class)->edit($p, $p->workingRevision->content, $p->working_revision_id);

    expect($state->toArray()['revision']['seq'])->toBe(1)
        ->and($p->fresh()->revisions)->toHaveCount(1);
});
