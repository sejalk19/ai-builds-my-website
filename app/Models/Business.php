<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Business extends Model { protected $fillable=['user_id','name','category','city','description','phone','email','address','social_links']; protected $casts=['social_links'=>'array']; protected static function booted():void{static::saving(function(Business $business){$canonical=mb_strtolower(trim($business->name)).'|'.mb_strtolower(trim((string)$business->city));$business->identity_hash=hash('sha256',$canonical);});} public function user():BelongsTo{return $this->belongsTo(User::class);} public function sources():HasMany{return $this->hasMany(BusinessSource::class);} public function files():HasMany{return $this->hasMany(BusinessFile::class);} public function facts():HasMany{return $this->hasMany(ExtractedFact::class);} public function website(){return $this->hasOne(GeneratedWebsite::class);} }
