<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class BusinessFile extends Model { protected $fillable=['business_id','path','original_name','mime_type','kind','extracted_text']; public function business(){return $this->belongsTo(Business::class);} }
