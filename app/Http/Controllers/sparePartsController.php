<?php

namespace App\Http\Controllers;

use App\Models\spare_parts;
use App\Models\spare_parts_usage;
use App\Models\stock_history;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class sparePartsController extends Controller
{
    public function store(Request $request){
        $current_time_stamp = Carbon::now('Asia/Jakarta');
        try{
            $validated =  $request->validate(
            [
                'machine_id' => ['required','numeric',Rule::exists('machines','id')],
                'spare_part_id' => ['required','numeric',Rule::exists('spare_parts','id')],
                'quantity_used' => ['required','numeric','min:1'],
                'notes' => ['required','string'],
                'recorded_by' => ['required','string'],
            ]
        );
            $spare_part_usage = spare_parts_usage::create([
                'machine_id' => $validated['machine_id'],
                'spare_part_id' => $validated['spare_part_id'],
                'quantity_used' => $validated['quantity_used'],
                'notes' => $validated['notes'],
                'recorded_by' => $validated['recorded_by'],
                'created_at' => $current_time_stamp,
                'usage_date' => $current_time_stamp
            ]);

            $spare_parts =  spare_parts::find($validated['spare_part_id']);
            $spare_parts->decrement( 'current_stock',$validated['quantity_used']);

            stock_history::create([
                'spare_part_id' => $spare_parts->id,
                'old_stock' => $spare_parts->current_stock,
                'new_stock' => $spare_parts->current_stock - $validated['quantity_used'],
                'quantity_changed' => $validated['quantity_used'],
                'reason'=>'usage',
                'changed_date' => $current_time_stamp
            ]);

            return response()->json([
                'status' => 201,
                'message' => 'created',
                'data' => $spare_part_usage
            ],201);
        }
        catch(ValidationException $err){
            return response()->json([
                'status' => 400,
                'message' => 'Validation Exception',
                "error" => $err->getMessage()
            ],400);
        }
    }
}
