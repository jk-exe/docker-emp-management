<?php
 namespace App\Repositories;
 use Illuminate\Support\Facades\DB;
class EmployeeRepository{
    protected $table = "employee";
    protected $primaryKey='id';

public function getAllEmployee(){
    return DB::table($this->table)
            ->where('deletedFlag',0)
            ->select('empName','emailId','mobileNo','address','id','departmentId','designationId','dob','doj')
            ->orderBy('id','desc')
            ->get();
}
public function getAllDepartment(){
    return DB::table('department','id')
                ->where('deletedFlag',0)
                ->pluck('departMentName','id');
}

}


?>