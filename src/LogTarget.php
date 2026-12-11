<?php
// file generated with AI assistance: Claude Code - 2026-12-11 21:02:59 UTC
/**
 * @link      http://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license   http://www.yiiframework.com/license/
 */

namespace bedezign\yii2\audit;

use Yii;
use yii\log\Target;

/**
 * LogTarget
 * @package bedezign\yii2\audit
 */
class LogTarget extends Target
{
    /**
     * @var Audit
     */
    public $module;

    /**
     * @var bool Set to true to allow Audit to export the logs during the handling of the request according to $exportInterval.
     * By default this is disabled, as it will cause extra DB load and possibly slow down the response time.
     * If you however expect to do an obscene amount of logging you can enable this.
     */
    public $exportAtIntervals = false;

    /**
     * @var int Maximum number of messages that are kept until the export at the end of the request. Beyond that the
     * oldest messages are dropped, so the panels store the most recent ones only. This bounds the memory usage of
     * processes that keep logging and never reach their end, like queue workers and other long-running console commands.
     * Set this to 0 to keep every message. Not used with [[exportAtIntervals]] and an [[exportInterval]] above 0, where
     * the export at intervals empties the buffer; with an [[exportInterval]] of 0 the limit applies.
     * The limit counts messages, not bytes. [[\yii\db\Command]] logs every SQL statement with its parameters, so a
     * process with large statements, like an import, uses accordingly more memory for the same number of messages.
     */
    public $maxMessages = 10000;

    /**
     * @param Audit $module
     * @param array $config
     */
    public function __construct($module, $config = [])
    {
        parent::__construct($config);
        $this->module = $module;
    }

    /**
     *
     */
    public function export()
    {
        if (!\Yii::$app)
            // Things like this can happen in tests etc, but it is too late for us to do anything about that.
            return;

        $module = $this->module;
        if (!$module->entry || empty($module->panels))
            return;

        $entry = $module->entry;

        $records = [];
        foreach ($module->panels as $id => $panel) {
            $records[$id] = $panel->save();
        }
        $records = array_filter($records);

        if (!empty($records)) {
            if ($module->batchSave)
                $entry->addBatchData($records, false);
            else {
                foreach ($records as $type => $record)
                    $entry->addData($type, $record, false);
            }
        }
    }

    /**
     * @param array $messages
     * @param bool  $final
     */
    public function collect($messages, $final)
    {
        $this->messages = array_merge($this->messages, static::filterMessages($messages, $this->getLevels(), $this->categories, $this->except));

        if ($this->exportAtIntervals && !empty($this->messages)) {
            // Exports and empties the buffer at the end and whenever it holds $exportInterval messages
            parent::collect([], $final);
        }
        elseif ($final) {
            // The panels have to be saved at the end, also when no message was collected
            $this->export();
            $this->messages = [];
        }

        // A process that never reaches its end must not collect without bound. The export at intervals empties the
        // buffer itself, unless $exportInterval is 0
        $emptiedAtIntervals = $this->exportAtIntervals && $this->exportInterval > 0;
        if (!$emptiedAtIntervals && $this->maxMessages > 0 && count($this->messages) > $this->maxMessages) {
            $this->messages = array_slice($this->messages, -$this->maxMessages);
        }
    }
}
