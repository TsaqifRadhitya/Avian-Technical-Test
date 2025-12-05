<?php

namespace App\Http\Controllers;

use App\Models\machines;
use App\Models\spare_parts;
use Illuminate\Http\Request;

class dashboardController extends Controller
{
    public function index(){
        $machines = machines::all();
        $spare_parts = spare_parts::all();
        $categories = spare_parts::all('category')->unique('category');
        $categories = collect($categories)->map(fn($c) => $c->categories)->toArray();
        return view('dashboard',compact('machines','spare_parts','categories'));
    }

    public function indexData(Request $request){
        $part_name = $request->input('part_name');
        $part_code = $request->input('part_code');
        $category = $request->input('category');
        $status = $request->input('status');

        $query = spare_parts::query();
        if(isset($part_name)){
            $query = $query->where('part_name','=',$part_name);
        }

        if(isset($part_code)){
            $query = $query->where('part_code','=',$part_code);
        }

        if(isset($category)){
            $query = $query->where('category','=',$category);
        }

        if(isset($status)){
            $query = $query->where('status','=',$status);
        }

        $data = $query->get();

        return response()->json([
            'status' => 200,
            'message' => 'ok',
            'data' => $data
        ],200);
    }
}
