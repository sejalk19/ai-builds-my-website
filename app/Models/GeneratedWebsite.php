<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class GeneratedWebsite extends Model { protected $fillable=['business_id','slug','status','theme']; public function business(){return $this->belongsTo(Business::class);} public function sections(){return $this->hasMany(WebsiteSection::class)->orderBy('position');} }
