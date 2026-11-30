<?php
namespace App\Repositories;
use Illuminate\Support\Facades\DB;
class SkillRepository{

protected $table = "skillmaster";
protected $primaryKey='id';

public function getAllSkills(){
    return DB::table($this->table)
            ->where('deletedFlag',0)
            ->select('id','skillName')->get();
}
}
?>