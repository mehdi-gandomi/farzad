<?php

return [
    'create' => 'Create a sign-in account for this employee',
    'create_help' => 'Optional. Grants basic Human Resources access for this factory only.',
    'username' => 'New username',
    'username_help' => 'Starts with a Latin letter. A national ID or phone number is not used as a default.',
    'email' => 'Employee email address',
    'password' => 'Initial password',
    'password_confirmation' => 'Confirm initial password',
    'password_help' => 'At least 14 characters including letters and numbers. Do not use a national ID or phone number.',
    'password_length' => 'Use no more than 72 bytes and no null character.',
    'active_required' => 'Activate the employee profile before creating a sign-in account.',
    'role_misconfigured' => 'A system administrator must review permissions granted to the basic employee role.',
    'duplicate' => 'A duplicate record was detected. Check the personnel number, email, and username.',
];
