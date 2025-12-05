<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class spare_parts_usage extends Model
{
    protected $table = "spare_part_usage";

    public $timestamps = false;

    protected $fillable = [
        "id","machine_id","spare_part_id","quantity_used","usage_date","notes","recorded_by","created_at"
    ];

    public function spare_part(){
        return $this->belongsTo(spare_parts::class,"spare_part_id");
    }
    public function machine(){
        return $this->belongsTo(machines::class,"machine_id");
    }
}
