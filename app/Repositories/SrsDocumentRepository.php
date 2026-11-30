<?php
namespace App\Repositories;
use Illuminate\Support\Facades\DB;

class SrsDocumentRepository{
    protected $table='srs-document';
    protected $primaryId='id';

    public function checkExisting($where){
        return DB::table($this->table)->where($where)->where('deletedFlag',0)->first();
    }
    public function save($data){
        return DB::table($this->table)->insertGetId($data);
    }
   

}
?>