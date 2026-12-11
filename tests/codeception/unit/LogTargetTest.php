<?php
// file generated with AI assistance: Claude Code - 2026-12-11 21:02:59 UTC

namespace tests\codeception\unit;

use bedezign\yii2\audit\LogTarget;
use bedezign\yii2\audit\models\AuditData;
use bedezign\yii2\audit\tests\UnitTester;
use yii\log\Logger;

/**
 * Log target that counts its exports instead of saving the panels
 */
class ExportCountingLogTarget extends LogTarget
{
    public $exports = 0;
    public $exportedMessages = [];

    public function export()
    {
        $this->exports++;
        $this->exportedMessages = $this->messages;
    }
}

/**
 * LogTargetTest
 */
class LogTargetTest extends AuditTestCase
{
    /**
     * @var UnitTester
     */
    protected $tester;

    protected function messages($from, $to)
    {
        $messages = [];
        for ($i = $from; $i <= $to; $i++) {
            $messages[] = ['message ' . $i, Logger::LEVEL_INFO, 'application', 1435385301 + $i, [], 0];
        }
        return $messages;
    }

    protected function target($config = [])
    {
        // No context message, so the exported messages are the collected ones
        return new ExportCountingLogTarget($this->module(), array_merge(['logVars' => []], $config));
    }

    public function testMessagesAreExportedAndRemovedAtTheEnd()
    {
        $target = $this->target();

        $target->collect($this->messages(1, 2), false);
        $this->assertSame(0, $target->exports);
        $this->assertCount(2, $target->messages);

        $target->collect($this->messages(3, 3), true);
        $this->assertSame(1, $target->exports);
        $this->assertCount(3, $target->exportedMessages);
        $this->assertSame([], $target->messages);
    }

    public function testPanelsAreExportedAtTheEndWithoutMessages()
    {
        $target = $this->target();

        $target->collect([], true);

        $this->assertSame(1, $target->exports);
    }

    public function testOnlyTheMostRecentMessagesAreKept()
    {
        $target = $this->target(['maxMessages' => 3]);

        $target->collect($this->messages(1, 2), false);
        $target->collect($this->messages(3, 5), false);

        $this->assertSame(0, $target->exports);
        $this->assertSame(['message 3', 'message 4', 'message 5'], array_column($target->messages, 0));

        $target->collect([], true);
        $this->assertSame(['message 3', 'message 4', 'message 5'], array_column($target->exportedMessages, 0));
    }

    public function testEveryMessageIsKeptWithoutLimit()
    {
        $target = $this->target(['maxMessages' => 0]);

        $target->collect($this->messages(1, 5), false);

        $this->assertCount(5, $target->messages);
    }

    public function testMessagesAreLimitedByDefault()
    {
        $target = $this->target();

        $target->collect($this->messages(1, $target->maxMessages + 10), false);

        $this->assertGreaterThan(0, $target->maxMessages);
        $this->assertCount($target->maxMessages, $target->messages);
    }

    public function testExportAtIntervalsExportsWhenTheIntervalIsReached()
    {
        $target = $this->target(['exportAtIntervals' => true, 'exportInterval' => 2]);

        $target->collect($this->messages(1, 1), false);
        $this->assertSame(0, $target->exports);

        $target->collect($this->messages(2, 2), false);
        $this->assertSame(1, $target->exports);
        $this->assertCount(2, $target->exportedMessages);
        $this->assertSame([], $target->messages);
    }

    public function testExportAtIntervalsExportsPanelsAtTheEndWithoutMessages()
    {
        $target = $this->target(['exportAtIntervals' => true]);

        $target->collect([], true);

        $this->assertSame(1, $target->exports);
    }

    public function testExportAtIntervalsWithoutIntervalKeepsOnlyTheMostRecentMessages()
    {
        $target = $this->target(['exportAtIntervals' => true, 'exportInterval' => 0, 'maxMessages' => 3]);

        $target->collect($this->messages(1, 5), false);

        $this->assertSame(0, $target->exports);
        $this->assertSame(['message 3', 'message 4', 'message 5'], array_column($target->messages, 0));

        $target->collect([], true);
        $this->assertSame(1, $target->exports);
        $this->assertSame(['message 3', 'message 4', 'message 5'], array_column($target->exportedMessages, 0));
    }

    public function testExportAtIntervalsKeepsEveryMessageUntilTheInterval()
    {
        $target = $this->target(['exportAtIntervals' => true, 'exportInterval' => 5, 'maxMessages' => 3]);

        $target->collect($this->messages(1, 4), false);
        $this->assertSame(0, $target->exports);
        $this->assertCount(4, $target->messages);

        $target->collect($this->messages(5, 5), false);
        $this->assertSame(1, $target->exports);
        $this->assertCount(5, $target->exportedMessages);
    }

    public function testExportAtIntervalsSavesExtraDataWithoutMessages()
    {
        $entry = $this->entry(true, true);
        $this->module()->data('some type', 'some data');
        $target = new LogTarget($this->module(), ['exportAtIntervals' => true, 'levels' => ['error', 'warning']]);

        $target->collect($this->messages(1, 1), true);

        $this->tester->seeRecord(AuditData::className(), [
            'entry_id' => $entry->id,
            'type' => 'audit/extra',
        ]);
    }
}
