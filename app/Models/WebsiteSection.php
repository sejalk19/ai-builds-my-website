<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class WebsiteSection extends Model { protected $fillable=['generated_website_id','type','title','body','data','visible','owner_reviewed','position','content_kind']; protected $casts=['data'=>'array','visible'=>'boolean','owner_reviewed'=>'boolean']; public function website(){return $this->belongsTo(GeneratedWebsite::class,'generated_website_id');} }
