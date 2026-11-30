<?php
namespace App\Repositories;
use Illuminate\Support\Facades\DB;
class AiResponseRepository{
    private $table='srs-document-ai-response';
    private $primaryId='id';

    public function save(array $data){
        return DB::table($this->table)->insertGetId($data);
    }
    public function fetch($id){
        return DB::table($this->table)
                    ->where('srsDocumentId',$id)
                    ->where('deletedFlag',0)
                    ->select('responseJson')
                    ->first();
    }

}
?>