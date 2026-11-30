<?php
namespace App\Http\Controllers\Common;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
class FileController extends Controller{
    private $document;
 public function __construct()
 {
    //throw new \Exception('Not implemented');
 }
public function download($filePath){
     $filePath = storage_path($filePath);

    if (!file_exists($filePath)) {
        return response()->json([
            'status' => false,
            'message' => 'File not found'
        ], 404);
    }

    return response()->download($filePath);
}
}
?>