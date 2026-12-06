<?php
namespace App\Services;
use Smalot\PdfParser\Parser;
class PdfExtractionService { public function extract(string $path):string { try{return (new Parser())->parseFile($path)->getText();}catch(\Throwable $e){report($e);return ''; } } }
