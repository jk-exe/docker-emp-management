<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;

class EmployeeExportConsumer extends Command
{
    protected $signature = 'employee:export-consume';

    protected $description = 'Consume employee export jobs from RabbitMQ';

    public function handle()
    {
        /*
         * OUTER LOOP
         *
         * Keeps the worker alive.
         *
         * If RabbitMQ connection breaks,
         * the worker reconnects automatically.
         */
        while (true) {

            $connection = null;
            $channel = null;

            try {

                $queue = 'employee_export';

                /*
                 * Connect to RabbitMQ
                 */
                $connection = new AMQPStreamConnection(
                    env('RABBITMQ_HOST', 'host.docker.internal'),
                    (int) env('RABBITMQ_PORT', 5672),
                    env('RABBITMQ_USER', 'guest'),
                    env('RABBITMQ_PASSWORD', 'guest'),
                    '/',
                    false,
                    'AMQPLAIN',
                    null,
                    'en_US',
                    60.0,   // connection timeout
                    120.0,  // read/write timeout
                    null,
                    true,   // TCP keepalive
                    0       // disable heartbeat
                );

                $channel = $connection->channel();

                /*
                 * Create queue if it doesn't exist
                 */
                $channel->queue_declare(
                    $queue,
                    false,
                    true,
                    false,
                    false
                );

                $this->info("Connected to RabbitMQ");
                $this->info(
                    "Waiting for messages from queue: {$queue}"
                );

                /*
                 * Only process one message at a time.
                 */
                $channel->basic_qos(
                    null,
                    1,
                    null
                );

                /*
                 * Consumer callback
                 */
                $callback = function (AMQPMessage $message) use ($channel) {

                    $exportId = null;
                    $handle = null;

                    try {

                        /*
                         * Read RabbitMQ message
                         */
                        $data = json_decode(
                            $message->getBody(),
                            true
                        );

                        $exportId = $data['exportId'] ?? null;

                        if (!$exportId) {
                            throw new \Exception(
                                'exportId is missing from RabbitMQ message'
                            );
                        }

                        $this->info(
                            "Received export job: {$exportId}"
                        );

                        /*
                         * Get export job
                         */
                        $job = DB::table('export_jobs')
                            ->where('id', $exportId)
                            ->first();

                        if (!$job) {
                            throw new \Exception(
                                "Export job {$exportId} not found"
                            );
                        }

                        $this->info(
                            "Total records: {$job->total_records}"
                        );

                        /*
                         * Mark job as processing
                         */
                        DB::table('export_jobs')
                            ->where('id', $exportId)
                            ->update([
                                'status' => 'processing',
                                'updated_at' => date(
                                    'Y-m-d H:i:s'
                                )
                            ]);

                        /*
                         * Create export directory
                         */
                        $directory = storage_path('exports');

                        if (!is_dir($directory)) {

                            mkdir(
                                $directory,
                                0777,
                                true
                            );
                        }

                        /*
                         * CSV file path
                         */
                        $filePath = $directory . '/' . $job->file_name;

                        /*
                         * Open CSV file
                         */
                        $handle = fopen(
                            $filePath,
                            'w'
                        );

                        if (!$handle) {

                            throw new \Exception(
                                'Unable to create CSV file'
                            );
                        }

                        /*
                         * CSV header
                         */
                        fputcsv($handle, [
                            'ID',
                            'Employee Name',
                            'Email',
                            'Mobile',
                            'Address',
                            'Department',
                            'Status'
                        ]);

                        $processed = 0;

                        /*
                         * Read employee records in chunks.
                         *
                         * This prevents loading the entire
                         * employee table into memory.
                         */
                        DB::table('employee')
                            ->orderBy('id')
                            ->chunk(
                            250,
                                function ($employees) use (
                                    $handle,
                                    $exportId,
                                    $job,
                                    &$processed
                                ) {

                                    foreach ($employees as $employee) {

                                        /*
                                         * Write employee to CSV
                                         */
                                        fputcsv($handle, [
                                            $employee->id,
                                            $employee->empName,
                                            $employee->emailId,
                                            $employee->mobileNo,
                                            $employee->address,
                                            $employee->departmentId,
                                            $employee->status
                                        ]);

                                        $processed++;
                                    }
                                    sleep(5);
                                    /*
                                     * Update progress
                                     */
                                    $percentage =
                                        $job->total_records > 0
                                        ? round(
                                            (
                                                $processed /
                                                $job->total_records
                                            ) * 100,
                                            2
                                        )
                                        : 100;
                                    DB::table('export_jobs')
                                        ->where(
                                            'id',
                                            $exportId
                                        )
                                        ->update([
                                            'processed_records' => $processed,
                                            'complete_percent'=>$percentage,
                                            'updated_at' => date(
                                                'Y-m-d H:i:s'
                                            )
                                        ]);

                                    /*
                                     * Calculate percentage
                                     */


                                    $this->info(
                                        "Export {$exportId}: " .
                                            "{$processed}/" .
                                            "{$job->total_records} " .
                                            "({$percentage}%)"
                                    );
                                }
                            );

                        /*
                         * Close CSV
                         */
                        fclose($handle);

                        $handle = null;

                        /*
                         * Mark export as completed
                         */
                        DB::table('export_jobs')
                            ->where('id', $exportId)
                            ->update([
                                'processed_records' => $processed,
                                'complete_percent'=>100,
                                'status' => 'completed',
                                'file_path' => $filePath,
                                'updated_at' => date(
                                    'Y-m-d H:i:s'
                                )
                            ]);

                        $this->info(
                            "Export {$exportId} completed successfully"
                        );

                        $this->info(
                            "File: {$filePath}"
                        );

                        /*
                         * Tell RabbitMQ:
                         *
                         * Message successfully processed.
                         */
                        $channel->basic_ack(
                            $message->delivery_info['delivery_tag']
                        );
                    } catch (\Throwable $e) {

                        /*
                         * Close CSV if it is still open
                         */
                        if ($handle) {

                            fclose($handle);
                        }

                        $this->error(
                            "Export {$exportId} failed: " .
                                $e->getMessage()
                        );

                        /*
                         * Mark export as failed
                         */
                        if ($exportId) {

                            DB::table('export_jobs')
                                ->where('id', $exportId)
                                ->update([
                                    'status' => 'failed',
                                    'updated_at' => date(
                                        'Y-m-d H:i:s'
                                    )
                                ]);
                        }

                        /*
                         * Reject message.
                         *
                         * false = don't put it back in queue.
                         */
                        $channel->basic_reject(
                            $message->delivery_info['delivery_tag'],
                            false
                        );
                    }
                };

                /*
                 * Start consuming messages
                 */
                $channel->basic_consume(
                    $queue,
                    '',
                    false,
                    false,
                    false,
                    false,
                    $callback
                );

                /*
                 * INNER LOOP
                 *
                 * Wait for RabbitMQ messages.
                 */
                while ($channel->callbacks) {

                    try {

                        $channel->wait();
                    } catch (\Throwable $e) {

                        /*
                         * RabbitMQ connection/socket error.
                         *
                         * Break inner loop so the
                         * outer loop can reconnect.
                         */
                        $this->error(
                            'RabbitMQ error: ' .
                                $e->getMessage()
                        );

                        break;
                    }
                }
            } catch (\Throwable $e) {

                /*
                 * Connection error
                 */
                $this->error(
                    'RabbitMQ connection error: ' .
                        $e->getMessage()
                );
            } finally {

                /*
                 * Close channel safely
                 */
                try {

                    if ($channel) {

                        $channel->close();
                    }
                } catch (\Throwable $e) {
                    // Ignore close error
                }

                /*
                 * Close connection safely
                 */
                try {

                    if ($connection) {

                        $connection->close();
                    }
                } catch (\Throwable $e) {
                    // Ignore close error
                }
            }

            /*
             * Wait before reconnecting.
             */
            $this->info(
                'RabbitMQ disconnected. ' .
                    'Reconnecting in 5 seconds...'
            );

            sleep(5);
        }

        return 0;
    }
       
}
