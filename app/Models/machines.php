<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class machines extends Model
{
    protected $table = "machines";

    protected $fillable = [
        "id","machine_code","machine_name","location","status","created_at"
    ];

    public function spare_part_usages(){
        return $this->hasMany(spare_parts_usage::class,"machine_id");
    }
}
