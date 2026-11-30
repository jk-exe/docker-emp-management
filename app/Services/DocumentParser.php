<?php
namespace App\Services;
use Illuminate\Http\Request;
use Smalot\PdfParser\Parser;
use App\Repositories\SrsDocumentRepository;
use Illuminate\Support\Facades\Storage;
class DocumentParser{
    private $srsDocument;
    
    public function __construct(SrsDocumentRepository $srsDocument)
    {
        $this->srsDocument=$srsDocument;
    }
     public function uploadAndSaveSrs($file)
    {
        // Generate unique file name
        $fileName = uniqid() . '_' . $file->getClientOriginalName();

        // Store uploaded file
        $filePath = storage_path('srs/' . $fileName);

        if (!file_exists(dirname($filePath))) {
            mkdir(dirname($filePath), 0755, true);
        }
        $hash = hash_file('sha256', $file->getRealPath());
        $existing = $this->srsDocument->checkExisting(array('fileHash'=>$hash));

        if ($existing) {
            return [
            'fileName' => $existing->fileName,
            'filePath' => $existing->filePath,
            'fileSize'=>$existing->fileSize,
            'id' => $existing->id,
            'isExisting' => true
        ];
        }

        $file->move(dirname($filePath), $fileName);
        $sizeInBytes = filesize($filePath);
        $sizeInKB = round($sizeInBytes / 1024, 2);
        $sizeInMB = round($sizeInBytes / (1024 * 1024), 2);
        $fileSize=$sizeInMB < 1 ? $sizeInKB.' KB' : $sizeInMB. ' MB';
        $fileExtension = pathinfo($fileName, PATHINFO_EXTENSION);
        $insertData=array('fileName'=>$fileName,'fileType'=>$fileExtension,'fileSize'=>$fileSize,'filePath'=>'srs/'.$fileName, 'fileHash'=>$hash);
        $insert=$this->srsDocument->save($insertData);
        
        return [
            'fileName' => $fileName,
            'filePath' => $filePath,
            'fileSize'=>$fileSize,
            'id'=>$insert
        ];
    }
     public function extractText($file)
    {
       
        $filePath = base_path('storage/srs/' . $file);
        // Extract PDF text
        $parser = new Parser();
        $pdf = $parser->parseFile($filePath);

        $text = $pdf->getText();
        $chunks = $this->createChunks($text);
        return [
            'fileName' => $file,
            'filePath' => $filePath,
            'extractedText' => $text,
            'chunks'=>$chunks
        ];
    }
   public function createChunks($text, $chunkSize = 200)
{
    $words = preg_split('/\s+/', trim($text));

    $chunks = [];

    foreach (array_chunk($words, $chunkSize) as $chunk) {
        $chunks[] = implode(' ', $chunk);
    }

    return $chunks;
}

}
?>