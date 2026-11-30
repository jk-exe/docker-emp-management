<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Services\EmbeddingService;

class ImportEmployeesToQdrant extends Command
{
    protected $signature = 'employees:import-qdrant {--limit=5}';

    protected $description = 'Import MySQL employees into Qdrant';

    public function handle(EmbeddingService $embedding)
    {
        $qdrantUrl = rtrim(
            getenv('QDRANT_URL')
                ?: 'http://host.docker.internal:6333',
            '/'
        );

        $collection = 'employees';

        $employees = DB::table('employee as e')
            ->leftJoin(
                'department as d',
                'e.departmentId',
                '=',
                'd.id'
            )
            ->select([
                'e.id',
                'e.empName',
                'e.emailId',
                'e.mobileNo',
                'e.address',
                'e.departmentId',
                'd.departmentName',
            ])
            ->orderBy('e.id')
            ->get();

        $limit = (int) $this->option('limit');

        if ($limit > 0) {
            $employees = $employees->take($limit);
        }

        $this->info(
            'Employees to import: ' . $employees->count()
        );

        $imported = 0;
        $failed = 0;

        foreach ($employees as $employee) {
            try {
                // 1. Convert this employee row into searchable text.
                $text = implode("\n", [
                    'Employee ID: ' . $employee->id,
                    'Name: ' . ($employee->empName ?? ''),
                    'Email: ' . ($employee->emailId ?? ''),
                    'Mobile: ' . ($employee->mobileNo ?? ''),
                    'Department: ' . ($employee->departmentName ?? ''),
                ]);

                // 2. Generate the embedding vector.
                $vector = $embedding->embed($text);

                // 3. Prepare the Qdrant point.
                $point = [
                    'id' => (int) $employee->id,
                    'vector' => $vector,
                    'payload' => [
                        'employee_id' => (int) $employee->id,
                        'name' => $employee->empName,
                        'email' => $employee->emailId,
                        'mobile' => $employee->mobileNo,
                        'department_id' => $employee->departmentId,
                        'department' => $employee->departmentName,
                        'text' => $text,
                    ],
                ];

                // 4. Send the point to Qdrant.
                $ch = curl_init(
                    $qdrantUrl
                    . '/collections/' . $collection
                    . '/points?wait=true'
                );

                curl_setopt_array($ch, [
                    CURLOPT_CUSTOMREQUEST => 'PUT',
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_HTTPHEADER => [
                        'Content-Type: application/json',
                    ],
                    CURLOPT_POSTFIELDS => json_encode([
                        'points' => [$point],
                    ]),
                    CURLOPT_CONNECTTIMEOUT => 10,
                    CURLOPT_TIMEOUT => 30,
                ]);

                $response = curl_exec($ch);
                $httpStatus = curl_getinfo(
                    $ch,
                    CURLINFO_HTTP_CODE
                );
                $error = curl_error($ch);

                curl_close($ch);

                $result = json_decode(
                    $response ?: '',
                    true
                );

                if (
                    $response === false ||
                    $httpStatus < 200 ||
                    $httpStatus >= 300 ||
                    ($result['status'] ?? '') !== 'ok'
                ) {
                    throw new \RuntimeException(
                        $error ?: (
                            $response ?: 'Qdrant upsert failed'
                        )
                    );
                }

                $imported++;

                $this->info(
                    "Imported employee {$employee->id}"
                );

            } catch (\Throwable $e) {
                $failed++;

                $this->error(
                    "Employee {$employee->id}: "
                    . $e->getMessage()
                );
            }
        }

        $this->info("Imported: {$imported}");
        $this->info("Failed: {$failed}");

        return $failed > 0 ? 1 : 0;
    }
}
