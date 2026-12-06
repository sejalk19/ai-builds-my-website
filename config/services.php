<?php
return ['gemini'=>['key'=>env('GEMINI_API_KEY'),'model'=>env('GEMINI_MODEL','gemini-2.5-flash')],'search'=>['driver'=>env('SEARCH_API_DRIVER','google_cse'),'url'=>env('SEARCH_API_URL','https://www.googleapis.com/customsearch/v1'),'key'=>env('SEARCH_API_KEY'),'engine'=>env('SEARCH_API_ENGINE_ID'),'timeout'=>(int)env('SEARCH_API_TIMEOUT',12)]];
