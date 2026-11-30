<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Employee extends Model{
     protected $table = 'employee';
    const CREATED_AT = 'createdDate';
    protected $fillable = [
        'empName',
        'emailId',
        'mobileNo',
        'address',
        'departmentId',
        'status',
        'designationId',
        'gender',
        'dob',
        'doj',
        'education',
        'gender',
        'step',
        'appStatus'
    ];
    const UPDATED_AT = null;

}

?>