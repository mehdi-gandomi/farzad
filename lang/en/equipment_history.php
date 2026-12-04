<?php

return [
    'title' => 'Equipment maintenance history',
    'request' => 'Request ID',
    'kind' => 'Work type',
    'state' => 'Request status',
    'order' => 'Work order ID',
    'finished' => 'Completed at',
    'recorded' => 'Reported at',
    'pm' => 'Preventive',
    'em' => 'Corrective / emergency',
    'states' => [
        'open' => 'Open',
        'assigned' => 'Assigned',
        'in_progress' => 'In progress',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
        'closed_no_issue' => 'Closed without a fault',
        'reviewed' => 'Reviewed',
    ],
];
