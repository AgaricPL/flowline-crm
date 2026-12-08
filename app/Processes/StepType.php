<?php

namespace App\Processes;

enum StepType: string
{
    case Action = 'action';
    case Condition = 'condition';
    case SwitchStep = 'switch';
    case Wait = 'wait';
    case End = 'end';
}
