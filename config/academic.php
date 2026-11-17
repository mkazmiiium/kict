<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Current Academic Session
    |--------------------------------------------------------------------------
    |
    | Fallback "current semester" for the DSU semesters-since-joining count.
    | The current semester is normally derived from the start dates entered
    | under Administration → Academic Sessions; these values are only used
    | when no Semester 1/2 start date on or before today has been entered.
    | Set via ACADEMIC_CURRENT_YEAR / ACADEMIC_CURRENT_SEMESTER.
    |
    */

    'current_year' => env('ACADEMIC_CURRENT_YEAR', '2026/2027'),

    'current_semester' => (int) env('ACADEMIC_CURRENT_SEMESTER', 1),

];
