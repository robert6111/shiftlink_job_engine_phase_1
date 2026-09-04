@include('errors.layout', [
    'title' => 'You do not have access to this page',
    'code' => '403',
    'icon' => 'lock',
    'heading' => 'You do not have access to this page',
    'body' => 'This page belongs to another account, another company, or a part of ShiftLink TZ your role does not cover. If you think that is wrong, ask the person who administers your account.',
])
