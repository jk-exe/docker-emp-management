<?php
namespace App\Repositories;
use Illuminate\Support\Facades\DB;
class EmployeeSkill{
    protected $table = "employeeskills";
    protected $primaryId="id";

    public function save($employeeSkills)
    {
        \Log::info('PHP time:insert ' . date('Y-m-d H:i:s'));

        return DB::table($this->table)->insert($employeeSkills);
    }
    public function delete($empId){
        \Log::info('delete log'.$empId
        );
        return DB::table($this->table)->where('empId',$empId)->delete();
    }
}

?>