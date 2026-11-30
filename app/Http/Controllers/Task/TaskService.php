<?php
namespace App\Http\Controllers\Task;
class TaskService {
    public function trimText($value){
        if(!empty($value)){
            return strtolower(trim($value));
        }
    }
}


?>