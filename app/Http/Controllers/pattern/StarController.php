<?php

namespace App\Http\Controllers\pattern;

use App\Http\Controllers\Controller;

class StarController extends Controller{
    public function __construct()
    {
        //
    }
    public function printStars(){
        return response()->json(['test'=>'this is test']);
    }

}
?>