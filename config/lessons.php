<?php

return [
    /*
    | Largest lesson file, in kilobytes. PHP has its own limits, so
    | upload_max_filesize and post_max_size in php.ini must be higher than this.
    */
    'max_upload_kb' => (int) env('LESSON_MAX_UPLOAD_KB', 35 * 1024),
];
