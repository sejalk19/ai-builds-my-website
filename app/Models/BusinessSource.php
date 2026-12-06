<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class BusinessSource extends Model { protected $fillable=['business_id','type','url','label','status','metadata']; protected $casts=['metadata'=>'array']; public function business(){return $this->belongsTo(Business::class);} }
