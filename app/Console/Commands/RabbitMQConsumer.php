<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;
use Illuminate\Http\Request;
class RabbitMQConsumer extends Command
{
    protected $signature = 'rabbitmq:consume';

    protected $description = 'Consume messages from RabbitMQ';

    public function handle()
    {
        $queue = env('RABBITMQ_QUEUE', 'message');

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
    60.0, // connection timeout
    120.0, // read/write timeout
    null,
    true, // TCP keepalive
    0 // disable AMQP heartbeat
);

        $channel = $connection->channel();

        $channel->queue_declare(
            $queue,
            false,
            true,
            false,
            false
        );

        $this->info("Connected to RabbitMQ");
        $this->info("Waiting for messages from queue: {$queue}");

        $callback = function (AMQPMessage $message) use ($channel) {

            $messageText = $message->getBody();

            $this->info("Received: " . $messageText);

            $ch = curl_init(
                'http://host.docker.internal:3000/send-message'
            );

            curl_setopt($ch, CURLOPT_POST, true);

            curl_setopt(
                $ch,
                CURLOPT_POSTFIELDS,
                json_encode([
                    'message' => $messageText
                ])
            );

            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json'
            ]);

            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

            $response = curl_exec($ch);

            if ($response === false) {
                $this->error(
                    'Node request failed: ' . curl_error($ch)
                );
            } else {
                $this->info(
                    'Node response: ' . $response
                );
            }

            curl_close($ch);

            // ACK message after successfully processing it
            $channel->basic_ack(
                $message->delivery_info['delivery_tag']
            );
        };

        $channel->basic_qos(
            null,
            1,
            null
        );

        $channel->basic_consume(
            $queue,
            '',
            false,
            false,
            false,
            false,
            $callback
        );

        while ($channel->callbacks) {
            try {
                $channel->wait();
            } catch (\Exception $e) {

                $this->error(
                    'RabbitMQ error: ' . $e->getMessage()
                );

                break;
            }
        }

        $channel->close();
        $connection->close();

        return 0;
    }
    public function sendMessage(Request $request)
    {
        $messageText = $request->input('message');

        if (!$messageText) {
            return response()->json([
                'status' => false,
                'message' => 'Message is required'
            ], 400);
        }

        $connection = new AMQPStreamConnection(
            env('RABBITMQ_HOST', 'host.docker.internal'),
            (int) env('RABBITMQ_PORT', 5672),
            env('RABBITMQ_USER', 'guest'),
            env('RABBITMQ_PASSWORD', 'guest')
        );

        $channel = $connection->channel();

        $queue = env('RABBITMQ_QUEUE', 'message');

        $channel->queue_declare(
            $queue,
            false,
            true,
            false,
            false
        );

        $message = new AMQPMessage($messageText);

        $channel->basic_publish(
            $message,
            '',
            $queue
        );

        $channel->close();
        $connection->close();

        return response()->json([
            'status' => true,
            'message' => 'Message sent to RabbitMQ',
            'data' => $messageText
        ]);
    }
     public function sendMessageInternally($messageText)
    {
        //$messageText = $request->input('message');

        if (!$messageText) {
            return response()->json([
                'status' => false,
                'message' => 'Message is required'
            ], 400);
        }

        $connection = new AMQPStreamConnection(
            env('RABBITMQ_HOST', 'host.docker.internal'),
            (int) env('RABBITMQ_PORT', 5672),
            env('RABBITMQ_USER', 'guest'),
            env('RABBITMQ_PASSWORD', 'guest')
        );

        $channel = $connection->channel();

        $queue = env('RABBITMQ_QUEUE', 'message');

        $channel->queue_declare(
            $queue,
            false,
            true,
            false,
            false
        );

        $message = new AMQPMessage($messageText);

        $channel->basic_publish(
            $message,
            '',
            $queue
        );

        $channel->close();
        $connection->close();

        return response()->json([
            'status' => true,
            'message' => 'Message sent to RabbitMQ',
            'data' => $messageText
        ]);
    }
}