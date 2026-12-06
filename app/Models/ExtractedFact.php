<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ExtractedFact extends Model { protected $fillable=['business_id','field','value','source_label','source_url','confidence','status']; public function business(){return $this->belongsTo(Business::class);} }
