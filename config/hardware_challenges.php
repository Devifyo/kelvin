<?php

// Use stable keys for links to the contact form, even if the CMS list is reordered.
return [
    'integration' => [
        'seed' => "Don't discover the real problems until integration",
        'title' => 'Late discovery of critical integration problems',
        'step' => 'Choose the interface most likely to fail. Connect the two components on a bench, even if one is still a prototype. Agree on what a passing test looks like before the next build.',
        'subject' => 'Planning an early integration test',
    ],
    'cycles' => [
        'seed' => 'Have development cycles that are too long',
        'title' => 'Development cycles that are too long',
        'step' => 'Trace the last prototype from design to test. Where did it spend the most time waiting? Start with one delay your team can shorten on the next build.',
        'subject' => 'Shortening our hardware development cycle',
    ],
    'risk' => [
        'seed' => 'Discover too many risks only when they blow up—late',
        'title' => "Technical risks that aren't identified until they become expensive to address",
        'step' => 'Ask each engineering lead which assumption would cost the most to get wrong. Pick one and design a small experiment before committing to tooling or long-lead parts.',
        'subject' => 'Finding technical risks earlier',
    ],
    'changes' => [
        'seed' => 'Have late design changes that are extremely expensive',
        'title' => 'Costly late-stage design changes',
        'step' => 'Review the last expensive change. Identify the earliest point when a tolerance check, mock-up, or supplier review could have exposed the issue.',
        'subject' => 'Reducing late design changes',
    ],
    'coordination' => [
        'seed' => 'Have hardware and software teams moving at different speeds',
        'title' => 'Hardware and software teams moving at different speeds',
        'step' => 'Choose one behavior the teams can demonstrate together. If the board is still in fabrication, use a simulator to check commands and error handling before it arrives.',
        'subject' => 'Coordinating hardware and software teams',
    ],
    'feedback' => [
        'seed' => "Don't get real customer feedback until it's too late",
        'title' => 'Customer feedback arriving too late to influence development',
        'step' => 'Put a rough mock-up in front of a customer while the design is still flexible. Watch them perform one real task and use what you learn to guide the next revision.',
        'subject' => 'Getting useful customer feedback earlier',
    ],
    'prototypes' => [
        'seed' => 'Have engineers spend months designing before testing assumptions',
        'title' => 'Engineers spending months designing before validating assumptions',
        'step' => 'Write down the question the next prototype must answer. For a robot gripper, that might be whether the jaws clear the widest part. A simple fixture can answer it before the full machine exists.',
        'subject' => 'Testing assumptions with early prototypes',
    ],
];
