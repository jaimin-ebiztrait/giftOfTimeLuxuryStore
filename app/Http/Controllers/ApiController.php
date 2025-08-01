<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserAuthToken;
use Illuminate\Support\Str;
use Validator;
use Illuminate\Http\Request;
use App\Models\OtpVerification;
use Illuminate\Support\Facades\Mail;
use Hash;
use App\Models\Faq;
use App\Models\CmsPages;
use App\Models\ContactUs;
use App\Models\Admin;
use App\Models\UserNotification;
use App\Models\Notifications;
use App\Models\Vistor;
use Illuminate\Support\Facades\DB;


class ApiController extends Controller
{

 public function getUniqueProductTypes()
{
    $types = DB::table('products')
        ->select('product_type')
        ->whereNotNull('product_type')
        ->distinct()
        ->pluck('product_type');

    return response()->json([
        'code' => 200,
        'status' => 'success',
        'message' => 'Data fetched successfully.',
        'data' => $types,
    ]);
}

public function getWidths()
{
    $widths = DB::table('product_variants')
        ->whereNotNull('option1')
        ->distinct()
        ->orderBy('option1')
        ->pluck('option1');

    return response()->json([
        'code' => 200,
        'status' => 'success',
        'message' => 'Widths fetched successfully.',
        'data' =>$widths
    ]);
}

public function getMaterials(Request $request)
{
    $width = $request->input('width'); // passed as ?width=30MM

    $query = DB::table('product_variants')
        ->whereNotNull('option3')
        ->select('option3', 'option1')
        ->distinct()
        ->orderBy('option3');

    if ($width) {
        $query->where('option1', $width);
    }

    $materials = $query->pluck('option3');

    return response()->json([
        'code' => 200,
        'status' => 'success',
        'message' => 'Materials fetched successfully.',
        'data' => [
            'name' => 'material',
            'width' => $width,
            'values' => $materials
        ]
    ]);
}
public function getColors(Request $request)
{
    $width = $request->input('width');     // e.g., 30MM
    $material = $request->input('material'); // e.g., Rubber

    $query = DB::table('product_variants')
        ->whereNotNull('option2') // option2 is color
        ->select('option2 as color', 'product_id')
        ->orderBy('option2');

    if ($width) {
        $query->where('option1', $width);
    }

    if ($material) {
        $query->where('option3', $material);
    }

    $colors = $query->get();

    return response()->json([
        'code' => 200,
        'status' => 'success',
        'message' => 'Colors fetched successfully.',
        'data' => [
            'name' => 'color',
            'width' => $width,
            'material' => $material,
            'values' => $colors
        ]
    ]);
}



    
}
