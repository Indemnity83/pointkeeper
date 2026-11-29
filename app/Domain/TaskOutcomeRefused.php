<?php

namespace App\Domain;

use App\Models\Task;
use DomainException;

/** A Task outcome change the rules don't allow; nothing was changed. */
class TaskOutcomeRefused extends DomainException
{
    public static function missed(Task $task): self
    {
        return new self("Task {$task->id} was Missed: only a parent Correction can complete it.");
    }

    public static function cancelled(Task $task): self
    {
        return new self("Task {$task->id} was Cancelled by a Day Off.");
    }

    public static function dueWindowEnded(Task $task): self
    {
        return new self("Task {$task->id}'s Due Window has ended: only a parent Correction can un-complete it.");
    }
}
