<?php
return [
    'credentials' => storage_path(env('FIREBASE_CREDENTIALS')),
    'project_id' => env('FIREBASE_PROJECT_ID'),
    'storage_bucket' => env('FIREBASE_STORAGE_BUCKET'),
];
