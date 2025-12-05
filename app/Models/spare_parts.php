<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class spare_parts extends Model
{
    protected $table = "spare_parts";

    public $timestamps = false;

    protected $fillable = [
        "id","part_code","part_name","category","current_stock","minimum_stock","price","last_updated"
    ];

    public function stock_historys(){
        return $this->hasMany(stock_history::class,"spare_part_id");
    }

    public function spare_part_usage(){
        return $this->hasMany(spare_parts_usage::class,"spare_part_id");
    }
}
