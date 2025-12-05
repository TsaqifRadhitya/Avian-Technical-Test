<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class stock_history extends Model
{

    public $timestamps = false;

    protected $table = "stock_history";

    protected $fillable = [
        "id","spare_part_id","old_stock","new_stock","reason","quantity_changed","changed_by","changed_date"
    ];

    public function spare_part(){
        return $this->belongsTo(spare_parts::class,"spare_part_id");
    }
}
